<?php
/**
 * @var $bdd PDO
 * @var $username
 * @var $pageState
 * @var $_POST
 */

$state_default = 0;
$state_error   = -1;

// Liste des rôles de participation
$participationRole = getParticipations($bdd);

$typeName     = trim($_POST["activityType"] ?? "");
$groupName    = trim($_POST["groupName"] ?? "");
$activityName = trim($_POST["activityName"] ?? "");

$typeId       = getTypeByName($bdd, $typeName);
$categoryId   = $typeId !== null ? getCategorieByType($bdd, $typeId) : null;
$categorieName= getCategoryByID($bdd, $categoryId);
$catalogueInfo= $categoryId !== null ? getCatalogueEntry($bdd, $categoryId, $typeId) : null;
$idCatalogue  = (int)$catalogueInfo['idcatalogue'];

$startText = "Date de début :";
$hasEnd    = true;
$endText   = "Date de fin :";
$hasCoDirector  = false;
$hasAdditionalInfo  = true;
$additionalInfoText = "Information complémentaire :";
$scientificProdText = "Productions scientifiques associées :";
$additionalInfoPlaceholder = "Information complémentaire...";
$scientificProdPlaceholder = "Productions scientifiques associées...";


if ($categorieName === 'Encadrement doctoral' || str_contains($typeName, 'Thèse')) {
    $endText            = "Date de soutenance :";
    $hasCoDirector      = true;
    $additionalInfoText = "Mode de financement :";
    $additionalInfoPlaceholder = "ex. Contrat doctoral";
}
elseif ($categorieName === 'Contrats et financements' || $typeName === 'Projet de recherche') {
    $additionalInfoText = "Source de financement :";
    $scientificProdText = "Partenaires et objectifs du projet :";
    $additionalInfoPlaceholder = "ex. ANR, Région Hauts-de-France";
    $scientificProdPlaceholder = "Partenaires académiques/industriels, livrables...";
}
elseif ($categorieName === 'Publications') {
    $startText          = "Date de publication :";
    $hasEnd             = false;
    $additionalInfoText = "Nom du journal / conférence / éditeur :";
    $scientificProdText = "Références bibliographiques (DOI, volume, pages) :";
    $additionalInfoPlaceholder = "ex. International Journal of Computer Science";
    $scientificProdPlaceholder = "DOI, volume, pagination, résumé...";
}
elseif ($categorieName === 'Rayonnement' || $categorieName === 'Responsabilités') {
    $endText            = "Date de fin (facultatif si mandat en cours) :";
    $additionalInfoText = "Organisme / Université / Instance :";
    $scientificProdText = "Description du mandat ou de la mission :";
    $additionalInfoPlaceholder = "ex. CNU 27e section, Université invitante";
    $scientificProdPlaceholder = "Précisions sur la mission, rôle particulier...";
}
else {
    $hasAdditionalInfo  = false;
    $scientificProdText = "Description / Informations complémentaires :";
    $scientificProdPlaceholder = "Dépôt APP, lien GitHub, organisme de dépôt...";
}
?>
<!--suppress HtmlUnknownTarget -->
<form class="max-width" action="declare_activity.php" method="post">
    <div class="d-flex flex-center flex-column form-fields">
        <div>
            <label>
                Activité :
                <input type="text" value="<?= htmlspecialchars($activityName) ?>" disabled>
                <input type="hidden" name="activityName" value="<?= htmlspecialchars($activityName) ?>">
            </label>
        </div>

        <div class="d-flex flex-center flex-row">
            <label>
                Type d'activité:
                <input type="text" value="<?= htmlspecialchars($typeName) ?>" disabled>
                <input type="hidden" name="activityType" value="<?= htmlspecialchars($typeName) ?>">
            </label>

            <div class="vertical-placeholder"></div>

            <label>
                Groupe :
                <input type="text" value="<?= htmlspecialchars($groupName) ?>" disabled>
                <input type="hidden" name="groupName" value="<?= htmlspecialchars($groupName) ?>">
            </label>
        </div>

        <div>
            <label>
                Votre rôle dans l'activité :
                <select name="participationRole" required>
                    <option value="">-- Choisir un rôle --</option>
                    <?php foreach ($participationRole as $role): ?>
                        <option value="<?= htmlspecialchars($role['idattribut']) ?>">
                            <?= htmlspecialchars($role['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="d-flex flex-center flex-row">
            <label><?= htmlspecialchars($startText) ?>
                <input type="date" name="startDate" required>
            </label>

            <?php if ($hasEnd) { ?>
                <div class="vertical-placeholder"></div>

                <label><?= htmlspecialchars($endText) ?>
                    <input type="date" name="endDate" >
                </label>
            <?php } ?>
        </div>

        <?php if ($hasCoDirector) { ?>
            <div>
                <label>Nom du co-directeur :
                    <input type="text" name="coDirectorName" placeholder="ex. Paul Leroy">
                </label>

                <div class="d-flex flex-center flex-row max-width">
                    <label>Taux d'encadrement (%) :
                        <input type="number" name="supervisionRatio" min="0" max="100" placeholder="ex. 50">
                    </label>

                    <div class="vertical-placeholder"></div>

                    <label>Taux du co-directeur (%) :
                        <input type="number" name="coDirectorRatio" min="0" max="100" placeholder="ex. 50">
                    </label>
                </div>
            </div>
        <?php } ?>

        <?php if ($hasAdditionalInfo) { ?>
            <div>
                <label><?= htmlspecialchars($additionalInfoText) ?>
                    <input type="text" name="additionalInfo" placeholder="<?=htmlspecialchars($additionalInfoPlaceholder)?>">
                </label>
            </div>
        <?php } ?>

        <div>
            <label><?= htmlspecialchars($scientificProdText) ?>
                <textarea name="scientificProductions" rows="3" placeholder="<?=htmlspecialchars($scientificProdPlaceholder)?>"></textarea>
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div>
        <button type="submit" name="declared_complet" value="1">Déclarer l'activité</button>
    </div>
</form>


