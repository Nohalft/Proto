<?php
// ==================================================================================
// Page displaying all types ordered by categories.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/activity_utils.php";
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
$state_EmptyInputFormat= -2;    // One of the field wasn't filled properly
$state_duplicateIssue  = -3;    // A type or category with the same name already exist
$state_unchangedIssue  = -4;    // Nothing was changed while updating

// Rough data used to define information used in the file.
$visible  = false;

// Placeholders for visual modification
// depending on the choice between type and category
$adding = $_GET["adding"] ?? null;
$updating = $_GET["updating"] ?? null;

if (hasPermission($bdd, $_SESSION["username"], 301)) {
    $visible = true;
}

// ==================================================================================
// Load the file in charge of the logic of this page
include "./model/tech_catty.php"
// ==================================================================================
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Catalogue</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <?php if (!$adding && !$updating) { ?>
            <h1 class="txt-center">Catalogue</h1>
        <?php } elseif ($adding) { ?>
            <h1 class="txt-center">Ajouter</h1>
        <?php } else { ?>
            <h1 class="txt-center">Modifier</h1>
        <?php } ?>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="d-flex flex-left flex-column">
                <?php if ($visible) { ?>
                    <h2 class="txt-center">Navigation</h2>

                    <?php if ($adding || $updating) { ?>
                        <a class="link-1" href="catalog.php">Catalogue</a>
                    <?php } ?>

                    <?php if (!($adding == "category")) { ?>
                        <a class="link-1" href="catalog.php?adding=category">Ajouter une catégorie</a>
                    <?php } ?>

                    <?php if (!($updating == "category")) { ?>
                        <a class="link-1" href="catalog.php?updating=category">Modifier une catégorie</a>
                    <?php } ?>

                    <?php if (!($adding == "type")) { ?>
                        <a class="link-1" href="catalog.php?adding=type">Ajouter un type</a>
                    <?php } ?>

                    <?php if (!($updating == "type")) { ?>
                        <a class="link-1" href="catalog.php?updating=type">Modifier un type</a>
                    <?php } ?>

                    <h2 class="txt-center">Information</h2>

                    <?php
                    if ($page_state == $state_EmptyInputFormat) {
                        echo "<p>Saisissez un nom de catégorie ou un type d'activité.</p>";
                    }
                    elseif ($page_state == $state_unchangedIssue) {
                        echo "<p>Impossible de modifier : cette entrée n'a pas étaie modifiée.</p>";
                    }
                    elseif ($adding && $page_state == $state_duplicateIssue) {
                        echo "<p>Impossible d'ajouter : cette entrée existe déjà dans le catalogue.</p>";
                    }
                    elseif ($updating && $page_state == $state_duplicateIssue) {
                        echo "<p>Impossible de modifier : cette entrée existe déjà dans le catalogue.</p>";
                    }
                    elseif ($adding && $page_state == $state_success) {
                        echo "<p>L'élément a bien été ajouté au catalogue.</p>";
                    }
                    elseif ($updating && $page_state == $state_success) {
                        echo "<p>L'élément a bien été modifié au catalogue.</p>";
                    }
                    elseif ($page_state == $state_error) {
                        echo "<p>Une erreur inattendu est survenue.</p>";
                    }
                    ?>
                <?php } ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <?php
                    if (!$adding && !$updating)     { include "./view/catalog/catalog.php"; }
                    elseif ($adding == "category")  { include "./view/catalog/create_category.php"; }
                    elseif ($adding == "type")      { include "./view/catalog/create_type.php"; }
                    elseif ($updating == "category"){ include "./view/catalog/modify_category.php"; }
                    elseif ($updating == "type")    { include "./view/catalog/modify_type.php"; }
                    else {echo "Erreur lors de l'affichage.";}
                    ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>