<?php
/**
 * @var $bdd PDO
 * @var $pageState
 * @var $username
 */

// États de la page
$state_default = 0;
$state_success = 1;           // L'activité est déclarée et ajoutée dans la base de données
$state_declared_default = 2;
$state_declared_complet = 3;
$state_error   = -1;
$state_EmptyInputFormat = -2; // Un champ obligatoire non renseigné
$state_duplicateIssue   = -3; // L'activité génère un doublon

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["declared_default"]))
        $pageState = $state_declared_default;
    elseif (isset($_POST["declared_complet"])) {
        $declare_role_name = "Non renseigné";
        $typeId       = getTypeByName($bdd, trim($_POST["activityType"] ?? ""));
        $categoryId   = $typeId     !== null ? getCategorieByType($bdd, $typeId) : null;
        $catalogueInfo= $categoryId !== null ? getCatalogueEntry($bdd, $categoryId, $typeId) : null;
        $idCatalogue  = (int)$catalogueInfo['idcatalogue'];

        $startDate    = !empty($_POST["startDate"])? $_POST["startDate"] : null;
        $endDate      = !empty($_POST["endDate"])  ? $_POST["endDate"]   : null;
        $coDirectorName       = isset($_POST["supervisionRatio"]) ? trim($_POST["coDirectorName"])   : null;
        $supervisionRatio     = isset($_POST["supervisionRatio"]) ? (int)$_POST["supervisionRatio"]  : null;
        $coDirectorRatio      = isset($_POST["coDirectorRatio"])  ? (int)$_POST["coDirectorRatio"]   : null;
        $participationRole    = isset($_POST["participationRole"])? trim($_POST["participationRole"]): null;
        $additionalInfo       = isset($_POST["supervisionRatio"]) ? trim($_POST["additionalInfo"])   : null;
        $scientificProductions= isset($_POST["supervisionRatio"]) ? trim($_POST["scientificProductions"]) : null;


        // Ajout de l'activité et association de l'utilisateur avec son rôle (tout ou rien).
        $bdd->beginTransaction();
        try {
            $activite = addActivity($bdd, $idCatalogue, trim($_POST["activityName"] ?? ""), $startDate, $endDate,
                $supervisionRatio, $coDirectorName, $coDirectorRatio, $scientificProductions, $additionalInfo);
            if ($activite)
                addActivityParticipant($bdd, (int) $activite['idactivite'], $username, $participationRole);
            $bdd->commit();
        }
        catch (PDOException $e) {
            $bdd->rollBack();
            $activite = null;
            $pageState = $state_error;
        }

        if ($activite) {
            // Récupération du libellé du rôle pour l'affichage récapitulatif
            if ($participationRole)
                $declare_role_name = getParticipationName($bdd, $participationRole) ?? $declare_role_name;
            $pageState = $state_success;
        }
        elseif ($pageState >= 0)
            $pageState = $state_EmptyInputFormat;
    }
    if ($pageState == $state_success) {
        header("Location: ./research_activity.php");
    }
}