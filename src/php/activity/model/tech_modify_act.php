<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Technical fill dedicated to managing the activities' modifications.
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
 * @var $mailSent boolean Whether the invited participant was notified by mail.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Advanced page state
$state_EmptyInputFormat= -2;    // Nothing was sent by the form or all the required field weren't filled
$state_DuplicateIssue  = -3;    // Nothing was changed in the form
$state_frozen          = -4;    // The activity belongs to a frozen period

// Rough data used to define information used in the file.
$oldValue   = "Anciennes valeurs modifiées : ";
$filledField= false;
$modify     = false;
$add        = false;

// Placeholders
$activityId = null;
$activity   = null;
// ==================================================================================
/**
 * If value isn't equal to newValue, replace value by newValue.
 * @param $value string|null The current value of a variable.
 * @param $newValue string|null The new value that should replace the current value.
 * @return string|null $value or $newValue
 */
function updateValue(?string $value, ?string $newValue):?string
{
    global $filledField;
    global $oldValue;
    if (!empty($newValue)) {
        $filledField = true;
        if ($value  != $newValue) {
            $oldValue= $oldValue . "[Nom : " . $value . "] ";
            $value   = $newValue;
        }
    }
    return $value;
}

if (isset($_POST["activityId"])) {
    $activityId= (int)trim($_POST["activityId"]);
    $activity  = getActivity($bdd, $activityId, $username);
}

if (isset($_POST["action"])) {
    if ($_POST["action"] == "modify") {
        $modify = true;
        $add    = false;
    }
    elseif ($_POST["action"] == "add") {
        $modify = false;
        $add    = true;
    }
}

/**
 * The activities of a frozen period can't be modified anymore (fields and participants).
 */
if ($activity && isActivityFrozen($bdd, $activityId)) {
    $page_state = $state_frozen;
}
/**
 * This part manage the modification of an activity.
 */
elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["modifyActivity"])) {
    if ($activity) {
        // Par défaut, chaque variable conserve sa valeur actuelle en base de données
        $activityName= $activity["nomactivite"];
        $startDate   = $activity["date_debut"];
        $endDate     = !empty($activity["date_fin"]) ? $activity["date_fin"] : null;

        $supervisionRatio= !empty($activity["tauxencadrement"]) ? $activity["tauxencadrement"] : 0;
        $coDirectorName  = !empty($activity["nomcodirecteur"])  ? $activity["nomcodirecteur"]  : "";
        $coDirectorRatio = !empty($activity["tauxcodirecteur"]) ? $activity["tauxcodirecteur"] : 0;
        $additionalInfo  = !empty($activity["modefinancement"]) ? $activity["modefinancement"] : "";

        $scientificProductions = !empty($activity["productionscientifique"]) ? $activity["productionscientifique"] : "";

        // On ne met à jour et on ne trace que les champs renseignés dans le formulaire
        $activityName= updateValue($activityName,trim($_POST["activityName"]));
        $startDate   = updateValue($startDate,   trim($_POST["startDate"]));
        $endDate     = updateValue($endDate,     trim($_POST["endDate"]));

        $supervisionRatio= updateValue($supervisionRatio,trim($_POST["supervisionRatio"]));
        $coDirectorName  = updateValue($coDirectorName,  trim($_POST["coDirectorName"]));
        $coDirectorRatio = updateValue($coDirectorRatio, trim($_POST["coDirectorRatio"]));
        $additionalInfo  = updateValue($additionalInfo,  trim($_POST["additionalInfo"]));

        $scientificProductions = updateValue($scientificProductions, trim($_POST["scientificProductions"]));

        if (!$filledField)
            $page_state = $state_EmptyInputFormat;
        elseif ($oldValue == "Anciennes valeurs modifiées : ")
            $page_state = $state_DuplicateIssue;
        elseif (isPeriodFrozen($bdd, $activity["idcatalogue"], $startDate, $endDate))
            $page_state = $state_frozen;    // Les nouvelles dates placeraient l'activité dans une période gelée
        else {
            // Mise à jour de l'activité
            updateActivity($bdd, $activityId, $activityName, $startDate, $endDate,
                $supervisionRatio == null ?: (int)$supervisionRatio, $coDirectorName,
                $coDirectorRatio == null ?: (int)$coDirectorRatio, $additionalInfo, $scientificProductions);

            // Actualisation de l’activité sélectionnée.
            $activity = getActivity($bdd, $activityId);

            // Actualisation de la liste de toutes les activités d'un utilisateur.
            $activities = getUserActivities($bdd, $username);

            $page_state = $state_success;
        }
    }
}
/**
 * This part manage the addition of a new participant.
 */
elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addParticipant"])) {
    $coParticipant = !empty($_POST["co_participant"]) ? trim($_POST["co_participant"]) : "";
    $roleCoPart    = !empty($_POST["role_co"])        ? trim($_POST["role_co"])        : "";

    // Vérifie si l’utilisateur actuel modifie bien une de ses activités.
    if (!isActivityParticipant($bdd, $activityId, $username)) {
        $page_state = $state_error;
    } elseif ($coParticipant == "") {
        $page_state = $state_EmptyInputFormat;
    } elseif ($roleCoPart == "") {
        // Si aucun rôle n'est choisi, on prévient l'utilisateur.
        $page_state = $state_EmptyInputFormat;
    } else {
        // Vérifie si l’utilisateur choisit est déjà un co-participant.
        if (isActivityParticipant($bdd, $activityId, $coParticipant, true)) {
            $page_state = $state_error;
        } else {
            // Associe le co-participant avec le rôle choisi : il est en attente jusqu'à sa réponse
            addActivityParticipant($bdd, $activityId, $coParticipant, $roleCoPart, $username);
            $mailSent = sendActivityInvitation($bdd, $username, $coParticipant, $activity["nomactivite"],
                getParticipationName($bdd, $roleCoPart));
            $page_state = $state_success;
        }
    }
}
// ==================================================================================