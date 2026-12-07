<?php
require_once "general_utils.php";
require_once __DIR__ . "/LogEntry.php";
use sae\php\utils\LogEntry;

/**
 * Give the list of all the Roles' IDs and names of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return array The list of all the Roles of hte User.
 */
function getUserRoles(PDO $bdd, string $userid):array
{
    return prepareAndExecute($bdd,"SELECT idrole AS idattribut, a.nom FROM roleutilisateur
                                         JOIN Attribut a ON idrole = idattribut
                                         WHERE utilisateur = ? AND a.typeattribut = 'role'
                                         ORDER BY idrole",
                                        [$userid])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Give the current Status' ID and name of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return array|null The Status ('idattribut', 'nom'), null if the User has no Status.
 */
function getUserStatus(PDO $bdd, string $userid):?array
{
    $status = prepareAndExecute($bdd,"SELECT s.idattribut, s.nom FROM fichepersonnel fp
                                         JOIN Attribut s ON fp.statut = s.idattribut AND s.typeattribut = fp.statuttype
                                         WHERE utilisateur = ?",
                                        [$userid])->fetch(PDO::FETCH_ASSOC);
    return $status === false ? null : $status;
}

/**
 * Give the list of all the Roles' names of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return array The list of all the Roles of hte User.
 */
function getUserRolesName(PDO $bdd, string $userid):array
{
    $rtn = array();
    foreach (getUserRoles($bdd, $userid) as $role) {
        $rtn[] = $role['nom'];
    }
    return $rtn;
}

/**
 * Give the list of all the Roles' Ids of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return array The list of all the Roles Ids of hte User.
 */
function getUserRolesId(PDO $bdd, string $userid):array
{
    $rtn = array();
    foreach (getUserRoles($bdd, $userid) as $role) {
        $rtn[] = $role['idattribut'];
    }
    return $rtn;
}

/**
 * Give the current Status of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return string The current Status of hte User.
 */
function getUserStatusName(PDO $bdd, string $userid):string
{
    $res = getUserStatus($bdd, $userid);
    return $res ? $res['nom'] : "";
}

/**
 * Give the current Status of a specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return string The current Status id of hte User.
 */
function getUserStatusId(PDO $bdd, string $userid):string
{
    $res = getUserStatus($bdd, $userid);
    return $res ? $res['idattribut'] : "";
}

/**
 * Get the user's affiliations as [[""=>], [""=>]] (for a specific structure if specified as [""=>])
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @param int|null $structure The Structure's ID (leave as is to get all affiliations).
 * @return array The user's affiliations
 */
function getUserAffiliations(PDO $bdd, string $userid, ?int $structure = null, bool $includeName = false): array
{
    $sql = "SELECT utilisateur, structure, estresponsable, date_fin FROM rattachement WHERE utilisateur = :uti";
    if ($includeName) {
        $sql = "SELECT utilisateur, structure, estresponsable, r.date_fin as date_fin, s.nom as nom FROM rattachement r JOIN structure s ON s.idstructure = r.structure WHERE utilisateur = :uti";
    }
    if ($structure !== null) {
        $sql .= " AND structure = :stc";
        return prepareAndExecute($bdd, $sql, ["uti" => $userid, "stc" => $structure])->fetchAll(PDO::FETCH_ASSOC);
    }
    return prepareAndExecute($bdd, $sql, ["uti" => $userid])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get the name's of all the user's affilations.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return array The user's affiliations names.
 */
function getUserAffiliationsName(PDO $bdd, string $userid): array
{
    $rtn = array();
    foreach (getUserAffiliations($bdd, $userid) as $affiliation) {
        $rtn[] = prepareAndExecute($bdd, "SELECT nom FROM structure WHERE idstructure = ?",
                                    [$affiliation['structure']])->fetch()['nom'];
    }
    return $rtn;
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

/**
 * Get the names of the Structures a User was affiliated with during a period (even partially).
 * Uses the history (Historique, type 'rattachement') : a Structure counts if it was added before the end
 * of the period and not removed before its start. The current affiliations which were never logged
 * (initial data) are also taken into account.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @param string $periodStart Start of the period (YYYY-MM-DD).
 * @param string $periodEnd End of the period (YYYY-MM-DD).
 * @return array The Structures' names (list of strings), sorted.
 */
function getUserAffiliationsNameOnPeriod(PDO $bdd, string $userid, string $periodStart, string $periodEnd): array
{
    return prepareAndExecute($bdd,
        "SELECT DISTINCT s.nom FROM structure s
         WHERE s.idstructure::text IN (
             -- Rattachements journalisés : ajoutés avant la fin de la période et pas retirés avant son début
             SELECT h.idelement FROM historique h
             WHERE h.type = 'rattachement' AND h.action = 'ajout' AND h.cible = :u1
               AND h.instant < CAST(:fin1 AS DATE) + 1
               AND NOT EXISTS (SELECT 1 FROM historique h2
                               WHERE h2.type = 'rattachement' AND h2.action = 'retrait' AND h2.cible = h.cible
                                 AND h2.idelement = h.idelement AND h2.instant > h.instant
                                 AND h2.instant < CAST(:debut1 AS DATE))
             UNION
             -- Rattachements actuels jamais journalisés (données initiales)
             SELECT r.structure::text FROM rattachement r
             WHERE r.utilisateur = :u2
               AND (r.date_fin IS NULL OR r.date_fin >= CAST(:debut2 AS DATE))
               AND NOT EXISTS (SELECT 1 FROM historique h3
                               WHERE h3.type = 'rattachement' AND h3.action = 'ajout' AND h3.cible = r.utilisateur
                                 AND h3.idelement = r.structure::text)
         )
         ORDER BY s.nom",
        ["u1" => $userid, "fin1" => $periodEnd, "debut1" => $periodStart, "u2" => $userid, "debut2" => $periodStart]
    )->fetchAll(PDO::FETCH_COLUMN);
}
