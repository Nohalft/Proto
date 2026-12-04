<?php /** @var $bdd PDO */

use JetBrains\PhpStorm\NoReturn;
session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/check.php";

require_once "../utils/bdd_connect.php";
require_once "../utils/user_utils.php";
require_once "../utils/update_utils.php";

#[NoReturn]
function getBack(string $viewing = ""):void
{
    $hash = $_POST["hash"]??"";
    header("Location: ./view.php" . ($viewing ? "?viewing=".$viewing : "") . ($hash ? "#".$hash : ""));
    exit;
}

$section = "";
$viewing = "";
$viewingGet = "";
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

$username = $_SESSION["username"];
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
