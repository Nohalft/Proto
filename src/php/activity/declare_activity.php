<?php
// ==================================================================================
// Page dedicated to the declaration of new activities.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/activity_utils.php";
require_once $_PHP . "utils/campaign_utils.php";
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
$page_state = $state_default;

// Advanced page state
$state_declared_default = 2;    // When the first form was filled
$state_declared_complet = 3;    // When the second form was filled
$state_frozen           = -4;   // The dates of the activity belong to a frozen period

// Rough data used to define information used in the file.
$username   = $_SESSION["username"];
$groups     = getUserAffiliationsName($bdd, $username); // List of all the structures which the user is affiliated with
$categories = getActivityCategory($bdd);                // List of all the categories

// Placeholders
$role_nom_declare = "Non renseigné";

// ==================================================================================
// Load the file in charge of the logic of this page
include "model/tech_declare_act.php";
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Déclarer une activité</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Déclarer une activité</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class='link-1' href='research_activity.php'>Chercher une activité</a>

                <h2 class="txt-center">Informations</h2>
                <?php if ($page_state == $state_success) { ?>
                    <p>L'activité a été déclaré.</p>
                <?php }
                elseif ($page_state == $state_error) { ?>
                    <p>Erreur lors de la déclaration</p>
                <?php }
                elseif ($page_state == $state_frozen) { ?>
                    <p>Cette période est gelée : il n'est plus possible d'y déclarer une activité.</p>
                <?php }
                elseif ($page_state < 0) { ?>
                    <p>Erreur</p>
                <?php } ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2>Déclaration</h2>

                    <?php
                        if ($page_state == $state_default)
                            include "./view/declare_default.php";
                        if ($page_state == $state_declared_default)
                            include "./view/declare_complet.php";
                    ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
