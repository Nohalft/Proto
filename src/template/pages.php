<?php
// ==================================================================================
// This is a template for regular a page file.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../php/";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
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

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// Placeholders
$placeholder_exemple = null;

// ==================================================================================
// Load the file in charge of the logic of this page
include "model/tech_pages.php"
// ==================================================================================
?>
<!DOCTYPE html>
<!--suppress HtmlUnknownTarget -->
<html lang="fr">
    <head>
        <title>Titre</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Titre</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="">Link 1</a>
                <a class="link-1" href="">Link 2</a>
                <a class="link-1" href="">Link 3</a>

                <h2 class="txt-center">Information</h2>

                <?php if ($page_state == $state_success) { ?>
                        Somthing was submited via the form.
                <?php } else { ?>
                        Nothing happened yet.
                <?php } ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="sub-display bg-color-lg flex-main-column">
                    <h2 class="txt-center margin-10 padding-0">Titre</h2>

                    <?php include "view/exemple_form.php" ?>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="sub-display bg-color-lg flex-main-column">
                    <h2 class="txt-center margin-10 padding-0">Titre</h2>

                    <p class="mp-0">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed non risus. Suspendisse lectus tortor,
                        dignissim sit amet, adipiscing nec, ultricies sed, dolor. Cras elementum ultrices diam.
                        Maecenas ligula massa, varius a, semper congue, euismod non, mi. Proin porttitor, orci nec nonummy molestie,
                        enim est eleifend mi, non fermentum diam nisl sit amet erat. Duis semper. Duis arcu massa, scelerisque vitae,
                        consequat in, pretium a, enim. Pellentesque congue. Ut in risus volutpat libero pharetra tempor.
                        Cras vestibulum bibendum augue. Praesent egestas leo in pede. Praesent blandit odio eu enim.
                        Pellentesque sed dui ut augue blandit sodales. Vestibulum ante ipsum primis in faucibus orci luctus et
                        ultrices posuere cubilia Curae; Aliquam nibh. Mauris ac mauris sed pede pellentesque fermentum.
                        Maecenas adipiscing ante non diam sodales hendrerit.
                        Ut velit mauris, egestas sed, gravida nec, ornare ut, mi. Aenean ut orci vel massa suscipit pulvinar.
                        Nulla sollicitudin. Fusce varius, ligula non tempus aliquam, nunc turpis ullamcorper nibh,
                        in tempus sapien eros vitae ligula. Pellentesque rhoncus nunc et augue. Integer id felis.
                        Curabitur aliquet pellentesque diam. Integer quis metus vitae elit lobortis egestas.
                        Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Morbi vel erat non mauris convallis vehicula.
                        Nulla et sapien. Integer tortor tellus, aliquam faucibus, convallis id, congue eu, quam.
                        Mauris ullamcorper felis vitae erat. Proin feugiat, augue non elementum posuere, metus purus iaculis lectus,
                        et tristique ligula justo vitae magna. Aliquam convallis sollicitudin purus. Praesent aliquam, enim at
                        fermentum mollis, ligula massa adipiscing nisl, ac euismod nibh nisl eu lectus. Fusce vulputate sem at sapien.
                        Vivamus leo. Aliquam euismod libero eu enim. Nulla nec felis sed leo placerat imperdiet. Aenean suscipit
                        nulla in justo. Suspendisse cursus rutrum augue. Nulla tincidunt tincidunt mi. Curabitur iaculis,
                        lorem vel rhoncus faucibus, felis magna fermentum augue, et ultricies lacus lorem varius purus. Curabitur eu amet.
                    </p>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
