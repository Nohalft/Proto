<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
/**
 * @var $bdd
 * @var $pageState
 * @var $baseLink
 * @var $activite
 */
$state_missingRole = 2;
$state_notAllowed  = 5;

$id_activite = (int)($_GET["id_activite"] ?? 0);
$roles_participation = getParticipations($bdd);
$personnes_disponibles = [];


if ($activite) {
    // Liste des participants à l’activité.
    $participants = getActivityParticipants($bdd, $id_activite);

    // Liste des personnes ne participant pas encore à l’activité.
    $personnes_disponibles = getUsersNotInActivity($bdd, $id_activite);
} else {
    $pageState = $state_notAllowed;
}

?>
<h2>Rattacher un co-participant</h2>

<?php if (count($personnes_disponibles) == 0): ?>
    <p>Tous les membres actifs participent déjà à cette activité.</p>
<?php else: ?>
    <form action="<?= htmlspecialchars($baseLink . "&id_activite=" . $activite["idactivite"]) ?>" method="post">
        <div>
            <label>Co-participant :
                <select name="co_participant">
                    <option value="">-- Choisir une personne --</option>
                    <?php foreach ($personnes_disponibles as $pers): ?>
                        <option value="<?= htmlspecialchars($pers["utilisateur"]) ?>" <?= (isset($_POST["co_participant"]) && $_POST["co_participant"] === $pers["utilisateur"]) ? "selected" : "" ?>>
                            <?= htmlspecialchars($pers["nom"] . " " . $pers["prenom"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div>
            <label>Son rôle dans l'activité :
                <select name="role_co">
                    <option value="">-- Choisir un rôle --</option>
                    <?php foreach ($roles_participation as $role): ?>
                        <option value="<?= htmlspecialchars($role["idattribut"]) ?>" <?= (isset($_POST["role_co"]) && $_POST["role_co"] === $role["idattribut"]) ? "selected" : "" ?>>
                            <?= htmlspecialchars($role["nom"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if ($pageState == $state_missingRole): ?>
                <p>Vous avez oublié de mettre un rôle, merci de l'ajouter.</p>
            <?php endif; ?>
        </div>

        <button type="submit" name="ajouter_participant" value="1">Ajouter le co-participant</button>
    </form>
<?php endif; ?>