<?php
require_once "general_utils.php";
require_once __DIR__ . "/LogEntry.php";
use sae\php\utils\LogEntry;

/**
 * Give the list of all the Roles' IDs and names of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return array The list of all the Roles of hte User.
 */
function getUserRoles(PDO $bdd, string $username):array
{
    return prepareAndExecute($bdd,"SELECT idrole, a.nom FROM roleutilisateur
                                         JOIN Attribut a ON idrole = idattribut
                                         WHERE utilisateur = ? AND a.typeattribut = 'role'",
                                        [$username])->fetchAll();
}

/**
 * Give the list of all the Status' IDs and names of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return array The list of all the Roles of hte User.
 */
function getUserStatus(PDO $bdd, string $username):array
{
    return prepareAndExecute($bdd,"SELECT statut, s.nom FROM fichepersonnel fp
                                         JOIN Attribut s ON fp.statut = s.idattribut
                                         WHERE utilisateur = ? AND s.typeattribut = 'statut'",
                                        [$username])->fetch();
}

/**
 * Give the list of all the Roles' names of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return array The list of all the Roles of hte User.
 */
function getUserRolesName(PDO $bdd, string $username):array
{
    $rtn = array();
    foreach (getUserRoles($bdd, $username) as $role) {
        $rtn[] = $role['nom'];
    }
    return $rtn;
}

/**
 * Give the list of all the Roles' Ids of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return array The list of all the Roles Ids of hte User.
 */
function getUserRolesId(PDO $bdd, string $username):array
{
    $rtn = array();
    foreach (getUserRoles($bdd, $username) as $role) {
        $rtn[] = $role['idattribut'];
    }
    return $rtn;
}

/**
 * Give the current Status of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return string The current Status of hte User.
 */
function getUserStatusName(PDO $bdd, string $username):string
{
    $res = getUserStatus($bdd, $username);
    return $res ? $res[0]['nom'] : "";
}

/**
 * Give the current Status of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return string The current Status id of hte User.
 */
function getUserStatusId(PDO $bdd, string $username):string
{
    $res = getUserStatus($bdd, $username);
    return $res ? $res[0]['idattribut'] : "";
}

/**
 * Get the user affiliations as [[""=>], [""=>]] (for a specific structure if specified as [""=>])
 * @param PDO $bdd The connection to the database.
 * @param string $utilisateur The User's ID.
 * @param int|null $structure The Structure's ID (leave as is to get all affiliations).
 * @return array The user affiliations
 */
function getUserAffiliations(PDO $bdd, string $utilisateur, ?int $structure = null): array
{
    $sql = "SELECT * FROM rattachement WHERE utilisateur = :uti";
    if ($structure !== null) {
        $sql .= " AND structure = :stc";
        return prepareAndExecute($bdd, $sql, ["uti" => $utilisateur, "stc" => $structure])->fetchAll(PDO::FETCH_ASSOC);
    }
    return prepareAndExecute($bdd, $sql, ["uti" => $utilisateur])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Check if the User already exist.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return bool
 */
function userExist(PDO $bdd, string $username):bool
{
    return prepareAndExecute($bdd, "SELECT utilisateur FROM fichepersonnel WHERE utilisateur = ?",
            [$username])->fetchColumn() !== false;
}

/**
 * Check if the User is activated.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return bool
 */
function userActivated(PDO $bdd, string $username):bool
{
    return prepareAndExecute($bdd, "SELECT actif FROM fichepersonnel WHERE utilisateur = ?", [$username])->fetchColumn() == true;
}

/**
 * Check if a User has the specified Permission.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @param int $permission The permission's name.
 * @return bool
 */
function hasPermission(PDO $bdd, string $username, int $permission):bool
{
    $roles = getUserRolesId($bdd, $username);
    foreach ($roles as $role) {
        if (in_array($permission, getRolePermissionsId($bdd, $role)))
            return true;
    }
    return false;
}

/**
 * Get the specified User's Quotité.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return int The current Quotité of the specified User.
 */
function getUserQuota(PDO $bdd, string $username):int
{
    return (int) prepareAndExecute($bdd,"SELECT quotite FROM fichepersonnel WHERE utilisateur = :user",
        ["user"=>$username])->fetchColumn();
}