<?php
// ==================================================================================
// Display for the basic form for activity declaration.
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
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Rough data used to define information used in the file
$groups     = getUserAffiliationsName($bdd, $username); // List of all the structures which the user is affiliated with
$categories = getActivityCategory($bdd);                // List of all Categories
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<form class="width-full" action="declare_activity.php" method="post">
    <div class="flex-main-column form-fields">
        <div>
            <label>
                Groupe:
                <select name="groupName" required>
                    <option value=""> -- Choisissez un groupe --</option>
                    <?php foreach ($groups as $groupe) { ?>
                        <option value="<?= htmlspecialchars($groupe) ?>"><?= htmlspecialchars($groupe) ?></option>
                    <?php } ?>
                </select>
            </label>

            <div class="vertical-placeholder"></div>

            <label>Type d'activité ou publication :
                <select name="activityType" required>
                    <option value="">-- Choisissez une option --</option>
                    <?php foreach ($categories as $cat) { ?>
                        <optgroup label="<?= htmlspecialchars($cat["nom"]) ?>">
                            <?php   // Cherche tous les types associés à une catégorie.
                            $list_types = getTypeNamesByCategorie($bdd, $cat["idcategorie"]);
                            foreach ($list_types as $type) { ?>
                                <option value="<?= htmlspecialchars($type)?>"><?= htmlspecialchars($type)?></option>
                            <?php } ?>
                        </optgroup>
                    <?php } ?>
                </select>
            </label>
        </div>

        <div>
            <label>
                Nom de l'activité:
                <input type="text" name="activityName" required>
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" type="submit" name="declared_default">Valider</button>

        <div class="vertical-placeholder"></div>
    </div>
</form>
