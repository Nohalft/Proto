<?php
/**
 * Méthodes utilisées pour les invitations : participations à une activité ou à une publication
 * ajoutées par quelqu'un d'autre et en attente d'une réponse.
 * (activity/invitations, index)
 */
require_once __DIR__ . "/bdd_connect.php";

// =====================================================================
// ACTIVITÉS
// =====================================================================

/**
 * Get the activities waiting for an answer from a User.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return array The invitations ('id', 'nom', 'role', 'auteur' : full name of the User who sent it).
 */
function getActivityInvitations(PDO $bdd, string $user):array
{
    return prepareAndExecute($bdd,
        "SELECT a.idactivite AS id, a.nomactivite AS nom, att.nom AS role, fp.prenom || ' ' || fp.nom AS auteur
         FROM activiteutilisateur au
         JOIN activite a ON a.idactivite = au.idactivite
         JOIN fichepersonnel fp ON fp.utilisateur = au.invitepar
         LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = au.typeattribut
         WHERE au.utilisateur = ? AND NOT au.confirme
         ORDER BY a.nomactivite",
        [$user])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Accept the invitation to an activity.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param int $idActivite The activity's ID.
 * @return bool False if there was no invitation waiting.
 */
function acceptActivityInvitation(PDO $bdd, string $user, int $idActivite):bool
{
    return prepareAndExecute($bdd,
        "UPDATE activiteutilisateur SET confirme = TRUE WHERE idactivite = ? AND utilisateur = ? AND NOT confirme",
        [$idActivite, $user])->rowCount() > 0;
}

/**
 * Refuse the invitation to an activity : the User is no longer associated with it.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param int $idActivite The activity's ID.
 * @return array The Users who sent the invitation ('auteur' : User's ID, 'nom' : name of the activity), empty if there was none.
 */
function refuseActivityInvitation(PDO $bdd, string $user, int $idActivite):array
{
    return prepareAndExecute($bdd,
        "DELETE FROM activiteutilisateur au USING activite a
         WHERE a.idactivite = au.idactivite AND au.idactivite = ? AND au.utilisateur = ? AND NOT au.confirme
         RETURNING au.invitepar AS auteur, a.nomactivite AS nom",
        [$idActivite, $user])->fetchAll(PDO::FETCH_ASSOC);
}

// =====================================================================
// PUBLICATIONS
// =====================================================================

/**
 * Get the publications waiting for an answer from a User.
 * A publication that the User has already confirmed or imported themselves isn't waiting anymore.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return array The invitations ('id', 'nom', 'auteur' : full names of the Users who sent it).
 */
function getPublicationInvitations(PDO $bdd, string $user):array
{
    return prepareAndExecute($bdd,
        "SELECT p.idimport AS id, p.title AS nom, string_agg(DISTINCT fp.prenom || ' ' || fp.nom, ', ') AS auteur
         FROM publicationutilisateur pu
         JOIN importpublication p ON p.idimport = pu.idimport
         JOIN lotimport l ON l.idlot = pu.idlot
         JOIN fichepersonnel fp ON fp.utilisateur = l.utilisateur
         WHERE pu.utilisateur = ?
         GROUP BY p.idimport
         HAVING NOT bool_or(pu.confirme)
         ORDER BY p.title",
        [$user])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Accept the invitation to a publication.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param int $idPublication The publication's ID.
 * @return bool False if there was no invitation waiting.
 */
function acceptPublicationInvitation(PDO $bdd, string $user, int $idPublication):bool
{
    return prepareAndExecute($bdd,
        "UPDATE publicationutilisateur SET confirme = TRUE WHERE idimport = ? AND utilisateur = ? AND NOT confirme",
        [$idPublication, $user])->rowCount() > 0;
}

/**
 * Refuse the invitation to a publication : the User is no longer associated with it.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param int $idPublication The publication's ID.
 * @return array The Users who sent the invitation ('auteur' : User's ID, 'nom' : title of the publication), empty if there was none.
 */
function refusePublicationInvitation(PDO $bdd, string $user, int $idPublication):array
{
    return prepareAndExecute($bdd,
        "DELETE FROM publicationutilisateur pu USING importpublication p, lotimport l
         WHERE p.idimport = pu.idimport AND l.idlot = pu.idlot
           AND pu.idimport = ? AND pu.utilisateur = ? AND NOT pu.confirme
         RETURNING l.utilisateur AS auteur, p.title AS nom",
        [$idPublication, $user])->fetchAll(PDO::FETCH_ASSOC);
}
