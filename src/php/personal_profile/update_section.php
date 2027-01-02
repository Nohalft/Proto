<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
//
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";


session_start();
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";

// If not connected redirect to the login page
if (!isset($_SESSION["username"])) {
    header("Location: " . $_PHP . "auth/login.php");
    exit;
}

require_once $_PHP . "utils/bdd_connect.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/update_utils.php";
use JetBrains\PhpStorm\NoReturn;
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
$section = "";
$viewing = "";
$viewingGet = "";
// ==================================================================================

#[NoReturn]
function getBack(string $viewing = ""):void
{
    $hash = $_POST["hash"]??"";
    header("Location: ./view.php" . ($viewing ? "?viewing=".$viewing : "") . ($hash ? "#".$hash : ""));
    exit;
}
// ==================================================================================

if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["section"])) {
        $section = $_POST["section"];
    }
    if (isset($_POST["viewing"])) {
        $viewing = $_POST["viewing"];
        $viewingGet = "?viewing=" . $viewing;
    }

    if (isset($_POST["cancel"])) {
        getBack($viewing);
    }
}else getBack();

//If a crucial data is not present, get out
if (!$section || !$viewing) {
    getBack($viewing);
}

$notSelfProfile = $username != $viewing;

//Handle Address Update
if ($section === "identity") {
    if (hasPermission($bdd, $username, 201)) {
        $name = $_POST["first_name"]??"";
        $lastname = $_POST["last_name"]??"";
        $birthDate = $_POST["birth_date"]??"";

        prepareAndExecute($bdd, "UPDATE fichepersonnel SET nom = :lastname, prenom = :name, date_naissance = :birth WHERE utilisateur = :user", ["lastname"=>$lastname, "name"=>$name, "birth"=>$birthDate, "user"=>$viewing]);
    }
}
else if ($section === "contacts") {
    if (hasPermission($bdd, $username, 201)) {
        $tel = $_POST["tel"]??"";

        prepareAndExecute($bdd, "UPDATE fichepersonnel SET telephone = :tel WHERE utilisateur = :user", ["tel"=>$tel, "user"=>$viewing]);
    }
}
else if ($section === "access") {
    //Update statut
    if (hasPermission($bdd, $username, 201)) {
        $status = $_POST["statut"]??"";
        if ($status && $status != getUserStatusId($bdd, $viewing)) {
            updateUserStatus($bdd, $username, $viewing, $status);
        }
        $oldQuota = getUserQuota($bdd, $viewing);
        $quota = (int) $_POST["quota"]??$oldQuota;
        if ($quota != $oldQuota) {
            updateUserQuota($bdd, $username, $viewing, $quota);
        }
    }

    //Can he modify roles ? no ? then GET OUT !
    if (!hasPermission($bdd, $username, 202)) getBack($viewing);

    //Get wanted roles and current roles
    $roles = $_POST["role"]??[];
    if (!$roles) {
        getBack($viewing);
    }
    $oldRoles = getUserRolesId($bdd, $viewing);

    //Separating roles to add and remove
    $newRoles = [];
    foreach ($roles as $r) {
        $res = array_search($r, $oldRoles, true);
        if ($res !== false) {
            unset($oldRoles[$res]);
        }else $newRoles[] = $r;
    }

    //Updating roles
    foreach ($oldRoles as $r) {
        removeUserRole($bdd, $username, $viewing, $r);
        //Keeping old for safety
        //prepareAndExecute($bdd, "DELETE FROM historique WHERE utilisateur = :user AND typeattribut = 'role' AND idattribut = :role AND date_fin IS NULL;", ["role"=>(int)$r, "user"=>$viewing]);
    }
    foreach ($newRoles as $r) {
        addUserRole($bdd, $username, $viewing, $r);
        //Keeping old for safety
        //prepareAndExecute($bdd, "INSERT INTO historique (idattribut, typeattribut, utilisateur, date_debut, date_fin) VALUES (:role, 'role', :user, current_date, NULL);", ["role"=>(int)$r, "user"=>$viewing]);
    }
}
else if ($section === "state") {
    if (hasPermission($bdd, $username, 201)) {
        $state = isset($_POST["active"]) ? "true" : "false";
        prepareAndExecute($bdd, "UPDATE fichepersonnel SET actif = :active WHERE utilisateur = :user", ["active"=>$state, "user"=>$viewing]);
    }
}

getBack($viewing);
// ==================================================================================