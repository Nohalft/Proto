<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for participation preview and modification.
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
 * @var $activityId integer The activity ID.
 * @var $modify boolean wether we are modifying the activity or not.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Advanced page state
$state_EmptyInputFormat = -2;    // Nothing was sent by the form or a mandatory row wasn't filled

// Rough data used to define information used in the file.
$activity        = getActivity($bdd, $activityId);
$roles           = getParticipations($bdd);                 // List of all the participation's roles
$participants    = getActivityParticipants($bdd, $activityId);
$availableMembers= getUsersNotInActivity($bdd, $activityId);
// ==================================================================================
?>
<div class="horizontal-placeholder"></div>

<div class="width-full">
    <section class="bottom-splitter width-full">
        <table class="width-full">
            <thead>
                <tr>
                    <th class="bg-color-mg width-quarter">Nom</th>
                    <th class="bg-color-mg width-quarter">Prenom</th>
                    <th class="bg-color-mg width-quarter">Role</th>
                    <th class="bg-color-mg width-quarter">État</th>
                </tr>
            </thead>

            <?php foreach ($participants as $p): ?>
                <tbody>
                    <tr>
                        <td class="bg-color-wh"><?= htmlspecialchars($p["nom"]) ?></td>
                        <td class="bg-color-wh"><?= htmlspecialchars($p["prenom"]) ?></td>
                        <td class="bg-color-wh"><?= htmlspecialchars($p["role"] ?? "Rôle non renseigné") ?></td>
                        <td class="bg-color-wh"><?= $p["confirme"] ? "Confirmé" : "En attente" ?></td>
                    </tr>
                </tbody>
            <?php endforeach; ?>
        </table>

        <div class="horizontal-placeholder"></div>
    </section>
</div>
<?php if (count($availableMembers) == 0) { ?>
    <p>Tous les membres actifs participent déjà à cette activité.</p>
<?php } else { ?>
    <!--suppress HtmlUnknownTarget -->
    <form class="width-full" method="post" action="modify_activity.php">
        <input type="hidden" name="activityId" value="<?= htmlspecialchars($activityId) ?>">
        <input type="hidden" name="action"     value="add">

        <div class="flex-main-column form-fields">
            <section class="bottom-splitter">
                <div class="horizontal-placeholder"></div>

                <div>
                    <label>Co-participant :
                        <select name="co_participant">
                            <option value="">-- Choisir une personne --</option>
                            <?php foreach ($availableMembers as $pers) { ?>
                                <option value="<?= htmlspecialchars($pers["utilisateur"]) ?>">
                                    <?= htmlspecialchars($pers["nom"] . " " . $pers["prenom"]) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </label>
                </div>

                <div>
                    <label>Son rôle dans l'activité :
                        <select name="role_co">
                            <option value="">-- Choisir un rôle --</option>
                            <?php foreach ($roles as $role) { ?>
                                <option value="<?= htmlspecialchars($role["idattribut"]) ?>">
                                    <?= htmlspecialchars($role["nom"]) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </label>
                    <?php if ($page_state == $state_EmptyInputFormat) { ?>
                        <p>Vous avez oublié de mettre un rôle, merci de l'ajouter.</p>
                    <?php } ?>
                </div>

                <div class="horizontal-placeholder"></div>
            </section>
        </div>

        <div class="horizontal-placeholder"></div>

        <div class="d-flex">
            <div class="vertical-placeholder"></div>

            <button class="link-2" type="submit" name="addParticipant">Ajouter le participant</button>

            <div class="vertical-placeholder"></div>
        </div>
    </form>
<?php } ?>