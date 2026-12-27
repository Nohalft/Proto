<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display all types ordered by categories.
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
$types      = getActivityType($bdd);        // List of all types
$categories = getActivityCategory($bdd);    // List of all Categories

// ==================================================================================
?>
<h2 class="txt-center">Catalogue actuel</h2>


<?php foreach ($categories as $cat) {
    // Cherche tous les types associés à une catégorie.
    $list_types = getTypeNamesByCategorie($bdd, $cat['idcategorie']);?>
    <section class="margin-l-10">
        <h3 class="margin-0"><?= htmlspecialchars($cat["nom"]) ?></h3>

        <ul class="margin-l-10">
            <?php foreach ($list_types as $type) {?>
                <li><?= htmlspecialchars($type)?></li>
            <?php } ?>
        </ul>
    </section>
<?php } ?>
