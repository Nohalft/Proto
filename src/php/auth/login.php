<?php
// ==================================================================================
// This is a template for regular a page file.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If connected redirect to the main page
if (isset($_SESSION["username"])) {
    header("Location: " . $_PHP . "index.php");
    exit;
}

require_once $_PHP . "utils/bdd_connect.php";
require_once $_PHP . "utils/update_utils.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/auth_utils.php";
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
$username = $_COOKIE['username'] ?? "";

// Placeholders
$incorrect= false;
$isLogIn  = true;
// ==================================================================================

//Page preload logic
if (($_SERVER["REQUEST_METHOD"]??"") == "POST") {
    //Authentification logic (if user and password exist and not empty)
    $username = trim($_POST["username"]??"");
    $password = trim($_POST["password"]??"");

    // Le mdp hasher de l’utilisateur.
    $hashedPassword = getUserHashedPassword($bdd, $username);

    if ($username && $password && $hashedPassword) {
        //Existing account
        if (userActivated($bdd, $username) && password_verify($password, $hashedPassword)) {
            session_regenerate_id(true);
            $_SESSION["username"] = $username;
            setCookie("username", $username, time() + (86400 * 30), "./");

            header("Location: ../index.php");
            exit;
        } else $incorrect = true;
    } else $incorrect = true;
}
// ==================================================================================
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Connection</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
        <link rel="stylesheet" type="text/css" href="../../css/special_style/auth.css">
    </head>

    <body class="flex-main-column">
        <?php include  $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Se connecter</h1>

        <section id="main" class="flex-main-row">
            <div id="left-section" class="flex-main-row">
                <form class="width-full padding-25" action="login.php" method="post">
                    <div class="flex-main-column form-fields">
                        <h3 class>
                            <span>Entrez votre identifiant et votre mot de passe.</span>
                        </h3>

                        <div>
                            <label class="login-form">
                                Identifiant :
                                <input id="username" type="text" name="username" required value="<?=$username?>">
                            </label>

                            <label class="login-form">
                                Mot de passe :
                                <input id="password" type="password" name="password" required>
                            </label>
                        </div>
                    </div>

                    <div class="horizontal-placeholder"></div>

                    <div class="d-flex">
                        <div class="vertical-placeholder"></div>

                        <button class="link-2" type="submit">Se connecter</button>

                        <div class="vertical-placeholder"></div>
                    </div><br>

                    <div class="horizontal-placeholder"></div>

                    <?php
                        if ($incorrect) echo "Identifiant ou mot de passe incorrect";
                    ?>
                </form>
            </div>

            <div id="right-section" class="d-flex flex-row flex-right"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>