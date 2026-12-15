<?php
/**
 * @var $bdd PDO
 * @var $username
*/

// Liste des noms de structure rattachée à l'utilisateur.
$liste_groupe = getUserAffiliationsName($bdd, $username);

// Liste des catégories (id et nom).
$list_categories = getActivityCategory($bdd);
?>
<!--suppress HtmlUnknownTarget -->
<form class="max-width" action="declare_activity.php" method="post">
    <div class="d-flex flex-center flex-column form-fields">
        <div>
            <label>
                Groupe:
                <select name="groupName" required>
                    <option value=""> -- Choisissez un groupe --</option>
                    <?php foreach ($liste_groupe as $groupe) { ?>
                        <option value="<?= htmlspecialchars($groupe) ?>"><?= htmlspecialchars($groupe) ?></option>
                    <?php } ?>
                </select>
            </label>

            <div class="vertical-placeholder"></div>

            <label>Type d'activité ou publication :
                <select name="activityType" required>
                    <option value="">-- Choisissez une option --</option>
                    <?php foreach ($list_categories as $cat) { ?>
                        <optgroup label="<?= htmlspecialchars($cat["nom"]) ?>">
                            <?php   // Cherche tous les types associés à une catégorie.
                            $list_types = getTypeNamesByCategorie($bdd, $cat["idcategorie"]);
                            foreach ($list_types as $type) { ?>
                                <option value="<?= htmlspecialchars($type)?>"><?= htmlspecialchars($type)?></option>
                            <?php } ?>
                        </optgroup>
                    <?php } ?>
                </select>
            </label>
        </div>

        <div>
            <label>
                Nom de l'activité:
                <input type="text" name="activityName" required>
            </label>
        </div>
    </div>

    <div>
        <button type="submit" name="declared_default">Valider</button>
    </div>
</form>
