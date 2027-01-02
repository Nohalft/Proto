<?php
// ==================================================================================
// Page dedicated to the modification of the activities.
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
require_once $_PHP . "utils/mail_utils.php";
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
$state_EmptyInputFormat= -2;    // Nothing was sent by the form
$state_DuplicateIssue  = -3;    // Nothing was changed in the form
$state_frozen          = -4;    // The activity belongs to a frozen period

// Rough data used to define information used in the file.
$username  = $_SESSION["username"];
$activities= getUserActivities($bdd, $username);    // List of all the user's activities.
$modify    = false;
$add       = false;

// Placeholders
$activity  = null;
$mailSent  = false;

// ==================================================================================
// Load the file in charge of the logic of this page
include "model/tech_modify_act.php";
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Modifier d'activité</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center"><?php
         if ($modify) {
             echo "Modifier une activité";
         } elseif ($add) {
             echo "Ajouter un participant";
         } else {
             echo "Erreur";
         }?></h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="<?= "research_activity.php?id_activite=" . $activity["idactivite"]?>">Aperçut de l'activité</a>
                <a class="link-1" href="research_activity.php">Chercher une activité</a>
                <a class="link-1" href="declare_activity.php">Déclarer une activité</a>

                <h2 class="txt-center">Informations</h2>

                <?php
                if ($page_state == $state_EmptyInputFormat) {
                    echo "<p>Champ invalide : renseignez au moins un champ à modifier.</p>";
                }
                elseif ($page_state == $state_DuplicateIssue) {
                    echo "<p>Aucune modification effectuée !</p>";
                }
                elseif ($page_state == $state_frozen) {
                    echo "<p>Cette période est gelée : il n'est plus possible de modifier l'activité.</p>";
                }
                elseif ($add && $page_state == $state_success) {
                    echo "<p>Participant ajouté ! Il est en attente jusqu'à ce qu'il accepte.</p>";
                    if (!$mailSent) {
                        echo "<p>Le mail n'a pas pu être envoyé : il verra l'invitation à sa prochaine connexion.</p>";
                    }
                }
                elseif ($page_state == $state_success) {
                    echo "<p>Activité modifiée !</p>";
                    if (isset($oldValue)) {
                        echo "<p>" . htmlspecialchars($oldValue) . "</p>";
                    }
                }
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center"><?php
                        if ($modify) {
                            echo "Modification de l'activité";
                        } elseif ($add) {
                            echo "Ajout d'un participant";
                        } else {
                            echo "Erreur";
                        }?></h2>

                    <?php if ($modify) {
                        include "./view/activity.php";
                    }
                    elseif ($add) {
                        include "./view/addParticipation.php";
                    } ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>