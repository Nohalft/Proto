<?php
session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/check.php";

require_once "../utils/bdd_connect.php"; require_once "../utils/user_utils.php";
/** @var $bdd PDO */

if (!hasPermission($bdd, $_SESSION["username"], 301)) {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Panneau admin</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Panel administrateur</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class='link-1 txt-color-bk' href='user_select.php'>Trouver une fiche personnel</a>
                <a class='link-1 txt-color-bk' href='create_user.php'>Créer un compte utilisateur</a>
            </nav>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Titre</h2>

                    <p class="margin-0">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed non risus. Suspendisse lectus tortor,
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

        <footer class="bg-color-bu"></footer>
    </body>
</html>
