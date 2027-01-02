<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Technical fill dedicated to managing the activities' declaration.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 * @var $page_state integer The current state of the page.
 * @var $_PHP String Relative path to the PHP file.
 * <br><br>
 * Other variables:
 * @var $username string The user's ID (its username).
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Advanced page state
$state_declared_default = 2;    // When the first form was filled
$state_declared_complet = 3;    // When the second form was filled
$state_EmptyInputFormat = -2;   // Nothing was sent by the form or a mandatory row wasn't filled
$state_duplicateIssue   = -3;   // The new activity is a duplicate of an existing activity
$state_frozen           = -4;   // The dates of the activity belong to a frozen period

// Placeholders
$activity = null;
// ==================================================================================

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["declared_default"]))
        $page_state = $state_declared_default;
    elseif (isset($_POST["declared_complet"])) {
        $declare_role_name = "Non renseigné";
        $typeId       = getTypeByName($bdd, trim($_POST["activityType"] ?? ""));
        $categoryId   = $typeId     !== null ? getCategorieByType($bdd, $typeId) : null;
        $idCatalogue  = $categoryId !== null ? (int)getCatalogueEntry($bdd, $categoryId, $typeId)['idcatalogue'] : null;

        $startDate    = !empty($_POST["startDate"])? $_POST["startDate"] : null;
        $endDate      = !empty($_POST["endDate"])  ? $_POST["endDate"]   : null;
        $coDirectorName       = !empty($_POST["supervisionRatio"]) ? trim($_POST["coDirectorName"])   : null;
        $supervisionRatio     = !empty($_POST["supervisionRatio"]) ? (int)$_POST["supervisionRatio"]  : null;
        $coDirectorRatio      = !empty($_POST["coDirectorRatio"])  ? (int)$_POST["coDirectorRatio"]   : null;
        $participationRole    = !empty($_POST["participationRole"])? trim($_POST["participationRole"]): null;
        $additionalInfo       = !empty($_POST["additionalInfo"]) ? trim($_POST["additionalInfo"])   : null;
        $scientificProductions= !empty($_POST["scientificProductions"]) ? trim($_POST["scientificProductions"]) : null;

        // Ajout de l'activité et association de l'utilisateur avec son rôle (tout ou rien).
        $bdd->beginTransaction();
        try {
            if ($idCatalogue !== null && isPeriodFrozen($bdd, $idCatalogue, $startDate, $endDate))
                $page_state = $state_frozen;
            else
                $activity = addActivity($bdd, $idCatalogue, trim($_POST["activityName"] ?? ""), $startDate, $endDate,
                $supervisionRatio, $coDirectorName, $coDirectorRatio, $scientificProductions, $additionalInfo);
            if ($activity)
                addActivityParticipant($bdd, (int) $activity['idactivite'], $username, $participationRole);
            $bdd->commit();
        }
        catch (PDOException $e) {
            $bdd->rollBack();
            $activity = null;
            $page_state = $state_error;
        }

        if ($activity) {
            // Récupération du libellé du rôle pour l'affichage récapitulatif
            if ($participationRole)
                $declare_role_name = getParticipationName($bdd, $participationRole) ?? $declare_role_name;
            $page_state = $state_success;
        }
        elseif ($page_state >= 0)
            $page_state = $state_EmptyInputFormat;
    }
    else {
        $page_state = $state_error;
    }
    if ($page_state == $state_success) {
        header("Location: ./research_activity.php?id_activite=" . $activity['idactivite']);
        exit;
    }
}
// ==================================================================================