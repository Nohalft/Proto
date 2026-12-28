<?php
// ==================================================================================
// Home page
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "./";

session_start();
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
// ==================================================================================
/** @var $bdd PDO */

$username = $_SESSION["username"];
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Profile</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <header class="bg-color-bu flex-main-row">
            <div class="d-flex flex-left width-quarter padding-10"></div>

            <div class="d-flex flex-center width-half">
                <a href="index.php"><img src="../img/Logo_UPHF.png" alt="Logo UPHF" id="logo"></a>
            </div>

            <div class="d-flex flex-right width-quarter padding-10">
                <a class="link-1" href="./auth/logout.php">Se déconnecter</a>
            </div>
        </header>

        <h1 class="txt-center">Profil</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="personal_profile/view.php">Fiche personnel</a>
                <a class="link-1" href="activity/research_activity.php">Activités</a>
                <a class="link-1" href="activity/invitations.php">Invitations</a>
                <a class="link-1" href="activity/catalog.php">Catalogue</a>
                <a class="link-1" href="admin/panel.php">Panneau administratif</a> <!-- Will be moved when Admin is properly define -->
                <a class="link-1" href="activity/report_activity.php">Rapport d'activité</a>
                <a class="link-1" href="activity/import_publication.php">Import publication</a>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <p>Identifiant : <?=htmlspecialchars($username)?></p>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
