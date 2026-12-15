<?php
session_start();
require_once "../utils/bdd_connect.php";
require_once "../utils/user_utils.php";
require_once "../utils/activity_utils.php";

/** @var $bdd PDO */
// TODO: find why it crash when declaring activity.

if (!isset($_SESSION["username"])) {
    header("Location: ../auth/login.php"); // adapte le chemin
    exit;
}

// États de la page
$state_default = 0;
$state_success = 1;           // L'activité est déclarée et ajoutée dans la base de données
$state_declared_default = 2;
$state_declared_complet = 3;
$state_error   = -1;
$pageState = $state_default;

$username = $_SESSION["username"];
$role_nom_declare = "Non renseigné";

// Liste des noms de structure rattachée à l'utilisateur.
$liste_groupe = getUserAffiliationsName($bdd, $username);

// Liste des catégories (id et nom).
$list_categories = getActivityCategory($bdd);

include "model/tech_declare_activity.php";
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Déclarer une activité</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Déclarer une activité</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class='link-1 txt-color-bk' href='research_activity.php'>Chercher une activité</a>
                <a class='link-1 txt-color-bk' href='modify_activity.php'>Modifier une activité</a>

                <h2 class="txt-center">Informations</h2>
                <?php if ($pageState === $state_success) { ?>
                    <p>L'activité a été déclaré.</p>
                <?php }
                elseif ($pageState == $state_error) { ?>
                    <p>Erreur lors de la déclaration</p>
                <?php }
                elseif ($pageState < 0) { ?>
                    <p>Erreur</p>
                <?php } ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2>Déclaration</h2>

                    <?php
                        if ($pageState === $state_default)
                            include "./view/declare_default.php";
                        if ($pageState === $state_declared_default)
                            include "./view/declare_complet.php";
                    ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>
