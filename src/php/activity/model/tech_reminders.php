<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Technical file dedicated to managing the reminders' configuration.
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
 * <br><br>
 * Other variables:
 * @var $username string The user's id (its username).
 */

// Basic page state
$state_success = 1;     // Le réglage a été enregistré
$state_error   = -1;    // Erreur de la base de données

// Advanced page state
$state_deleted       = 2;     // L'échéance a été supprimée
$state_InvalidDays   = -2;    // Le nombre de jours est invalide
$state_EmptyInput    = -3;    // Le nom ou une date de l'échéance est manquant
$state_InvalidDates  = -4;    // Le rappel est dans le passé ou après l'échéance
$state_notFound      = -5;    // L'échéance à supprimer n'existe pas

// Placeholders
$nom_echeance  = "";
$date_echeance = "";
$date_rappel   = "";
// ==================================================================================

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
    try {
        // Rappel périodique ou durée maximum sans saisie
        if (isset($_POST["regler_frequence"]) || isset($_POST["regler_absence"])) {
            $jours = filter_var($_POST["jours"] ?? "", FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1, "max_range" => MAX_REMINDER_DAYS]]);

            if ($jours === false) {
                $page_state = $state_InvalidDays;
            } elseif (isset($_POST["regler_frequence"])) {
                setReminderFrequency($bdd, $username, $jours);
                $page_state = $state_success;
            } else {
                setMaxAbsence($bdd, $username, $jours);
                $page_state = $state_success;
            }
        }
        elseif (isset($_POST["desactiver_frequence"])) {
            setReminderFrequency($bdd, $username, null);
            $page_state = $state_success;
        }
        elseif (isset($_POST["desactiver_absence"])) {
            setMaxAbsence($bdd, $username, null);
            $page_state = $state_success;
        }

        // Ajout d'une échéance
        elseif (isset($_POST["ajouter_echeance"])) {
            $nom_echeance  = trim($_POST["nom_echeance"]  ?? "");
            $date_echeance = trim($_POST["date_echeance"] ?? "");
            $date_rappel   = trim($_POST["date_rappel"]   ?? "");

            if ($nom_echeance == "" || !isValidDate($date_echeance) || !isValidDate($date_rappel)) {
                $page_state = $state_EmptyInput;
            } elseif ($date_rappel < date("Y-m-d") || $date_rappel > $date_echeance) {
                $page_state = $state_InvalidDates;
            } else {
                addDeadline($bdd, $username, $nom_echeance, $date_echeance, $date_rappel);
                $page_state = $state_success;
            }
        }

        // Suppression d'une échéance
        elseif (isset($_POST["supprimer_echeance"])) {
            $page_state = deleteDeadline($bdd, $username, (int)$_POST["supprimer_echeance"]) ? $state_deleted : $state_notFound;
        }
    }
    catch (PDOException $e) {
        error_log($e->getMessage());
        $page_state = $state_error;
    }

    // La page est rechargée pour ne pas enregistrer deux fois la même chose si on l'actualise
    if ($page_state > 0) {
        $_SESSION["reminder_result"] = $page_state;
        header("Location: " . $_SERVER["PHP_SELF"]);
        exit;
    }
} elseif (isset($_SESSION["reminder_result"])) {
    $page_state = $_SESSION["reminder_result"];
    unset($_SESSION["reminder_result"]);
}

$reglages        = getReminderSettings($bdd, $username);
$liste_echeances = getUserDeadlines($bdd, $username);
// ==================================================================================
