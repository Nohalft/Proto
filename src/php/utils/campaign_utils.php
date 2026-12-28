<?php
/**
 * Méthodes utilisées pour les campagnes de saisie (table Campagne).
 * (admin/create_campaign, index)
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
 * @return array The campaigns (all the columns + 'etat' : 'À venir', 'Ouverte' or 'Clôturée').
 */
function getCampaigns(PDO $bdd):array
{
    return $bdd->query("SELECT *, CASE WHEN CURRENT_DATE < date_ouverture THEN 'À venir'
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
                        WHERE CURRENT_DATE BETWEEN date_ouverture AND date_cloture
                        ORDER BY date_cloture, idcampagne")->fetchAll(PDO::FETCH_ASSOC);
}
