<?php

/**
 * @deprecated will be removed soon.<br>
 * Add a new Status to the User.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $status The name of the Status.
 * @return void
 */
function addUserStatus(PDO $bdd, string $user, string $status): void
{
    prepareAndExecute($bdd,
        "INSERT INTO rattachement (utilisateur, structure) VALUES (:uti, :stc);",
        ["uti" => $user, "stc" => getAttributID($bdd, $status, 'statut')]);
}

/**
 * Update the current Status of a User and replace it by a new one.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $status The id of the new Status.
 * @return void
 */
function updateUserStatus(PDO $bdd, string $user, string $status): void
{
    prepareAndExecute($bdd,
        "UPDATE historique SET date_fin = now()
                WHERE utilisateur = :uti AND date_fin IS NULL AND typeattribut = 'statut';",
        ["uti" => $user]);

    prepareAndExecute($bdd,
        "INSERT INTO historique (idattribut, typeattribut, utilisateur) VALUES (:id, 'statut', :uti);",
        ["uti" => $user, "id" => $status]);
}

/**
 * End the specified Role of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $role The name of the Role.
 * @return void
 */
function stopUserRole(PDO $bdd, string $user, string $role): void
{
    prepareAndExecute($bdd,
                "UPDATE historique SET date_fin = now()
                       WHERE utilisateur = :uti AND date_fin IS NULL AND idattribut = :id AND typeattribut = 'role';",
        ["uti" => $user, "id" => $role]);
}

/**
 * Add a new Role to the User.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $role The name of the Role.
 * @return void
 */
function addUserRole(PDO $bdd, string $user, string $role): void
{
    prepareAndExecute($bdd,
        "INSERT INTO historique (idattribut, typeattribut, utilisateur) VALUES (:id, 'role', :uti);",
        ["uti" => $user, "id" => $role]);
}

/**
 * Stop the Rattachement to the specified Structure of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $utilisateur The User's ID.
 * @param string $structure The name of the Structure.
 * @return void
 */
function stopUserRattachement(PDO $bdd, string $utilisateur, string $structure): void
{
    prepareAndExecute($bdd,
        "UPDATE rattachement SET date_fin = now() WHERE utilisateur = :uti AND structure = :stc AND date_fin IS NULL;",
        ["uti" => $utilisateur, "stc" => getStructuresID($bdd, $structure)]);
}

/**
 * Stop the Rattachement to the specified Structure of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $utilisateur The User's ID.
 * @param string $structure The name of the Structure.
 * @return void
 */
function addUserRattachement(PDO $bdd, string $utilisateur, string $structure): void
{
    prepareAndExecute($bdd,
        "INSERT INTO rattachement (utilisateur, structure) VALUES (:uti, :stc);",
        ["uti" => $utilisateur, "stc" => getStructuresID($bdd, $structure)]);
}

/**
 * Crea a user with basic information
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @param string $password The User's hashed password.
 * @param string $firstName The first name of the User.
 * @param string $sirName The last name of the User.
 * @return void
 */
function createUser(PDO $bdd, string $username, string $password, string $firstName, string $sirName):void
{
    prepareAndExecute($bdd,
        "INSERT INTO fichepersonnel (utilisateur, mdp, nom, prenom, actif)
               VALUES (:uti, :mdp, :nom, :prenom, true)",
              ["uti"=> $username, "mdp" => $password, "nom"=>$sirName, "prenom"=>$firstName]);
}