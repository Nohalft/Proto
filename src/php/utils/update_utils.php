<?php
require_once __DIR__ . "/LogEntry.php";
use sae\php\utils\LogEntry;

/**
 * Update the current Status of a User and replace it by a new one.
 * @param PDO $bdd The connection to the database.
 * @param string $author the user doing the change
 * @param string $user The User's ID.
 * @param string $status The id of the new Status.
 * @return void
 */
function updateUserStatus(PDO $bdd, string $author, string $user, string $status): void
{
    $log = LogEntry::update($bdd, $status, LogEntry::TYPE_STATUS, $author)->targetAndPrepare($user);

    prepareAndExecute($bdd, "UPDATE fichepersonnel SET statut = :status WHERE utilisateur = :user",
        ["status"=>$status, "user"=>$user]);

    $log->push();
}

/**
 * End the specified Role of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $author the user doing the change
 * @param string $user The User's ID.
 * @param string $role The name of the Role.
 * @return void
 */
function removeUserRole(PDO $bdd, string $author, string $user, string $role): void
{
    $log = LogEntry::remove($bdd, $role, LogEntry::TYPE_ROLE, $author)->targetAndPrepare($user);

    prepareAndExecute($bdd, "DELETE FROM roleutilisateur WHERE utilisateur = :user AND idrole = :role",
        ["user"=>$user, "role"=>$role]);

    $log->push();
}

/**
 * Add a new Role to the User.
 * @param PDO $bdd The connection to the database.
 * @param string $author the user doing the change
 * @param string $user The User's ID.
 * @param string $role The name of the Role.
 * @return void
 */
function addUserRole(PDO $bdd, string $author, string $user, string $role): void
{
    $log = LogEntry::add($bdd, $role, LogEntry::TYPE_ROLE, $author)->targetAndPrepare($user);

    prepareAndExecute($bdd, "INSERT INTO roleutilisateur (idrole, utilisateur) VALUES (:role, :user);",
        ["role"=>$role, "user"=>$user]);

    $log->push();
}

/**
 * Stop the Rattachement to the specified Structure of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $author the user doing the change
 * @param string $user The User's ID.
 * @param int $structure The id of the Structure.
 * @return void
 */
function removeUserAffiliation(PDO $bdd, string $author, string $user, int $structure): void
{
    $log = LogEntry::remove($bdd, $structure, LogEntry::TYPE_AFFILIATION, $author)->targetAndPrepare($user);

    prepareAndExecute($bdd, "DELETE FROM rattachement WHERE utilisateur = :uit AND structure = :structure",
        ["uti" => $user, "stc" => $structure]);

    $log->push();
}

/**
 * @deprecated Moved to user_utils.php.<br>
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
 * Stop the Rattachement to the specified Structure of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $author the user doing the change
 * @param string $user The User's id.
 * @param int $structure The id of the Structure.
 * @param bool $owner if the user is owner of the structure
 * @return void
 */
function addUserAffiliation(PDO $bdd, string $author, string $user, int $structure, bool $owner): void
{
    $log = LogEntry::add($bdd, $structure, LogEntry::TYPE_AFFILIATION, $author)->targetAndPrepare($user);

    prepareAndExecute($bdd,
        "INSERT INTO rattachement (utilisateur, structure, estresponsable) VALUES (:uti, :stc, :res);",
        ["uti" => $user, "stc" => $structure, "res"=>$owner ? "true" : "false"]);

    $log->push();
}

/**
 * Change the Quotité of the specified User.
 * @param PDO $bdd The connection to the database.
 * @param string $username The User's ID.
 * @param int $quota The new Quotité.
 * @return bool if the Quotité was a percentage
 */
function updateUserQuota(PDO $bdd, string $author, string $username, int $quota): bool
{
    if (0 <= $quota && $quota <= 100) {
        $log = LogEntry::update($bdd, "", LogEntry::TYPE_QUOTA, $author)->targetAndPrepare($username);

        prepareAndExecute($bdd, "UPDATE fichepersonnel SET quotite = :quota WHERE utilisateur = :user",
            ["quota"=>$quota, "user"=>$username]);

        $log->push();
        return true;
    }
    return false;
}