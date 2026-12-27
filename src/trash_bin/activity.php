<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
/** @noinspection PhpIncludeInspection */
/**
 * @var $bdd PDO
 * @var $username
 * @var $activityId
 * @var $pageState
 */

$activity     = getActivity($bdd, $activityId);
$catalogue    = getCatalogueEntryById($bdd, $activity['idcatalogue']);
$categorieName= getCategoryByID($bdd, $catalogue['idcategorie']);
$typeName     = getTypeByid($bdd, $catalogue['idtype']);
$userRole     = null;

$startText = "Date de début :";
$hasEnd    = true;
$endText   = "Date de fin :";
$hasCoDirector  = false;
$hasAdditionalInfo  = true;
$additionalInfoText = "Information complémentaire :";
$scientificProdText = "Productions scientifiques associées :";
$additionalInfoPlaceholder = "Information complémentaire...";
$scientificProdPlaceholder = "Productions scientifiques associées...";

include 'model/tech_activity.php'
?>
<form class="max-width" method="post">
    <div class="d-flex flex-center flex-column form-fields">
        <div>
            <label>
                Nom de l'activité :
                <input type="text" value="<?= htmlspecialchars($activity['nomactivite']) ?>" disabled>
            </label>
        </div>

        <div class="d-flex flex-center flex-row">
            <label>
                Type d'activité:
                <input type="text" value="<?= htmlspecialchars($typeName) ?>" disabled>
            </label>

            <div class="vertical-placeholder"></div>

            <label>
                Catégorie d'activité :
                <input type="text" value="<?= htmlspecialchars($categorieName) ?>" disabled>
            </label>
        </div>

        <div>
            <label>
                Votre rôle dans l'activité :

            </label>
        </div>

        <div class="d-flex flex-center flex-row">
            <label><?= htmlspecialchars($startText) ?>
                <input type="date" value="<?= htmlspecialchars($activity['date_debut']) ?>" disabled>
            </label>

            <?php if ($hasEnd) { ?>
                <div class="vertical-placeholder"></div>

                <label><?= htmlspecialchars($endText) ?>
                    <?php if ($activity['date_fin']) { ?>
                        <input type="date" value="<?= htmlspecialchars($activity['date_fin']) ?>" disabled>
                    <?php }
                    else { ?>
                        <input type="text" value="Non définie" disabled>
                    <?php } ?>
                </label>
            <?php } ?>
        </div>

        <?php if ($hasCoDirector) { ?>
            <div>
                <label>Nom du co-directeur :
                    <input type="text" value="<?= htmlspecialchars($activity['nomcodirecteur'] ?: "") ?>" disabled>
                </label>

                <div class="d-flex flex-center flex-row max-width">
                    <label>Taux d'encadrement (%) :
                        <input type="number" value="<?= htmlspecialchars($activity['tauxencadrement']) ?>" disabled>
                    </label>

                    <div class="vertical-placeholder"></div>

                    <label>Taux du co-directeur (%) :
                        <input type="number" value="<?= htmlspecialchars($activity['tauxcodirecteur']) ?>" disabled>
                    </label>
                </div>
            </div>
        <?php } ?>

        <?php if ($hasAdditionalInfo) { ?>
            <div>
                <label><?= htmlspecialchars($additionalInfoText) ?>
                    <input type="text" value="<?= htmlspecialchars($activity['modefinancement'] ?: "") ?>" disabled>
                </label>
            </div>
        <?php } ?>

        <div>
            <label><?= htmlspecialchars($scientificProdText) ?>
                <textarea rows="3" disabled><?= htmlspecialchars(($activity['productionscientifique'] ?: "")) ?></textarea>
            </label>
        </div>

        <div class="max-width">
            <table class="max-width">
                <tr>
                    <th class="quarter-width">Nom</th>
                    <th class="quarter-width">Prenom</th>
                    <th class="quarter-width">Role</th>
                </tr>
                <?php foreach (getActivityParticipants($bdd, $activityId) as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p["nom"]) ?></td>
                        <td><?= htmlspecialchars($p["prenom"]) ?></td>
                        <td><?= htmlspecialchars($p["role"] ?? "Rôle non renseigné") ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>
</form>
