<?php
// ==================================================================================
// Page where the user configures the reminders they receive by mail.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/reminder_utils.php";
require_once $_PHP . "utils/campaign_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // Le réglage a été enregistré
$state_error   = -1;    // Erreur de la base de données
$page_state    = $state_default;

// Advanced page state
$state_deleted       = 2;     // L'échéance a été supprimée
$state_InvalidDays   = -2;    // Le nombre de jours est invalide
$state_EmptyInput    = -3;    // Le nom ou une date de l'échéance est manquant
$state_InvalidDates  = -4;    // Le rappel est dans le passé ou après l'échéance
$state_notFound      = -5;    // L'échéance à supprimer n'existe pas

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// ==================================================================================
// Load the file in charge of the logic of this page
include "model/tech_reminders.php";
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Rappels</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Rappels</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="research_activity.php">Chercher une activité</a>
                <a class="link-1" href="declare_activity.php">Déclarer une activité</a>

                <h2 class="txt-center">Informations</h2>

                <?php
                if ($page_state == $state_success) {
                    echo "<p class='mp-0'>Enregistré !</p>";
                } elseif ($page_state == $state_deleted) {
                    echo "<p class='mp-0'>Échéance supprimée.</p>";
                } elseif ($page_state == $state_InvalidDays) {
                    echo "<p class='mp-0'>Veuillez choisir un nombre de jours entre 1 et " . MAX_REMINDER_DAYS . ".</p>";
                } elseif ($page_state == $state_EmptyInput) {
                    echo "<p class='mp-0'>Veuillez renseigner le nom et les deux dates de l'échéance.</p>";
                } elseif ($page_state == $state_InvalidDates) {
                    echo "<p class='mp-0'>La date de rappel doit être entre aujourd'hui et la date de l'échéance.</p>";
                } elseif ($page_state == $state_notFound) {
                    echo "<p class='mp-0'>Cette échéance n'existe plus.</p>";
                } elseif ($page_state == $state_error) {
                    echo "<p class='mp-0'>Erreur de la base de données : rien n'a été modifié.</p>";
                } else {
                    echo "<p class='mp-0'>Les rappels sont envoyés par mail.</p>";
                }
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <?php include "view/reminder_settings.php"; ?>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="bg-color-lg flex-main-column sub-display">
                    <?php include "view/deadlines.php"; ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
