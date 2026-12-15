<?php

use Random\RandomException;

/**
 * Give the list of all the Users' ID, name and firstname contained in the table 'fichepersonnel'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of all the users' ID.
 */
function getUser(PDO $bdd): array {
    return $bdd -> query("SELECT utilisateur, nom, prenom FROM fichepersonnel ORDER BY nom, prenom")->fetchAll();
}


/**
 * Give the list of name and id of all the Status contained in the table 'attribut'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Status.
 */
function getStatus(PDO $bdd):array {
    return $bdd -> query("SELECT idattribut, nom FROM attribut WHERE typeattribut = 'statut'")->fetchAll();
}

/**
 * Give the list of name and id of all the Roles contained in the table 'attribut'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Roles.
 */
function getRoles(PDO $bdd):array {
    return $bdd -> query("SELECT idattribut, nom FROM attribut WHERE typeattribut = 'role'")->fetchAll();
}

/**
 * Give the list of name and id of all the Participation contained in the table 'attribut'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Participation.
 */
function getParticipations(PDO $bdd):array {
    return $bdd -> query("SELECT idattribut, nom FROM attribut WHERE typeattribut = 'participation' ORDER BY nom")->fetchAll();
}

/**
 * Get the list of IDs and names of activity's type.
 * @param PDO $bdd The connection to the database.
 * @return array The list of IDs and names.
 */
function getActivityType(PDO $bdd):array {
    return $bdd -> query("SELECT idtype, nom FROM type")->fetchAll();
}

/**
 * Get the list of IDs and names of activity's category.
 * @param PDO $bdd The connection to the database.
 * @return array The list of IDs and names.
 */
function getActivityCategory(PDO $bdd):array {
    return $bdd -> query("SELECT idcategorie, nom FROM categorie")->fetchAll();
}

/**
 * Give the list of name and id of all the Structure contained in the table 'structure'.
 * @param PDO $bdd The connection to the database.
 * @return array The list of name of all the Structure.
 */
function getStructures(PDO $bdd):array {
    return $bdd -> query("SELECT idstructure, nom FROM structure ")->fetchAll();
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
 * @deprecated Use version in admin_utils.php.
 * Generate a new random password.
 * @param int $length The length of the new password.
 * @return string The new password.
 * @throws RandomException
 */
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

/**
 * Shortcut to the htmlspecialchars function (used by personal_profile/header.php and admin/user_select.php).
 * @param string|null $s the string to secure
 * @return string the secured string
 */
function hsc(?string $s):string
{
    return htmlspecialchars($s ?? "");
}
