<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for types creation.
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
<h2 class="txt-center">Ajouter un type</h2>

<form class="width-full" action="catalog.php" method="post">
    <div class="d-flex flex-center flex-column form-fields">
        <input type="hidden" name="adding" value="type">

        <div>
            <label>
                Choisissez la catégorie
                <select name="category" required>
                    <option>---Choisir---</option>
                    <?php foreach ($categories as $cat) { ?>
                        <option value="<?= htmlspecialchars($cat['idcategorie']) ?>">
                            <?= htmlspecialchars($cat['nom']) ?>
                        </option>
                    <?php } ?>
                </select>
            </label>
        </div>

        <div>
            <label>
                Nom du type :
                <input type="text" name="type" required>
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" name="newType" type="submit">Ajouter le type</button>

        <div class="vertical-placeholder"></div>
    </div>
</form>
