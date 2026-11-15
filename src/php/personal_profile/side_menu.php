<?php /** @var $username string*//** @var $viewing string*//** @var $notSelfProfile bool*//** @var $canModifyAny bool*/?>
<section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
    <?php
    if ($canModifyAny) {
        echo "<nav  class='bg-color-lg d-flex flex-left flex-column'>"
                . "<h2 class='txt-center'>Navigation</h2>"
                . "<a class='link-1 txt-color-bk' href='../admin/user_select.php'>Retour à la recherche</a>"
                . "<div class='horizontal-placeholder'></div>"
                . "<a class='link-1 txt-color-bk' href='../admin/panel.php'>Retour au panneau</a>"
                . "</nav>";
    }?>
    <section class="bg-color-lg d-flex flex-left flex-column">
        <h2 class="txt-center">Informations</h2>
        <?=$notSelfProfile ? "<h3>Fiche de " . hsc($viewing) . "</h3>" : "<h3>Votre fiche (" . hsc($viewing) . ")</h3>";?>

    </section>

    <div class="horizontal-placeholder"></div>
</section>

