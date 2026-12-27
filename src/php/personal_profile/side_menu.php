<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Personal profile's specific side menu.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * @var $username string The user's id (its username).
 * @var $viewing string  The user's id (its username) whom we are viewing the personnal profile.
 * @var $notSelfProfile bool Wether its our personnal profile or someone else's.
 * @var $canModifyAny bool   Wether the viewing user can modify anything or not.
 * @var $canModifyInfo bool  wether the viewing user can modify information.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
// ==================================================================================
?>
<section id="side-menu" class="d-flex flex-left flex-column">
    <?php if ($canModifyAny) { ?>
        <nav  class='d-flex flex-left flex-column'>
            <h2 class='txt-center'>Navigation</h2>
            <a class='link-1' href='../admin/user_select.php'>Retour à la recherche</a>
            <div class='horizontal-placeholder'></div>
            <a class='link-1' href='../admin/panel.php'>Retour au panneau</a>
        <?php if ($canModifyInfo) { ?>
            <div class='horizontal-placeholder'></div>
            <a class='link-1' href='../admin/edit_affiliation.php?user=" . $viewing . "'>Éditer les rattachements</a>
        <?php } ?>
        </nav>
    <?php } ?>

    <section class="flex-main-column">
        <h2 class="txt-center">Informations</h2>
        <?=$notSelfProfile ? "<h3>Fiche de " . htmlspecialchars($viewing) . "</h3>"
                           : "<h3>Votre fiche (" . htmlspecialchars($viewing) . ")</h3>";?>
    </section>

    <div class="horizontal-placeholder"></div>
</section>

