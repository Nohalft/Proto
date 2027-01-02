<?php
// ==================================================================================
// Home page
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "./";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ==================================================================================

$username = $_SESSION["username"] ?? null;
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Gestion scientifique</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include  $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Gestion scientifique</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>
                <?php if ($username) { ?>
                    <a class="link-1" href="profile.php">Profil</a>
                    <a class="link-1" href="auth/model/logout.php">Se déconnecter</a>
                <?php } else { ?>
                    <a class="link-1" href="auth/login.php">Se connecter</a>
                <?php } ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <section class="bg-color-lg flex-main-column sub-display">
                    <?php if ($username) { ?>
                        <p>Connecté en tant que <?=htmlspecialchars($username)?></p>
                    <?php } else { ?>
                        <p>Connectez-vous</p>
                    <?php } ?>
                </section>

                <section class="d-flex flex-1">
                    <img class="img-display" src="../img/Image_Accueil.png" alt="Logo de l'UPHF">
                </section>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
