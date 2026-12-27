<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Part of the personal profile only visible by admins.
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
 * @var $section string
 * @var $viewing string
 * @var $canChangeState bool
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Rough data used to define information used in the file.
$active = userActivated($bdd, $viewing);
$editingState = $canChangeState && $section == "state";
$disabledState= $editingState ? "" : " disabled";
// ==================================================================================
?>
<article class="bg-color-lg flex-main-column sub-display">
    <h2 class="txt-left">Compte</h2>

    <div class="flex-main-row">
        <form class="width-full" id="active_state" method="post" action="<?=$editingState?'update_section.php':'view.php#active_state'?>">
            <div class="flex-main-row">
                <input type="hidden" value="state" name="section">
                <input type="hidden" value="<?=$viewing?>" name="viewing">
                <input type="hidden" value="active_state" name="hash">

                <label class="txt-center">
                    <input class="bg-color-wh" type="checkbox" name="active" value="1"<?=($active ? " checked" : "") . $disabledState?>>
                    Compte <?=$active ? "Actif" : "Inactif"?>
                </label>
            </div>

            <div class="horizontal-placeholder"></div>

            <div class="flex-main-row">
                <?php if ($editingState) {
                    echo "<button type='submit'>Confirmer</button><div class='vertical-placeholder'></div><button type='submit' name='cancel' value='1'>Annuler</button>";
                }else if ($canChangeState) {
                    echo "<button type='submit' name='editing' value='1'>Modifier</button>";
                } ?>
            </div>
        </form>
    </div>

    <div class="horizontal-placeholder"></div>
</article>
