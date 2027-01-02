<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Technical file dedicated to the freeze of a campaign.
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
$state_error = -1;    // Erreur de la base de données

// Advanced page state
$state_frozen       = 2;     // La campagne a été gelée
$state_tooEarly     = -5;    // La campagne à geler n'est pas arrivée à sa date de clôture
$state_notFreezable = -6;    // La campagne à geler n'existe pas ou est déjà gelée
// ==================================================================================

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" && isset($_POST["geler_campagne"])) {
    $idCampagne = (int)$_POST["geler_campagne"];

    try {
        if (freezeCampaign($bdd, $idCampagne, $username)) {
            $page_state = $state_frozen;
        } elseif (in_array($idCampagne, array_column(getCampaigns($bdd), "idcampagne")) && !isCampaignClosed($bdd, $idCampagne)) {
            $page_state = $state_tooEarly;
        } else {
            $page_state = $state_notFreezable;
        }
    }
    catch (PDOException $e) {
        error_log($e->getMessage());
        $page_state = $state_error;
    }
}
// ==================================================================================
