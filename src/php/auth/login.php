<?php
session_start();

if (isset($_SESSION['username'])) {
    header('Location: ../index.php');
    exit;
}

require_once "../utils/bdd_connect.php"; require_once "../utils/update_utils.php"; require_once "../utils/user_utils.php";
/** @var $bdd PDO */

//Page variables
$incorrect = false;
$username = $_COOKIE['username'] ?? "";
$isLogIn = true;

//Page preload logic
if (($_SERVER["REQUEST_METHOD"]??"") == "POST") {
    //Authentification logic (if user and password exist and not empty)
    $username = trim($_POST["username"]??"");
    $password = trim($_POST["password"]??"");

    // Le mdp hasher de l’utilisateur.
    $hashedPassword = prepareAndExecute($bdd, "SELECT mdp FROM fichepersonnel WHERE utilisateur = ?", [$username])->fetchColumn();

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
} ?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Authentification</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
        <link rel="stylesheet" type="text/css" href="../../css/special_style/auth.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Se connecter</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex">
                <div id="left-section" class="d-flex flex-center flex-row">
                    <form action="login.php" method="post">
                        <div>
                            <h3 class>
                                <span>Entrez votre identifiant et votre mot de passe.</span>
                            </h3>

                            <div>
                                <label class="login-form">Identifiant :
                                    <input id="username" type="text" name="username" required value="<?=$username?>">
                                </label>

                                <label class="login-form">Mot de passe :
                                    <input id="password" type="password" name="password" required>
                                </label>
                            </div>

                            <button id="submit" type="submit">Se connecter</button>
                            <?php
                            if ($incorrect) echo "<p>Identifiant ou mot de passe incorrect</p>";
                            ?>
                        </div>
                    </form>
                </div>

                <span></span>

                <div id="right-section" class="d-flex flex-row flex-right">
                </div>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>