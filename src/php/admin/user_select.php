<?php
// ==================================================================================
// This is a pages that is used to navigate to the different admin pages.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/search.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

if (!hasPermission($bdd, $_SESSION["username"], 301)) {
    header("Location: ../index.php");
    exit;
}

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
$page_state    = $state_default;

// Rough data used to define information used in the file.
$users = getUser($bdd);
$selected = $_COOKIE["user_select"]??"";
// ==================================================================================

if (($_SERVER["REQUEST_METHOD"]??"") == "GET") {
    if (isset($_GET["void"])) {
        $selected = "";
        //setcookie("user_select", "", time() - 3600, "/");
        setcookie("user_select", "", ["expires" => time() - 3600, "path" => "/", "httponly" => true]);
    }
    else if (isset($_GET["search"])) {
        $selected = $_GET["search"];
        //setcookie("user_select", $selected, time() + (86400 * 30), "/");
        setcookie("user_select", $selected, ["expires" => time() + (86400 * 30), "path" => "/", "httponly" => true]);
    }
}

if ($selected) {
    $users = search($users, $selected, fn($v)=>$v["nom"].$v["prenom"]);
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Selection d'utilisateur</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Chercher un utilisateur</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class='link-1 txt-color-bk' href='./panel.php'>Retour au panneau</a>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <div class="horizontal-placeholder"></div>

                    <form class="width-full bottom-splitter" action="./user_select.php" method="get">
                        <div class="flex-main-column form-fields">
                            <label>
                                <input type="text" name="search" value="<?=$selected?>" placeholder="ex: Le...">
                            </label>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit">Rechercher</button>

                            <?php if ($selected) { ?>
                                <div class="vertical-placeholder"></div>

                                <button  class="link-2" type='submit' name='void' value='1'>Réinitialiser</button>
                            <?php } ?>

                            <div class="vertical-placeholder"></div>
                        </div>

                        <div class="horizontal-placeholder"></div>
                    </form>

                    <div class="d-flex flex-left">
                        <?php
                            echo "<ul>";
                            foreach ($users as $u) {
                                echo "<li><a href=../personal_profile/view.php?viewing=" . $u["utilisateur"] . ">" . hsc($u["nom"]) . " " . hsc($u["prenom"]) . "</a></li>";
                            }
                            echo "</ul>"
                        ?>
                    </div>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>

