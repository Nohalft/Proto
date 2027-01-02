<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for the user's deadlines.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Variables:
 * @var $liste_echeances array The user's deadlines.
 * @var $nom_echeance string The name entered in the form.
 * @var $date_echeance string The date of the deadline entered in the form.
 * @var $date_rappel string The date of the reminder entered in the form.
 */
// ==================================================================================
?>
<h2 class="txt-center">Échéances</h2>

<?php if (count($liste_echeances) == 0) { ?>
    <p class="txt-center">Aucune échéance n'est paramétrée : ajoutez-en une avec sa date de rappel.</p>
<?php } else { ?>
    <table class="width-full">
        <thead>
            <tr class="bg-color-mg">
                <th class="width-half">Nom</th>
                <th>Échéance</th>
                <th>Rappel</th>
                <th>État</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($liste_echeances as $echeance) { ?>
                <tr class="bg-color-wh">
                    <td><?= htmlspecialchars($echeance["nom"]) ?></td>
                    <td><?= date("d/m/Y", strtotime($echeance["date_echeance"])) ?></td>
                    <td><?= date("d/m/Y", strtotime($echeance["date_rappel"])) ?></td>
                    <td><?= $echeance["etat"] ?></td>
                    <td>
                        <form action="reminders.php" method="post">
                            <button class="link-2" type="submit" name="supprimer_echeance" value="<?= $echeance["idecheance"] ?>">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
<?php } ?>

<h3 class="txt-center">Ajouter une échéance</h3>

<form class="width-full" action="reminders.php" method="post">
    <div class="flex-main-column form-fields">
        <div>
            <label>
                Nom :
                <input type="text" name="nom_echeance" required placeholder="ex. Retour de l'appel à projets" value="<?= htmlspecialchars($nom_echeance) ?>">
            </label>
        </div>

        <div class="flex-main-row">
            <label>
                Date de l'échéance :
                <input type="date" name="date_echeance" required value="<?= htmlspecialchars($date_echeance) ?>">
            </label>

            <div class="vertical-placeholder"></div>

            <label>
                Me le rappeler le :
                <input type="date" name="date_rappel" required value="<?= htmlspecialchars($date_rappel) ?>">
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" type="submit" name="ajouter_echeance">Ajouter</button>

        <div class="vertical-placeholder"></div>
    </div>
</form>
