<?php
/**
 * Méthodes utilisées par les pages du dossier "auth".
 * (login ; check et logout sont des fichiers techniques)
 */
require_once __DIR__ . "/bdd_connect.php";

/**@deprecated since it's only used in login.php it was moved in {@see auth/model/tech_login.php}<br>
 *
 * Get the hashed password of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return string|null The hashed password, null if the User doesn't exist.
 */
function getUserHashedPassword(PDO $bdd, string $userid): ?string
{
    $hash = prepareAndExecute($bdd, "SELECT mdp FROM fichepersonnel WHERE utilisateur = ?", [$userid])->fetchColumn();
    return $hash === false ? null : $hash;
}
