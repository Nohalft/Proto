<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for type modification.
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
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Rough data used to define information used in the file.
$categories = getActivityCategory($bdd);    // List of all Categories
// ==================================================================================
?>
<h2 class="txt-center">Modifier un type</h2>

<form class="width-full" action="catalog.php" method="post">
    <input type="hidden" name="updating" value="type">

    <div class="flex-main-column form-fields">
        <div>
            <label>
                Type d'activité :
                <select name="typeId" required>
                    <option value="">--- Choisissez un type ---</option>
                    <?php foreach ($categories as $cat) { ?>
                        <optgroup label="<?= htmlspecialchars($cat["nom"]) ?>">
                            <?php
                            $types = getTypesByCategorie($bdd, $cat["idcategorie"]);
                            foreach ($types as $type) { ?>
                                <option value="<?= htmlspecialchars($type["idtype"]) ?>">
                                    <?= htmlspecialchars($type["nom"]) ?>
                                </option>
                            <?php } ?>
                        </optgroup>
                    <?php } ?>
                </select>
            </label>
        </div>

        <div>
            <label>
                Nouveau nom :
                <input type="text" name="newName" placeholder="Nouveau nom" required>
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" type="submit" name="uptType">Modifier</button>

        <div class="vertical-placeholder"></div>
    </div>
</form>
