<?php
/**
 * Page d'import de publications depuis un fichier .bib (BibTeX).
 *
 * À placer dans src/php/admin/ (même dossier que create_user.php).
 * Le fichier envoyé n'est JAMAIS stocké : on lit son contenu depuis le fichier
 * temporaire de PHP, on l'analyse, puis on insère les entrées dans la table
 * ImportPublication. PHP supprime lui-même le fichier temporaire en fin de requête.
 */
session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/check.php";

require_once "../utils/bdd_connect.php"; require_once "../utils/user_utils.php"; require_once "../utils/import_publication_utils.php";
/** @var $bdd PDO */

// Même droit que le panneau admin ("Accéder à des fonctions admin")
if (!hasPermission($bdd, $_SESSION["username"], 301)) {
    header("Location: ../index.php");
    exit;
}

// ---------------------------------------------------------------------
// Traitement du formulaire (Post/Redirect/Get : le résultat passe par la session)
// ---------------------------------------------------------------------
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    $report = ["ok" => false, "message" => "", "inserted" => 0, "duplicates" => 0, "found" => 0, "errors" => []];
    $file = $_FILES["bib_file"] ?? null;

    if ($file === null || $file["error"] === UPLOAD_ERR_NO_FILE) {
        $report["message"] = "Aucun fichier sélectionné.";
    } elseif ($file["error"] !== UPLOAD_ERR_OK) {
        $report["message"] = "Le fichier n'a pas pu être envoyé (code " . (int)$file["error"] . ").";
    } elseif (strtolower(pathinfo($file["name"], PATHINFO_EXTENSION)) !== "bib") {
        $report["message"] = "Le fichier doit avoir l'extension .bib.";
    } elseif ($file["size"] > MAX_BIB_SIZE) {
        $report["message"] = "Le fichier dépasse 5 Mo.";
    } elseif (!is_uploaded_file($file["tmp_name"])) {
        $report["message"] = "Envoi de fichier invalide.";
    } else {
        // On ne lit que le contenu : le fichier n'est ni déplacé ni copié.
        $content = file_get_contents($file["tmp_name"]);
        $content = preg_replace('/^\xEF\xBB\xBF/', "", $content);          // retire un éventuel BOM
        // Pas de mbstring requis : un texte est de l'UTF-8 valide si le motif /u l'accepte.
        if (preg_match('//u', $content) !== 1) {
            // Sinon on le considère comme de l'ISO-8859-1 (Latin-1) et on le convertit octet par octet.
            $content = preg_replace_callback('/[\x80-\xFF]/', function ($m) {
                $b = ord($m[0]);
                return $b < 0xC0 ? "\xC2" . chr($b) : "\xC3" . chr($b - 64);
            }, $content);
        }

        $entries = parseBib($content);
        $report["found"] = count($entries);

        if ($report["found"] === 0) {
            $report["message"] = "Aucune entrée BibTeX n'a été trouvée dans ce fichier.";
        } else {
            $res = importEntries($bdd, $entries);
            $report["ok"] = $res["inserted"] > 0 || ($res["duplicates"] > 0 && !$res["errors"]);
            $report["inserted"] = $res["inserted"];
            $report["duplicates"] = $res["duplicates"];
            $report["errors"] = $res["errors"];
        }
    }

    $_SESSION["import_report"] = $report;
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

$report = $_SESSION["import_report"] ?? null;
unset($_SESSION["import_report"]);
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Import de publications</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
    <?php include "../utils/main_header.html"; ?>

    <h1 class="txt-center">Import de publications</h1>

    <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
        <div class="horizontal-placeholder"></div>
        <div class="vertical-placeholder"></div>

        <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
            <nav class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>
                <a class="link-1 txt-color-bk" href="../admin/panel.php">Retour au panneau</a>
            </nav>

            <section class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Résultat</h2>
                <?php if ($report !== null) {
                    if ($report["message"] !== "") {
                        echo "<h4>" . htmlspecialchars($report["message"]) . "</h4>";
                    } else {
                        echo "<h4>" . ($report["errors"] ? "Import terminé avec des erreurs" : "Import terminé") . "</h4>";
                        echo "Entrées trouvées : " . (int)$report["found"] . "<br>";
                        echo "Importées : " . (int)$report["inserted"] . "<br>";
                        echo "Déjà présentes (ignorées) : " . (int)$report["duplicates"] . "<br>";
                        foreach ($report["errors"] as $err) {
                            echo "<br>" . htmlspecialchars($err);
                        }
                    }
                } else {
                    echo "<p class='margin-0'>Aucun import effectué.</p>";
                } ?>
            </section>

            <div class="horizontal-placeholder"></div>
        </section>

        <div class="vertical-placeholder"></div>

        <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
            <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                <h2 class="txt-center margin-0">Importer un fichier .bib</h2>

                <p class="txt-center">
                    Sélectionnez un fichier BibTeX (5 Mo maximum).
                </p>

                <form class="max-width" method="post" action="import_publication.php" enctype="multipart/form-data">
                    <div class="d-flex flex-center flex-column">
                        <div class="d-flex flex-center flex-row">
                            <label>
                                Fichier .bib
                                <input type="file" name="bib_file" accept=".bib" required>
                            </label>
                        </div>
                    </div>

                    <div class="horizontal-placeholder"></div>

                    <div>
                        <button type="submit">Importer</button>
                    </div>
                </form>

                <div class="horizontal-placeholder"></div>
            </article>
        </section>

        <div class="vertical-placeholder"></div>
    </section>

    <?php include "../utils/main_footer.html"; ?>
    </body>
</html>