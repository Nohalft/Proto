<?php
/**
 * Page d'import de publications depuis un fichier .bib (BibTeX), en 3 étapes :
 *   1. Prévisualisation : le fichier est lu et analysé, rien n'est écrit en base.
 *   2. Rapport d'anomalies : erreurs (entrée exclue), avertissements et informations, entrée par entrée.
 *   3. Validation : seules les entrées cochées et sans erreur sont insérées dans ImportPublication.
 *
 * À placer dans src/php/activity/. La lecture du .bib, le rapport d'anomalies et les requêtes SQL
 * sont dans utils/import_publication_utils.php, le style dans css/special_style/import.css.
 * Le fichier envoyé n'est JAMAIS stocké : on lit son contenu depuis le fichier temporaire de PHP,
 * on l'analyse, et seules les entrées extraites sont gardées en session entre la prévisualisation
 * et la validation. Aucune extension PHP optionnelle (mbstring...) n'est requise.
 */
// ==================================================================================
// Page managing activities import.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/import_publication_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
$page_state    = $state_default;

// Même droit que le panneau admin ("Accéder à des fonctions admin")
// FIXME: I don't think it should check for that.
if (!hasPermission($bdd, $_SESSION["username"], 301)) {
    header("Location:" . $_PHP . "index.php");
    exit;
}

// ---------------------------------------------------------------------
// Traitement des formulaires (Post/Redirect/Get : l'état passe par la session)
// ---------------------------------------------------------------------
if (empty($_SESSION["import_csrf"])) {
    $_SESSION["import_csrf"] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION["import_csrf"];

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    $result = null;   // message affiché après l'action : ["type" => ok|error, "lines" => [...]]
    $action = $_POST["action"] ?? "";

    if (!hash_equals($csrf, (string)($_POST["csrf"] ?? ""))) {
        // Soit le jeton est faux, soit le fichier dépasse post_max_size et PHP a vidé tout le formulaire
        $tooBig = (int)($_SERVER["CONTENT_LENGTH"] ?? 0) > 0 && !$_POST && !$_FILES;
        $result = ["type" => "error", "lines" => [$tooBig ? "Le fichier dépasse la taille maximale acceptée par le serveur." : "Formulaire expiré ou invalide, veuillez recommencer."]];

    } elseif ($action === "preview") {
        // ÉTAPE 1 : lecture + analyse du fichier, sans rien écrire en base
        unset($_SESSION["import_preview"]);
        $file = $_FILES["bib_file"] ?? null;

        if ($file === null || $file["error"] === UPLOAD_ERR_NO_FILE) {
            $msg = "Aucun fichier sélectionné.";
        } elseif ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE) {
            $msg = "Le fichier dépasse la taille maximale acceptée.";
        } elseif ($file["error"] !== UPLOAD_ERR_OK) {
            $msg = "Le fichier n'a pas pu être envoyé (code " . (int)$file["error"] . ").";
        } elseif (strtolower(pathinfo($file["name"], PATHINFO_EXTENSION)) !== "bib") {
            $msg = "Le fichier doit avoir l'extension .bib.";
        } elseif ($file["size"] > MAX_BIB_SIZE) {
            $msg = "Le fichier dépasse 5 Mo.";
        } elseif (!is_uploaded_file($file["tmp_name"])) {
            $msg = "Envoi de fichier invalide.";
        } else {
            $msg = null;
            // On ne lit que le contenu : le fichier n'est ni déplacé ni copié.
            $content = file_get_contents($file["tmp_name"]);
            $content = preg_replace('/^\xEF\xBB\xBF/', "", $content);          // retire un éventuel BOM
            if (preg_match('//u', $content) !== 1) {
                // Pas de l'UTF-8 valide : on le considère comme de l'ISO-8859-1 (Latin-1) et on convertit
                $content = preg_replace_callback('/[\x80-\xFF]/', function ($m) {
                    $b = ord($m[0]);
                    return $b < 0xC0 ? "\xC2" . chr($b) : "\xC3" . chr($b - 64);
                }, $content);
            }

            $parsed = parseBib($content);
            unset($content);
            if (!$parsed["entries"]) {
                $msg = "Aucune entrée BibTeX n'a été trouvée dans ce fichier." . ($parsed["warnings"] ? " " . implode(" ", $parsed["warnings"]) : "");
            } elseif (count($parsed["entries"]) > MAX_ENTRIES) {
                $msg = "Le fichier contient plus de " . MAX_ENTRIES . " entrées : veuillez le découper.";
            } else {
                // Seul le contenu extrait est gardé, le temps de la prévisualisation
                $_SESSION["import_preview"] = [
                        "filename" => basename($file["name"]),
                        "entries"  => $parsed["entries"],
                        "warnings" => $parsed["warnings"],
                ];
            }
        }
        if ($msg !== null) $result = ["type" => "error", "lines" => [$msg]];

    } elseif ($action === "confirm") {
        // ÉTAPE 3 : validation. L'analyse est refaite sur l'état actuel de la base avant toute insertion.
        $preview = $_SESSION["import_preview"] ?? null;
        if ($preview === null) {
            $result = ["type" => "error", "lines" => ["Aucune prévisualisation en cours, veuillez réimporter le fichier."]];
        } else {
            $analysed = analyzeEntries($bdd, $preview["entries"]);
            $selected = array_map("intval", (array)($_POST["selected"] ?? []));
            $toInsert = [];
            $unchecked = 0;
            $excluded = 0;
            foreach ($analysed as $idx => $e) {
                if ($e["status"] === "error") { $excluded++; continue; }
                if (in_array($idx, $selected, true)) $toInsert[] = $e;
                else $unchecked++;
            }

            if (!$toInsert) {
                $result = ["type" => "error", "lines" => ["Aucune entrée sélectionnée : rien n'a été importé."]];
            } else {
                $res = insertEntries($bdd, $toInsert);
                unset($_SESSION["import_preview"]);
                if ($res["error"] !== null) {
                    $result = ["type" => "error", "lines" => [$res["error"]]];
                } else {
                    $lines = ["Importées : " . $res["inserted"]];
                    if ($excluded) $lines[] = "Exclues (erreurs) : $excluded";
                    if ($unchecked) $lines[] = "Décochées : $unchecked";
                    if ($res["skipped"]) $lines[] = "Refusées par la base (doublon de DOI) : " . $res["skipped"];
                    $result = ["type" => "ok", "lines" => $lines];
                }
            }
        }

    } elseif ($action === "cancel") {
        unset($_SESSION["import_preview"]);
        $result = ["type" => "ok", "lines" => ["Import annulé, rien n'a été enregistré."]];
    }

    $_SESSION["import_result"] = $result;
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// ---------------------------------------------------------------------
// Affichage (GET)
// ---------------------------------------------------------------------
$result = $_SESSION["import_result"] ?? null;
unset($_SESSION["import_result"]);

