<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for the periodic reminder and the maximum duration without any entry.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Variables:
 * @var $reglages array The user's settings ('frequence' and 'absence', null if not configured).
 */

// Les deux réglages ont le même formulaire
$formulaires = [
    "frequence" => [
        "titre"   => "Rappel périodique",
        "aide"    => "Recevez régulièrement un mail pour penser à mettre à jour vos activités.",
        "vide"    => "Aucune fréquence de rappel n'est paramétrée : choisissez-en une.",
        "libelle" => "Me le rappeler tous les (jours) :"
    ],
    "absence" => [
        "titre"   => "Absence de saisie",
        "aide"    => "Recevez un mail si vous n'avez rien déclaré ni importé depuis trop longtemps.",
        "vide"    => "Aucune durée maximum sans saisie n'est paramétrée : choisissez-en une.",
        "libelle" => "Me prévenir après (jours sans saisie) :"
    ]
];
// ==================================================================================
?>
<?php foreach ($formulaires as $type => $formulaire) { ?>
    <h2 class="txt-center"><?= $formulaire["titre"] ?></h2>

    <p class="txt-center"><?= $reglages[$type] === null ? $formulaire["vide"] : $formulaire["aide"] ?></p>

    <form class="width-full" action="reminders.php" method="post">
        <div class="flex-main-column form-fields">
            <div>
                <label>
                    <?= $formulaire["libelle"] ?>
                    <input type="number" name="jours" min="1" max="<?= MAX_REMINDER_DAYS ?>" required value="<?= $reglages[$type] ?? 30 ?>">
                </label>
            </div>
        </div>

        <div class="horizontal-placeholder"></div>

        <div class="d-flex">
            <div class="vertical-placeholder"></div>

            <button class="link-2" type="submit" name="regler_<?= $type ?>">Enregistrer</button>

            <div class="vertical-placeholder"></div>

            <?php if ($reglages[$type] !== null) { ?>
                <button class="link-2" type="submit" name="desactiver_<?= $type ?>" formnovalidate>Désactiver</button>

                <div class="vertical-placeholder"></div>
            <?php } ?>
        </div>
    </form>
<?php } ?>
