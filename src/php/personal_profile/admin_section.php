<?php
/**
 * @var $bdd PDO
 * @var $section string
 * @var $viewing string
 * @var $canChangeState bool
 */

$editingState = $canChangeState && $section == "state";

$disabledState = $editingState ? "" : " disabled";

$active = userActivated($bdd, $viewing);
?>

<article class="bg-color-lg d-flex flex-center flex-column sub-display">
    <h2 class="txt-left">Compte</h2>

    <div class="d-flex flex-center flex-row">
        <form class="max-width" id="active_state" method="post" action="<?=$editingState?'update_section.php':'view.php#active_state'?>">
            <div class="d-flex flex-center flex-row">
                <input type="hidden" value="state" name="section">
                <input type="hidden" value="<?=$viewing?>" name="viewing">
                <input type="hidden" value="active_state" name="hash">

                <label class="txt-center">
                    <input class="bg-color-wh" type="checkbox" name="active" value="1"<?=($active ? " checked" : "") . $disabledState?>>
                    Compte <?=$active ? "Actif" : "Inactif"?>
                </label>
            </div>

            <div class="horizontal-placeholder"></div>

            <div class="d-flex flex-center flex-row">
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
