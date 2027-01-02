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
//require_once $_PHP . "utils/auth_utils.php";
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
// Load the file in charge of the logic of this page
include "model/tech_login.php"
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
                <?php include "./view/login_form.php" ?>
            </div>

            <div id="right-section" class="d-flex flex-row flex-right"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>