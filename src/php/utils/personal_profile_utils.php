<?php
/**
 * Méthodes utilisées par les pages du dossier "personal_profile".
 * (view ; header, side_menu et update_section sont des fichiers techniques)
 */
require_once __DIR__ . "/bdd_connect.php";

/**
 * Get the personal information of a User (identity and professional contact).
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return array|null 'nom', 'prenom', 'date_naissance', 'telephone', 'email_pro', null if the User doesn't exist.
 */
function getUserProfile(PDO $bdd, string $userid): ?array
{
    $profile = prepareAndExecute($bdd,
        "SELECT nom, prenom, date_naissance, telephone, email_pro FROM fichepersonnel WHERE utilisateur = ?",
        [$userid])->fetch(PDO::FETCH_ASSOC);
    return $profile === false ? null : $profile;
}
