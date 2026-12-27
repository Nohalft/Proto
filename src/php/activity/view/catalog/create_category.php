<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for categories creation.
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
// ==================================================================================
?>
<h2 class="txt-center">Ajouter une catégorie</h2>

<form class="width-full" action="catalog.php" method="post">
    <div class="flex-main-column form-fields">
        <input type="hidden" name="adding" value="category">

        <div>
            <label>
                Nouvelle catégorie :
                <input type="text" name="category" required>
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" name="newCategory" type="submit">Ajouter la catégorie</button>

        <div class="vertical-placeholder"></div>
    </div>
</form>
