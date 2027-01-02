<?php
/**
 * Méthodes utilisées pour les campagnes de saisie (table Campagne).
 * (admin/create_campaign, profile) et le gel des données (pages de activity)
 */
require_once __DIR__ . "/bdd_connect.php";

/**
 * Check if a text is an existing date.
 * @param string $date The text.
 * @return bool True if it is a date in the format YYYY-MM-DD.
 */
function isValidDate(string $date):bool
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $match) === 1
        && checkdate((int)$match[2], (int)$match[3], (int)$match[1]);
}

/**
 * Add a new campaign.
 * @param PDO $bdd The connection to the database.
 * @param string $author The User creating the campaign.
 * @param string $periodStart Start of the reference period (YYYY-MM-DD).
 * @param string $periodEnd End of the reference period (YYYY-MM-DD).
 * @param string $opening Opening date (YYYY-MM-DD).
 * @param string $closing Closing date (YYYY-MM-DD), last day of the campaign.
 * @return int The id of the new campaign.
 */
function addCampaign(PDO $bdd, string $author, string $periodStart, string $periodEnd, string $opening, string $closing):int
{
    return (int) prepareAndExecute($bdd,
        "INSERT INTO campagne (periode_debut, periode_fin, date_ouverture, date_cloture, auteur)
         VALUES (?, ?, ?, ?, ?) RETURNING idcampagne",
        [$periodStart, $periodEnd, $opening, $closing, $author])->fetchColumn();
}

/**
 * Get all the campaigns, from the newest to the oldest.
 * @param PDO $bdd The connection to the database.
 * @return array The campaigns (all the columns + 'etat' : 'À venir', 'Ouverte', 'Clôturée' or 'Gelée').
 */
function getCampaigns(PDO $bdd):array
{
    return $bdd->query("SELECT *, CASE WHEN date_gel IS NOT NULL THEN 'Gelée'
                                       WHEN CURRENT_DATE < date_ouverture THEN 'À venir'
                                       WHEN CURRENT_DATE > date_cloture   THEN 'Clôturée'
                                       ELSE 'Ouverte' END AS etat
                        FROM campagne
                        ORDER BY date_ouverture DESC, idcampagne DESC")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get the campaigns currently open, the first to close first.
 * @param PDO $bdd The connection to the database.
 * @return array The campaigns (all the columns).
 */
function getOpenCampaigns(PDO $bdd):array
{
    return $bdd->query("SELECT * FROM campagne
                        WHERE CURRENT_DATE BETWEEN date_ouverture AND date_cloture AND date_gel IS NULL
                        ORDER BY date_cloture, idcampagne")->fetchAll(PDO::FETCH_ASSOC);
}

// =====================================================================
// GEL DES DONNÉES
// =====================================================================

/**
 * Check if a campaign has reached its closing date.
 * @param PDO $bdd The connection to the database.
 * @param int $idCampagne The campaign's ID.
 * @return bool
 */
function isCampaignClosed(PDO $bdd, int $idCampagne):bool
{
    return prepareAndExecute($bdd, "SELECT 1 FROM campagne WHERE idcampagne = ? AND CURRENT_DATE >= date_cloture",
        [$idCampagne])->fetchColumn() !== false;
}

/**
 * Freeze a campaign : the data of its period can't be modified anymore.
 * @param PDO $bdd The connection to the database.
 * @param int $idCampagne The campaign's ID.
 * @param string $user The User freezing the campaign.
 * @return bool False if the campaign doesn't exist, hasn't reached its closing date or is already frozen.
 */
function freezeCampaign(PDO $bdd, int $idCampagne, string $user):bool
{
    return prepareAndExecute($bdd,
        "UPDATE campagne SET date_gel = NOW(), gelepar = ?
         WHERE idcampagne = ? AND CURRENT_DATE >= date_cloture AND date_gel IS NULL",
        [$user, $idCampagne])->rowCount() > 0;
}

/**
 * Check if an activity with these dates would belong to a frozen period.
 * Same rule as the dashboard : without an end date, publications (PU), other products (AP) and defended theses (THS)
 * are one-off (end date = start date), the other activities are still ongoing.
 * @param PDO $bdd The connection to the database.
 * @param int $idCatalogue The catalogue's entry of the activity.
 * @param string|null $start The start date (YYYY-MM-DD). Without it, the activity doesn't belong to any period.
 * @param string|null $end The end date (YYYY-MM-DD).
 * @return bool
 */
function isPeriodFrozen(PDO $bdd, int $idCatalogue, ?string $start, ?string $end):bool
{
    if (!$start) {
        return false;
    }
    return prepareAndExecute($bdd,
        "SELECT 1 FROM campagne, catalogue c
         WHERE c.idcatalogue = ? AND date_gel IS NOT NULL
           AND CAST(? AS date) <= periode_fin
           AND COALESCE(CAST(? AS date), CASE WHEN c.idcategorie IN ('PU', 'AP') OR c.idtype = 'THS' THEN CAST(? AS date)
                                              ELSE 'infinity' END) >= periode_debut",
        [$idCatalogue, $start, $end ?: null, $start])->fetchColumn() !== false;
}

/**
 * Check if an activity belongs to a frozen period.
 * @param PDO $bdd The connection to the database.
 * @param int $idActivite The activity's ID.
 * @return bool
 */
function isActivityFrozen(PDO $bdd, int $idActivite):bool
{
    $activity = prepareAndExecute($bdd, "SELECT idcatalogue, date_debut, date_fin FROM activite WHERE idactivite = ?",
        [$idActivite])->fetch(PDO::FETCH_ASSOC);
    return $activity && isPeriodFrozen($bdd, $activity["idcatalogue"], $activity["date_debut"], $activity["date_fin"]);
}

/**
 * Check if a year is frozen. Only the year of an imported publication is known :
 * it is frozen if the whole year belongs to the period of a frozen campaign.
 * @param PDO $bdd The connection to the database.
 * @param string|null $year The year (4 digits).
 * @return bool
 */
function isYearFrozen(PDO $bdd, ?string $year):bool
{
    if (!preg_match('/^[1-9]\d{3}$/', $year ?? "")) {
        return false;
    }
    return prepareAndExecute($bdd,
        "SELECT 1 FROM campagne WHERE date_gel IS NOT NULL AND periode_debut <= ? AND periode_fin >= ?",
        [$year . "-01-01", $year . "-12-31"])->fetchColumn() !== false;
}

/**
 * Check if an imported publication belongs to a frozen period.
 * @param PDO $bdd The connection to the database.
 * @param int $idPublication The publication's ID.
 * @return bool
 */
function isPublicationFrozen(PDO $bdd, int $idPublication):bool
{
    $year = prepareAndExecute($bdd, "SELECT year FROM importpublication WHERE idimport = ?", [$idPublication])->fetchColumn();
    return isYearFrozen($bdd, (string) $year);
}

/**
 * Check if an import contains at least one publication of a frozen period.
 * @param PDO $bdd The connection to the database.
 * @param int $idLot The import's ID.
 * @return bool
 */
function isImportFrozen(PDO $bdd, int $idLot):bool
{
    $publications = prepareAndExecute($bdd, "SELECT DISTINCT idimport FROM publicationutilisateur WHERE idlot = ?",
        [$idLot])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($publications as $idPublication) {
        if (isPublicationFrozen($bdd, $idPublication)) {
            return true;
        }
    }
    return false;
}
