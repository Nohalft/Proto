<?php require_once "general_utils.php";

/**
 * Give the id and the name of all the attribut of the pecified type, and of the specified user.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @param string $type The type of attribut ('role' or 'statut').
 * @return array A string when the type is 'statut' with, an array when the type is 'role'
 */
function getUserAttribut(PDO $bdd, string $username, string $type):array
{
    if ($type != "role" && $type != "statut") {
        return [];
    }
    return prepareAndExecute($bdd,
                       "SELECT idattribut, nom FROM historique JOIN attribut USING (idattribut,typeattribut)
                              WHERE utilisateur = ? AND typeattribut = ? AND date_fin IS NULL",
                             [$username, $type])->fetchAll();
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
    foreach (getUserAttribut($bdd, $username, "role") as $role) {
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
    foreach (getUserAttribut($bdd, $username, "role") as $role) {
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
    $res = getUserAttribut($bdd, $username, "statut");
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
    $res = getUserAttribut($bdd, $username, "statut");
    return $res ? $res[0]['idattribut'] : "";
}

/**
 * Give the list of all the Rattachements of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @return array The list of all the Rattachements of hte User.
 */
function getUserRattachements(PDO $bdd, string $username):array
{
    return prepareAndExecute($bdd,"SELECT * FROM  rattachement WHERE utilisateur = ? AND date_fin IS NULL",
                             [$username])->fetchAll();
}

/**
 * Check if a User has the specified role.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @param string $role The role's ID.
 * @return bool
 */
function isRoleId(PDO $bdd, string $username, string $role):bool
{
    return in_array($role, getUserRolesId($bdd, $username));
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
function getUserQuotite(PDO $bdd, string $username):int
{
    return (int) prepareAndExecute($bdd,"SELECT quotite FROM historiquequotite WHERE utilisateur = ? AND date_fin IS NULL",
                             [$username])->fetchColumn();
}

/**
 * Change the Quotité of the specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @param int $quotite The new Quotité.
 * @return bool if the Quotité was a percentage
 */
function updateUserQuotite(PDO $bdd, string $username, int $quotite): bool
{
    if (0 <= $quotite && $quotite <= 100) {
        prepareAndExecute($bdd,"UPDATE historiquequotite SET date_fin = NOW()
                                      WHERE utilisateur = ? AND date_fin IS NULL",
                          [$username]);
        prepareAndExecute($bdd,"INSERT INTO historiquequotite (utilisateur, quotite) VALUES (?, ?)",
                          [$username, $quotite]);
        return true;
    }
    return false;
}