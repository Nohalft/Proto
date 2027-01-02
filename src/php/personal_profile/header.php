<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}

session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/model/check.php";

require_once "../utils/bdd_connect.php";
require_once "../utils/user_utils.php";
/** @var $bdd PDO */

if (!isset($_SESSION["username"])) {
    header("Location: ../index.php");
    exit;
}
$username = $_SESSION["username"];
$viewing = $username;
$viewingGet = "";
$section = "";

if (isset($_SERVER["REQUEST_METHOD"])) {
    if ($_SERVER["REQUEST_METHOD"] == "GET") {
        if (isset($_GET["viewing"])) {
            $viewing = $_GET["viewing"];
        }
    }else if ($_SERVER["REQUEST_METHOD"] == "POST"){
        if (isset($_POST["viewing"])) {
            $viewing = $_POST["viewing"];
        }
        if (isset($_POST["editing"]) && isset($_POST["section"])) {
            $section = $_POST["section"];
        }
    }
    if (!userExist($bdd, $viewing) || !hasPermission($bdd, $username, 301)) {
        $viewing = $username;
    }

    if ($viewing != $username) {
        $viewingGet = "?viewing=" . hsc($viewing);
    }
}