$preview = $_SESSION["import_preview"] ?? null;
$entries = [];
$counts = ["ok" => 0, "warning" => 0, "error" => 0];
if ($preview !== null) {
    $entries = analyzeEntries($bdd, $preview["entries"]);
    $counts = countStatus($entries);
}
$importable = $counts["ok"] + $counts["warning"];

$statusLabel = ["ok" => "OK", "warning" => "À vérifier", "error" => "Erreur"];
$levelLabel = ["error" => "Erreur", "warning" => "Avertissement", "info" => "Info"];
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Import de publications</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>
        
        <h1 class="txt-center">Import de publications</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="d-flex flex-left flex-column">
                <nav class="bg-color-lg d-flex flex-left flex-column">
                    <h2 class="txt-center">Navigation</h2>
                    <a class="link-1" href="../admin/panel.php">Retour au panneau</a>
                </nav>
        
                <section class="bg-color-lg d-flex flex-left flex-column">
                    <h2 class="txt-center">Informations</h2>
        
                    <?php if ($result !== null) { ?>
                        <h4 class="<?= $result["type"] === "ok" ? "msg-ok" : "msg-error" ?>">
                            <?= $result["type"] === "ok" ? "Terminé" : "Échec" ?>
                        </h4>
                        <?php foreach ($result["lines"] as $line) echo h($line) . "<br>"; ?>
                    <?php } ?>
        
                    <?php if ($preview !== null) { ?>
                        <h4>Fichier : <?= h($preview["filename"]) ?></h4>
                        Entrées lues : <?= count($entries) ?><br>
                        
                        <span class="msg-ok">OK : <?= $counts["ok"] ?></span><br>
                        
                        <span class="lvl-warning">À vérifier : <?= $counts["warning"] ?></span><br>
                        
                        <span class="msg-error">Erreurs (exclues) : <?= $counts["error"] ?></span><br>
                        <br>
                        
                        <form method="post" action="import_publication.php" id="cancel-form">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit">Annuler l'import</button>
                        </form>
                    <?php } elseif ($result === null) { ?>
                        <p class="margin-0">Aucun import en cours.</p>
                    <?php } ?>
                </section>
        
                <div class="horizontal-placeholder"></div>
            </section>
        
            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <?php if ($preview === null) { ?>
                    <!-- ÉTAPE 1 : choix du fichier -->
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center margin-0">Étape 1 : choisir un fichier .bib</h2>
        
                        <p class="txt-center">
                            Sélectionnez un fichier BibTeX (5 Mo maximum). Il sera d'abord analysé : vous verrez le contenu
                            et les anomalies éventuelles avant de valider.
                        </p>
        
                        <form method="post" action="import_publication.php" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="action" value="preview">
                            
                            <div class="flex-main-row">
                                <label>
                                    Fichier .bib
                                    <input type="file" name="bib_file" accept=".bib" required>
                                </label>
                            </div>
                            
                            <div class="horizontal-placeholder"></div>
                            
                            <div class="flex-main-row">
                                <button type="submit">Prévisualiser</button>
                            </div>
                        </form>
        
                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php } else { ?>
                    <!-- ÉTAPE 2 : rapport d'anomalies -->
                    <?php if ($preview["warnings"]) { ?>
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center margin-0">Anomalies dans le fichier</h2>
                        
                        <ul class="issues">
                            <?php foreach ($preview["warnings"] as $w) echo "<li class='lvl-warning'>" . h($w) . "</li>"; ?>
                        </ul>
                        
                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php } ?>

                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center margin-0">Étapes 2 et 3 : prévisualisation, anomalies et validation</h2>
        
                        <p class="txt-center">
                            Les entrées en <b>erreur</b> sont exclues de l'import. Les entrées <b>à vérifier</b> sont importables
                            et cochées par défaut ; décochez celles que vous ne voulez pas importer.
                        </p>
        
                        <form method="post" action="import_publication.php">
                            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                            <input type="hidden" name="action" value="confirm">
        
                            <div class="table-wrap">
                                <table class="import">
                                    <thead>
                                        <tr>
                                            <th class="bg-color-mg"><input type="checkbox" id="check-all" checked title="Tout cocher / décocher"></th>
                                            <th class="bg-color-mg">Ligne</th>
                                            <th class="bg-color-mg">Statut</th>
                                            <th class="bg-color-mg">Type</th>
                                            <th class="bg-color-mg">Clé</th>
                                            <th class="bg-color-mg">Titre</th>
                                            <th class="bg-color-mg">Année</th>
                                            <th class="bg-color-mg">Auteurs</th>
                                            <th class="bg-color-mg">DOI</th>
                                            <th class="bg-color-mg">Anomalies</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($entries as $idx => $e) { $f = $e["fields"]; ?>
                                            <tr class="row-<?= h($e["status"]) ?>">
                                                <td class="bg-color-wh">
                                                    <input type="checkbox" class="row-check" name="selected[]" value="<?= (int)$idx ?>"
                                                            <?= $e["status"] === "error" ? "disabled" : "checked" ?>>
                                                </td>
                                                <td class="bg-color-wh"><?= (int)$e["ligne"] ?></td>
                                                <td class="bg-color-wh"><span class="badge badge-<?= h($e["status"]) ?>"><?= h($statusLabel[$e["status"]]) ?></span></td>
                                                <td class="bg-color-wh"><?= h($e["type"]) ?></td>
                                                <td class="bg-color-wh"><?= h($e["cle"]) ?></td>
                                                <td class="bg-color-wh" title="<?= h($f["title"] ?? "") ?>"><?= h(shorten($f["title"] ?? "", 90)) ?></td>
                                                <td class="bg-color-wh"><?= h($f["year"] ?? "") ?></td>
                                                <td class="bg-color-wh" title="<?= h($f["author"] ?? "") ?>"><?= h(shorten($f["author"] ?? "", 60)) ?></td>
                                                <td class="bg-color-wh"><?= h(shorten($f["doi"] ?? "", 40)) ?></td>
                                                <td class="bg-color-wh">
                                                    <?php if ($e["issues"]) { ?>
                                                        <ul class="issues">
                                                            <?php foreach ($e["issues"] as [$level, $msg]) {
                                                                echo "<li class='lvl-" . h($level) . "'>" . h($levelLabel[$level]) . " : " . h($msg) . "</li>";
                                                            } ?>
                                                        </ul>
                                                    <?php } else { echo "—"; } ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
        
                            <div class="horizontal-placeholder"></div>

                            <div class="flex-main-row">
                                <button type="submit" id="confirm-btn" <?= $importable === 0 ? "disabled" : "" ?>>
                                    Valider l'import
                                </button>

                                <div class="vertical-placeholder"></div>
                                <!-- Rattaché au formulaire d'annulation du panneau latéral (id="cancel-form") -->
                                <button type="submit" form="cancel-form" id="cancel-btn">
                                    Annuler l'import
                                </button>
                            </div>
                            <?php if ($importable === 0) { ?>
                                <p class="txt-center msg-error">Aucune entrée importable : annulez l'import, corrigez le fichier puis réimportez-le.</p>
                            <?php } ?>
                        </form>
        
                        <div class="horizontal-placeholder"></div>
                    </article>
        
                    <script>
                        // Case "tout cocher" + bouton désactivé si plus rien n'est coché
                        // FIXME: wtf is going on here ?
                        (function () {
                            const all = document.getElementById("check-all");
                            const rows = Array.from(document.querySelectorAll(".row-check:not(:disabled)"));
                            const btn = document.getElementById("confirm-btn");
                            function refresh() { if (btn) btn.disabled = !rows.some(c => c.checked); }
                            all.addEventListener("change", () => { rows.forEach(c => c.checked = all.checked); refresh(); });
                            rows.forEach(c => c.addEventListener("change", refresh));
                            refresh();
                        })();
                    </script>
                <?php } ?>
            </section>
        
            <div class="vertical-placeholder"></div>
        </section>
        
        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>