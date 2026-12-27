<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for the complete form for activity declaration.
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
 * @var $username string The user's id (its username).
 * @var $_POST array The result of {@see declare_default.php}.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Rough data used to define information used in the file
$roles       = getParticipations($bdd);                 // List of all the participation's roles
$typeName    = trim($_POST["activityType"] ?? "");// The type's name of the declared activity
$groupName   = trim($_POST["groupName"] ?? "");   // The group's name of the user
$activityName= trim($_POST["activityName"] ?? "");// The declared activity's name

// Information related to the type and category of the activity
$typeId       = getTypeByName($bdd, $typeName);
$categoryId   = $typeId !== null ? getCategorieByType($bdd, $typeId) : null;
$categorieName= getCategoryByID($bdd, $categoryId);
$catalogueInfo= $categoryId !== null ? getCatalogueEntry($bdd, $categoryId, $typeId) : null;
$idCatalogue  = (int)$catalogueInfo['idcatalogue'];

// Placeholders for visual modifications
// depend on the type and category of the activity
$startText= null;
$hasEnd   = null;
$endText  = null;
$hasCoDirector      = null;
$hasAdditionalInfo  = null;
$additionalInfoText = null;
$scientificProdText = null;
$additionalInfoPhldr= null;
$scientificProdPhldr= null;

// ==================================================================================
// Load the fill in charge of the logic of this page
include 'model/tech_activity.php'
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<form class="width-full" action="declare_activity.php" method="post">
    <div class="flex-main-column form-fields">
        <div>
            <label>
                Activité :
                <input type="text" value="<?= htmlspecialchars($activityName) ?>" disabled>
                <input type="hidden" name="activityName" value="<?= htmlspecialchars($activityName) ?>">
            </label>
        </div>

        <div class="flex-main-row">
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
                    <?php foreach ($roles as $role) { ?>
                        <option value="<?= htmlspecialchars($role['idattribut']) ?>">
                            <?= htmlspecialchars($role['nom']) ?>
                        </option>
                    <?php } ?>
                </select>
            </label>
        </div>

        <div class="flex-main-row">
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

                <div class="flex-main-row width-full">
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
                    <input type="text" name="additionalInfo" placeholder="<?=htmlspecialchars($additionalInfoPhldr)?>">
                </label>
            </div>
        <?php } ?>

        <div>
            <label><?= htmlspecialchars($scientificProdText) ?>
                <textarea name="scientificProductions" rows="3" placeholder="<?=htmlspecialchars($scientificProdPhldr)?>"></textarea>
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" type="submit" name="declared_complet" value="1">Déclarer l'activité</button>

        <div class="vertical-placeholder"></div>
    </div>
</form>


