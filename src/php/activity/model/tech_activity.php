<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Technical fill dedicated to setting values of activity.php placeholder.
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
 * @var $categoryId integer The activity's category's ID.
 * @var $typeId integer The activity's type's ID.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Concret values for visual modifications
$startText = "Date de début :";
$hasEnd    = true;
$endText   = "Date de fin :";
$hasCoDirector      = false;
$hasAdditionalInfo  = true;
$additionalInfoText = "Information complémentaire :";
$scientificProdText = "Productions scientifiques associées :";
$additionalInfoPhldr= "Information complémentaire...";
$scientificProdPhldr= "Productions scientifiques associées...";
// ==================================================================================

if ($categoryId == getCategoryByName($bdd, 'Encadrement doctoral')
     || str_contains(getTypeById($bdd, $typeId), 'Thèse')) {
    $endText            = "Date de soutenance :";
    $hasCoDirector      = true;
    $additionalInfoText = "Mode de financement :";
    $additionalInfoPhldr= "ex. Contrat doctoral";
}
elseif ($categoryId == getCategoryByName($bdd, 'Contrats et financements')
         || $typeId === getTypeByName($bdd, 'Projet de recherche')) {
    $additionalInfoText = "Source de financement :";
    $scientificProdText = "Partenaires et objectifs du projet :";
    $additionalInfoPhldr= "ex. ANR, Région Hauts-de-France";
    $scientificProdPhldr= "Partenaires académiques/industriels, livrables...";
}
elseif ($categoryId == getCategoryByName($bdd, 'Publications')) {
    $startText          = "Date de publication :";
    $hasEnd             = false;
    $additionalInfoText = "Nom du journal / conférence / éditeur :";
    $scientificProdText = "Références bibliographiques (DOI, volume, pages) :";
    $additionalInfoPhldr= "ex. International Journal of Computer Science";
    $scientificProdPhldr= "DOI, volume, pagination, résumé...";
}
elseif ($categoryId == getCategoryByName($bdd, 'Rayonnement')
         || $categoryId == getCategoryByName($bdd, trim('Responsabilités'))) {
    $endText            = "Date de fin (facultatif si mandat en cours) :";
    $additionalInfoText = "Organisme / Université / Instance :";
    $scientificProdText = "Description du mandat ou de la mission :";
    $additionalInfoPhldr= "ex. CNU 27e section, Université invitante";
    $scientificProdPhldr= "Précisions sur la mission, rôle particulier...";
}
else {
    $hasAdditionalInfo  = false;
    $scientificProdText = "Description / Informations complémentaires :";
    $scientificProdPhldr= "Dépôt APP, lien GitHub, organisme de dépôt...";
}
// ==================================================================================