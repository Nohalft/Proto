<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$path = isset($_SESSION["__auth__"]) ? $_SESSION["__auth__"]."auth" : ".";
unset($_SESSION["__auth__"]);

if (!isset($_SESSION["username"])) {
    header("Location: ". $path . "/login.php");
    exit;
}
require_once __DIR__ . "/../../utils/bdd_connect.php";
require_once __DIR__ . "/../../utils/user_utils.php";
/**@var $bdd PDO*/

$username = $_SESSION["username"];
if (!userExist($bdd, $_SESSION["username"]) || !userActivated($bdd, $username)) {
    header("Location: ". $path ."/logout.php");
    exit;
}
