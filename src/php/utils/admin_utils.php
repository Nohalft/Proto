<?php
/**
 * Méthodes utilisées par les pages du dossier "admin".
 * (create_user, edit_affiliation, panel, user_select)
 * Remarque : user_select.php utilise getUser() de general_utils.php.
 */
require_once __DIR__ . "/bdd_connect.php";
require_once __DIR__ . "/general_utils.php";

/**
 * Create a new User (inactive by default).
 * @param PDO $bdd The connection to the database.
 * @param string $userid The new User's ID (firstname.lastname).
 * @param string $hashedPassword The hashed password (password_hash()).
 * @param string $lastname The User's last name.
 * @param string $firstname The User's first name.
 * @return void
 * @throws PDOException If the insertion fails (ex : the ID is already used, SQLSTATE 23505).
 */
function createUser(PDO $bdd, string $userid, string $hashedPassword, string $lastname, string $firstname): void
{
    prepareAndExecute($bdd,
        "INSERT INTO fichepersonnel (utilisateur, mdp, nom, prenom, actif) VALUES (:id, :mdp, :ln, :fn, FALSE)",
        ["id" => $userid, "mdp" => $hashedPassword, "ln" => $lastname, "fn" => $firstname]);
}

/**
 * Give the list of the Structures which still exist (no end date).
 * @param PDO $bdd The connection to the database.
 * @return array The Structures ('idstructure', 'nom'), sorted by name.
 */
function getActiveStructures(PDO $bdd): array
{
    return $bdd->query("SELECT idstructure, nom FROM structure WHERE date_fin IS NULL ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
}
