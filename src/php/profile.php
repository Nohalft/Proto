<?php
session_start();
$_SESSION["__auth__"] = "./";
require_once __DIR__ . "/auth/check.php";

require_once "./utils/bdd_connect.php";
/** @var $bdd PDO */

$username = $_SESSION["username"];

?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Profile</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <header class="bg-color-bu d-flex">
            <div class="placeholder d-flex flex-1 flex-center"></div>

            <div class="d-flex flex-1">
                <a href="index.php"><img src="../img/Logo_UPHF.png" alt="Logo UPHF" id="logo"></a>
            </div>

            <div class="d-flex flex-1 flex-right">
                <a class="link-1 txt-color-bk" href="./auth/logout.php">Se déconnecter</a>
            </div>
        </header>

        <h1 class="txt-center">Profil</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1 txt-color-bk" href="personal_profile/view.php">Fiche personnel</a>
                <a class="link-1 txt-color-bk" href="./admin/panel.php">Panneau administratif</a> <!-- Will be moved when Admin is properly define -->
                <a class="link-1 txt-color-bk" href="activity/declare_activity.php">Déclarer une activité</a>
                <a class="link-1 txt-color-bk" href="activity/catalog.php">Ajouter un type</a> <!--  Will be moved when Admin is properly define -->
                <a class="link-1 txt-color-bk" href="activity/modify_activity.php">Modifier activité</a>
                <a class="link-1 txt-color-bk" href="../trash_bin/modify_rattachement.php">Modifier rattachement</a>
                <a class="link-1 txt-color-bk" href="activity/import_publication.php">Import publication</a>
            </nav>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <p>Identifiant : <?=htmlspecialchars($username)?></p><br>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "./utils/main_footer.html"; ?>
    </body>
</html>
