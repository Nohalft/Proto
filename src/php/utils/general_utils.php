<?php
/**
 * Give the list of all the Users' ID contained in the table 'fichepersonnel'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of all the users' ID.
 */
function getUsersIDs(PDO $bdd):array
{
    return $bdd -> query("SELECT utilisateur FROM fichepersonnel")->fetchAll();
}

/**
 * Give the ids and the names of all the attribut of the pecified type.
 * @param PDO $bdd The connection to the database.
 * @param string $type The type of attribut ('role' or 'statut').
 * @return array an array whith the id and the name of an attribut.
 */
function getAttributs(PDO $bdd, string $type):array
{
    return prepareAndExecute($bdd, "SELECT idattribut, nom FROM attribut WHERE typeattribut = ?", [$type])->fetchAll();
}

/**
 * Give the list of name of all the Status contained in the table 'attribut'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Status.
 */
function getStatusNames(PDO $bdd):array
{
    return $bdd -> query("SELECT nom FROM attribut WHERE typeattribut = 'statut'")->fetchAll();
}

/**
 * Give the list of name of all the Roles contained in the table 'attribut'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Roles.
 */
function getRolesNames(PDO $bdd):array
{   //Not currently used
    return $bdd -> query("SELECT nom FROM attribut WHERE typeattribut = 'role'")->fetchAll();
}

/**
 * Give the list of name of all the Participation contained in the table 'attribut'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Participation.
 */
function getParticipationsNames(PDO $bdd):array
{   //Not currently used
    return $bdd -> query("SELECT nom FROM attribut WHERE typeattribut = 'participation'")->fetchAll();
}

/**
 * Give the list of name of all the Structure contained in the table 'structure'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Structure.
 */
function getStructuresNames(PDO $bdd):array
{
    return $bdd -> query("SELECT nom FROM structure")->fetchAll();
}

/**
 * Get the ID of an Attribut with it's name and type.
 * @param PDO $bdd The connection to the database.
 * @param string $name The name of the Attribut.
 * @param string $type The type of the Attribut.
 * @return int The ID of the Attribut.
 */
function getAttributID(PDO $bdd, string $name, string $type):int
{
    return prepareAndExecute($bdd, "SELECT idattribut FROM attribut WHERE typeattribut = :type AND nom = :name",
        ["name" => $name, "type" => $type])->fetchColumn();
}

/**
 * Get the ID of a Structure with it's name.
 * @param PDO $bdd The connection to the database.
 * @return int The ID of the Structure.
 */
function getStructuresID(PDO $bdd, string $name):int
{
    return prepareAndExecute($bdd, "SELECT idstructure FROM structure WHERE nom = :name",
        ["name" => $name])->fetchColumn();
}

/**
 * Get the list of Permissions associated to a role.
 * @param PDO $bdd The connection to the database.
 * @param string $role The name of the role.
 * @return array The list of Role and the associated Permissions
 */
function getRolePermissions(PDO $bdd, string $role):array
{
    return prepareAndExecute($bdd,"SELECT p.libelle FROM matricedroit mt
                                         JOIN permission p USING (idperm)
                                         WHERE mt.idattribut = ?", [getAttributID($bdd, $role, 'role')])->fetchAll();
}

/**
 * Get the list of Permissions associated to a role.
 * @param PDO $bdd The connection to the database.
 * @param string $idRole The name of the role.
 * @return array The list of Role and the associated Permissions
 */
function getRolePermissionsId(PDO $bdd, string $idRole):array
{
    return prepareAndExecute($bdd,"SELECT p.idperm FROM matricedroit mt
                                         JOIN permission p USING (idperm)
                                         WHERE mt.idattribut = ?", [$idRole])->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * @deprecated Marked for removal<br>
 * Shortcut to the htmlspecialchars function.
 * @param string $s the string to secure
 * @return string the secured string
 */
function hsc(string $s):string
{
    return htmlspecialchars($s);
}


function generatePassword(int $length = 12):string
{
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($chars)-1;

    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    return $password;
}