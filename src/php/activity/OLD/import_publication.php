<?php
// ==================================================================================
// Import publications from a .bib file (BibTeX).
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
require_once $_PHP . "utils/import_publication_utils.php";
require_once $_PHP . "utils/mail_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // L'import a été validé
$state_error   = -1;    // Erreur de la base de données
$page_state    = $state_default;

// Advanced page state
$state_abandoned     = 2;     // La prévisualisation a été abandonnée
$state_InvalidForm   = -2;    // Le formulaire a expiré
$state_noFile        = -3;    // Aucun fichier n'a été envoyé
$state_fileTooBig    = -4;    // Le fichier dépasse la taille maximale
$state_uploadError   = -5;    // Le fichier n'a pas pu être envoyé
$state_wrongFormat   = -6;    // Le fichier n'est pas un .bib
$state_noEntry       = -7;    // Aucune entrée n'a été trouvée dans le fichier
$state_tooManyEntries= -8;    // Le fichier contient trop d'entrées
$state_noPreview     = -9;    // Aucune prévisualisation n'est en cours
$state_noSelection   = -10;   // Aucune entrée n'a été cochée

// Rough data used to define information used in the file.
$username = $_SESSION["username"];
if (empty($_SESSION["import_csrf"])) {
    $_SESSION["import_csrf"] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION["import_csrf"];

$statusName = ["ok" => "OK", "warning" => "À vérifier", "error" => "Erreur"];
$statusLvl = ["error" => "Erreur", "warning" => "Avertissement", "info" => "Info"];

// Placeholders
$bilan         = [];    // Nombre de publications concernées par la dernière action
$liste_entries = [];
$nb_par_statut = [];

// ---------------------------------------------------------------------
// 1. Traitement des formulaires
//    La page est ensuite rechargée : le résultat passe par la session.
// ---------------------------------------------------------------------
if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
    if (count($_POST) == 0) {
        // PHP vide le formulaire quand l'envoi dépasse la taille acceptée par le serveur
        $page_state = $state_fileTooBig;
    } elseif (!hash_equals($csrf, (string)($_POST["csrf"] ?? ""))) {
        $page_state = $state_InvalidForm;
    }

    // Étape 1 : lecture du fichier, sans rien écrire en base
    elseif (isset($_POST["previsualiser"])) {
        unset($_SESSION["import_preview"]);
        $fichier = $_FILES["bib_file"] ?? null;

        if ($fichier == null || $fichier["error"] == UPLOAD_ERR_NO_FILE) {
            $page_state = $state_noFile;
        } elseif ($fichier["error"] == UPLOAD_ERR_INI_SIZE || $fichier["size"] > MAX_BIB_SIZE) {
            $page_state = $state_fileTooBig;
        } elseif ($fichier["error"] != UPLOAD_ERR_OK) {
            $page_state = $state_uploadError;
        } elseif (strtolower(pathinfo($fichier["name"], PATHINFO_EXTENSION)) != "bib") {
            $page_state = $state_wrongFormat;
        } else {
            // Le fichier n'est pas conservé : seules ses entrées sont gardées en session
            $contenu = parseBib(convertToUtf8(file_get_contents($fichier["tmp_name"])));

            if (count($contenu["entries"]) == 0) {
                $page_state = $state_noEntry;
            } elseif (count($contenu["entries"]) > MAX_ENTRIES) {
                $page_state = $state_tooManyEntries;
            } else {
                $_SESSION["import_preview"] = [
                    "filename" => basename($fichier["name"]),
                    "entries"  => $contenu["entries"],
                    "warnings" => $contenu["warnings"]
                ];
            }
        }
    }

    // Étape 3 : validation des entrées cochées
    elseif (isset($_POST["valider"])) {
        if (!isset($_SESSION["import_preview"])) {
            $page_state = $state_noPreview;
        } else {
            // L'analyse est refaite : la base a pu changer depuis la prévisualisation
            $entrees_cochees  = (array)($_POST["selected"]  ?? []);
            $coauteurs_coches = (array)($_POST["coauteurs"] ?? []);
            $a_importer       = [];
            foreach (analyzeEntries($bdd, $username, $_SESSION["import_preview"]["entries"]) as $index => $entree) {
                if ($entree["status"] != "error" && in_array($index, $entrees_cochees)) {
                    // Seuls les co-auteurs proposés ET cochés sont rattachés
                    $coches = (array)($coauteurs_coches[$index] ?? []);
                    $entree["coauteurs"] = array_intersect_key($entree["coauteurs"], array_flip(array_filter($coches, "is_string")));
                    $a_importer[] = $entree;
                }
            }

            if (count($a_importer) == 0) {
                $page_state = $state_noSelection;
            } else {
                try {
                    $bilan = addImport($bdd, $username, $_SESSION["import_preview"]["filename"], $a_importer);
                    unset($_SESSION["import_preview"]);
                    $page_state = $state_success;

                    // Un seul mail par co-auteur, même pour plusieurs publications
                    foreach ($bilan["invitations"] as $coauteur => $titres) {
                        sendPublicationInvitation($bdd, $username, $coauteur, $titres);
                    }
                }
                catch (PDOException $e) {
                    error_log($e->getMessage());
                    $page_state = $state_error;
                }
            }
        }
    }

    // Abandon de la prévisualisation
    elseif (isset($_POST["abandonner"])) {
        unset($_SESSION["import_preview"]);
        $page_state = $state_abandoned;
    }

    // Le bouton est envoyé en dernier : s'il manque, PHP a coupé le formulaire, trop long (max_input_vars)
    else {
        $page_state = $state_tooManyEntries;
    }

    $_SESSION["import_result"] = ["state" => $page_state, "bilan" => $bilan];
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// ---------------------------------------------------------------------
// 2. Résultat de la dernière action
// ---------------------------------------------------------------------
if (isset($_SESSION["import_result"])) {
    $page_state = $_SESSION["import_result"]["state"];
    $bilan      = $_SESSION["import_result"]["bilan"];
    unset($_SESSION["import_result"]);
}

// ---------------------------------------------------------------------
// 3. Prévisualisation en cours
// ---------------------------------------------------------------------
$preview = $_SESSION["import_preview"] ?? null;
if ($preview) {
    $liste_entries = analyzeEntries($bdd, $username, $preview["entries"]);
    $nb_par_statut = countStatus($liste_entries);
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Import de publications</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
        <link rel="stylesheet" type="text/css" href="../../css/special_style/import.css">
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Import de publications</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="cancel_import.php">Mes imports</a>
                <a class="link-1" href="research_activity.php">Chercher une activité</a>
                <a class="link-1" href="declare_activity.php">Déclarer une activité</a>

                <h2 class="txt-center">Informations</h2>

                <?php
                if ($page_state == $state_success) {
                    echo "<p class='mp-0 msg-ok'>Import validé !</p>";
                    echo "<p class='mp-0'>Publications ajoutées : " . $bilan["ajoutees"] . "</p>";
                    echo "<p class='mp-0'>Déjà en base, rattachées à vous : " . $bilan["rattachees"] . "</p>";
                    echo "<p class='mp-0'>Co-auteurs invités, en attente de leur réponse : " . count($bilan["invitations"]) . "</p>";
                } elseif ($page_state == $state_abandoned) {
                    echo "<p class='mp-0'>Prévisualisation abandonnée, rien n'a été enregistré.</p>";
                } elseif ($page_state == $state_InvalidForm) {
                    echo "<p class='mp-0 msg-error'>Formulaire expiré, veuillez recommencer.</p>";
                } elseif ($page_state == $state_noFile) {
                    echo "<p class='mp-0 msg-error'>Veuillez choisir un fichier.</p>";
                } elseif ($page_state == $state_fileTooBig) {
                    echo "<p class='mp-0 msg-error'>Le fichier dépasse la taille maximale acceptée.</p>";
                } elseif ($page_state == $state_uploadError) {
                    echo "<p class='mp-0 msg-error'>Le fichier n'a pas pu être envoyé.</p>";
                } elseif ($page_state == $state_wrongFormat) {
                    echo "<p class='mp-0 msg-error'>Le fichier doit avoir l'extension .bib.</p>";
                } elseif ($page_state == $state_noEntry) {
                    echo "<p class='mp-0 msg-error'>Aucune publication lisible n'a été trouvée dans ce fichier.</p>";
                } elseif ($page_state == $state_tooManyEntries) {
                    echo "<p class='mp-0 msg-error'>Le fichier contient trop d'entrées : veuillez le découper.</p>";
                } elseif ($page_state == $state_noPreview) {
                    echo "<p class='mp-0 msg-error'>Aucune prévisualisation en cours, veuillez renvoyer le fichier.</p>";
                } elseif ($page_state == $state_noSelection) {
                    echo "<p class='mp-0 msg-error'>Aucune entrée importable n'est cochée : rien n'a été importé.</p>";
                } elseif ($page_state == $state_error) {
                    echo "<p class='mp-0 msg-error'>Erreur de la base de données : rien n'a été modifié.</p>";
                } elseif (!$preview) {
                    echo "<p class='mp-0'>Aucun import en cours.</p>";
                }
                ?>

                <?php if ($preview) { ?>
                    <div class="horizontal-placeholder"></div>

                    <p class="mp-0">Fichier : <?= htmlspecialchars($preview["filename"]) ?></p>
                    <p class="mp-0">Entrées lues : <?= count($liste_entries) ?></p>
                    <p class="mp-0 msg-ok">OK : <?= $nb_par_statut["ok"] ?></p>
                    <p class="mp-0 lvl-warning">À vérifier : <?= $nb_par_statut["warning"] ?></p>
                    <p class="mp-0 msg-error">Erreurs (exclues) : <?= $nb_par_statut["error"] ?></p>
                <?php } ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <?php if (!$preview) { ?>
                    <!-- Étape 1 : choix du fichier -->
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center">Étape 1 : choisir un fichier .bib</h2>

                        <p class="txt-center">
                            Sélectionnez un fichier BibTeX (5 Mo maximum). Il sera d'abord analysé : vous verrez le contenu
                            et les anomalies éventuelles avant de valider.
                        </p>

                        <form class="width-full" action="import_publication.php" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">

                            <div class="flex-main-column form-fields">
                                <div>
                                    <label>
                                        Fichier .bib :
                                        <input type="file" name="bib_file" accept=".bib" required>
                                    </label>
                                </div>
                            </div>

                            <div class="horizontal-placeholder"></div>

                            <div class="d-flex">
                                <div class="vertical-placeholder"></div>

                                <button class="link-2" type="submit" name="previsualiser">Prévisualiser</button>

                                <div class="vertical-placeholder"></div>
                            </div>
                        </form>

                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php } else { ?>
                    <!-- Étapes 2 et 3 : rapport d'anomalies et validation -->
                    <article class="bg-color-lg flex-main-column sub-display">
                        <?php if (count($preview["warnings"]) > 0) { ?>
                            <h2 class="txt-center">Anomalies dans le fichier</h2>

                            <ul class="issues">
                                <?php foreach ($preview["warnings"] as $anomalie) { ?>
                                    <li class="lvl-warning"><?= htmlspecialchars($anomalie) ?></li>
                                <?php } ?>
                            </ul>
                        <?php } ?>

                        <h2 class="txt-center">Étapes 2 et 3 : prévisualisation, anomalies et validation</h2>

                        <p class="txt-center">
                            Les entrées en <b>erreur</b> sont exclues de l'import. Les entrées <b>à vérifier</b> sont importables
                            et cochées par défaut ; décochez celles que vous ne voulez pas importer.
                            Les <b>co-auteurs</b> cochés seront invités par mail à confirmer leur participation.
                        </p>

                        <form class="width-full" action="import_publication.php" method="post">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">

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
                                            <th class="bg-color-mg">Co-auteurs du laboratoire</th>
                                            <th class="bg-color-mg">DOI</th>
                                            <th class="bg-color-mg">Anomalies</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($liste_entries as $index => $entree) {
                                            $titre   = $entree["fields"]["title"]  ?? "";
                                            $annee   = $entree["fields"]["year"]   ?? "";
                                            $auteurs = $entree["fields"]["author"] ?? "";
                                            $doi     = $entree["fields"]["doi"]    ?? ""; ?>
                                            <tr class="row-<?= $entree["status"] ?>">
                                                <td class="bg-color-wh">
                                                    <input type="checkbox" class="row-check" name="selected[]" value="<?= $index ?>"
                                                        <?= $entree["status"] == "error" ? "disabled" : "checked" ?>>
                                                </td>
                                                <td class="bg-color-wh"><?= $entree["ligne"] ?></td>
                                                <td class="bg-color-wh"><span class="badge badge-<?= $entree["status"] ?>"><?= $statusName[$entree["status"]] ?></span></td>
                                                <td class="bg-color-wh"><?= htmlspecialchars($entree["type"]) ?></td>
                                                <td class="bg-color-wh"><?= htmlspecialchars($entree["cle"]) ?></td>
                                                <td class="bg-color-wh" title="<?= htmlspecialchars($titre) ?>"><?= htmlspecialchars(shorten($titre, 90)) ?></td>
                                                <td class="bg-color-wh"><?= htmlspecialchars($annee) ?></td>
                                                <td class="bg-color-wh" title="<?= htmlspecialchars($auteurs) ?>"><?= htmlspecialchars(shorten($auteurs, 60)) ?></td>
                                                <td class="bg-color-wh">
                                                    <?php if ($entree["status"] == "error" || count($entree["coauteurs"]) == 0) {
                                                        echo "—";
                                                    } else {
                                                        foreach ($entree["coauteurs"] as $coauteur) { ?>
                                                            <label>
                                                                <input type="checkbox" name="coauteurs[<?= $index ?>][]" value="<?= htmlspecialchars($coauteur["utilisateur"]) ?>"
                                                                    <?= $coauteur["precision"] == "complet" ? "checked" : "" ?>>
                                                                <?= htmlspecialchars($coauteur["prenom"] . " " . $coauteur["nom"]) ?>
                                                            </label><br>
                                                        <?php }
                                                    } ?>
                                                </td>
                                                <td class="bg-color-wh"><?= htmlspecialchars(shorten($doi, 40)) ?></td>
                                                <td class="bg-color-wh">
                                                    <ul class="issues">
                                                        <?php foreach ($entree["issues"] as [$niveau, $message]) { ?>
                                                            <li class="lvl-<?= $niveau ?>"><?= $statusLvl[$niveau] ?> : <?= htmlspecialchars($message) ?></li>
                                                        <?php } ?>
                                                    </ul>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="horizontal-placeholder"></div>

                            <div class="d-flex">
                                <div class="vertical-placeholder"></div>

                                <button class="link-2" type="submit" name="valider">Valider l'import</button>

                                <div class="vertical-placeholder"></div>

                                <button class="link-2" type="submit" name="abandonner">Abandonner</button>

                                <div class="vertical-placeholder"></div>
                            </div>
                        </form>

                        <div class="horizontal-placeholder"></div>
                    </article>

                    <script>
                        // La case de l'en-tête coche ou décoche toutes les entrées importables
                        document.getElementById("check-all").addEventListener("change", function () {
                            for (const box of document.querySelectorAll(".row-check:not(:disabled)")) {
                                box.checked = this.checked;
                            }
                        });
                    </script>
                <?php } ?>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
