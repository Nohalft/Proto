<?php
session_start();
$_SESSION["__auth__"] = "./";
require_once __DIR__ . "/auth/check.php";

require_once "./utils/bdd_connect.php";
/** @var $bdd PDO */

$connected = isset($_SESSION['username'])
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Gestion scientifique</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <header class="bg-color-bu d-flex">
            <div class="d-flex flex-1 flex-right"></div>

            <div class="d-flex flex-1 flex-center">
                <a href="./index.php"><img src="../img/Logo_UPHF.png" alt="Logo UPHF" id="logo"></a>
            </div>

            <div class="d-flex flex-1 flex-right"></div>
        </header>

        <h1 class="txt-center">Gestion scientifique</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>
                <?=
                $connected ? "<a class='link-1 txt-color-bk' href='profile.php'>Profil</a>
                              <a class='link-1 txt-color-bk' href='./auth/logout.php'>Se déconnecter</a>"
                           : "<a class='link-1 txt-color-bk' href='auth/login.php'>Se connecter</a>"
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
                <section class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <?=
                    $connected ? "<p>Connecté en tant que " . htmlspecialchars($_SESSION["username"]) . "</p>" : "<p>Connectez-vous</p>"
                    ?>
                </section>

                <section class="d-flex flex-1 display">
                    <img class="img-display" src="../img/Image_Accueil.png" alt="Logo UPHF">
                </section>

                <div class="horizontal-placeholder"></div>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "./utils/main_footer.html"; ?>
    </body>
</html>
