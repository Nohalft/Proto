<?php
// ==================================================================================
// Main display for activities allowing you to research through them.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/activity_utils.php";
require_once $_PHP . "utils/campaign_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
$page_state    = $state_default;

// Advanced page state
$state_missingRole  = -2;   // Aucun rôle n'a été choisi pour le co-participant
$state_missingUser  = -3;   // Aucun co-participant n'a été choisi
$state_alreadyLinked= -4;   // Le co-participant est déjà rattaché à l'activité
$state_notAllowed   = -5;   // L'utilisateur n'a pas accès à cette activité

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// ---------------------------------------------------------------------
// 1. Récupération des filtres et du tri (envoyés en GET par le formulaire)
// ---------------------------------------------------------------------
$recherche = trim($_GET["recherche"]?? "");
$type      = trim($_GET["type"]     ?? "");
$date_min  = trim($_GET["date_min"] ?? "");
$date_max  = trim($_GET["date_max"] ?? "");
$statut    = trim($_GET["statut"]   ?? "");
$tri       = trim($_GET["tri"]      ?? "date_desc");

// On garde les filtres pour les remettre dans les liens "Voir".
$filtres = [
    "recherche" => $recherche,
    "type"      => $type,
    "date_min"  => $date_min,
    "date_max"  => $date_max,
    "statut"    => $statut,
    "tri"       => $tri
];
$baseLink = "research_activity.php?" . http_build_query($filtres);

// Activité sélectionnée (0 = aucune)
$activityId = (int)($_GET["id_activite"] ?? 0);

// ---------------------------------------------------------------------
// 3. Liste des types (pour le filtre) et des rôles de participation
// ---------------------------------------------------------------------
// Liste des types (entrées du catalogue avec le nom de leur catégorie).
$list_types = getCatalogue($bdd);

//Liste des rôles de participation.
$roles_participation = getParticipations($bdd);

// ---------------------------------------------------------------------
// 4. Recherche des activités de l'utilisateur (déclarées ou rattachées)
//    La requête est construite selon les filtres remplis (voir searchUserActivities)
// ---------------------------------------------------------------------
// Liste des activités auxquelles l’utilisateur est relié et leur statut actuel.
$liste_activites = searchUserActivities($bdd, $username, $recherche, $type != "" ? (int)$type : null,
                                        $date_min, $date_max, $statut, $tri);
if (!in_array($tri, ["date_asc", "nom_asc", "nom_desc", "type_asc"])) {
    $tri = "date_desc";
}

// ---------------------------------------------------------------------
// 5. Activité sélectionnée : détails, participants, personnes ajoutables
// ---------------------------------------------------------------------
$activite = null;
$participants = [];
$personnes_disponibles = [];
$modify = false;

if ($activityId > 0) {
    // L’activité choisie (seulement si l’utilisateur y est relié).
    $activite = getActivity($bdd, $activityId, $username);

    if ($activite) {
        // Liste des participants à l’activité.
        $participants = getActivityParticipants($bdd, $activityId);

        // Liste des personnes ne participant pas encore à l’activité.
        $personnes_disponibles = getUsersNotInActivity($bdd, $activityId);
    } else {
        $page_state = $state_notAllowed;
    }
}

// Petite fonction pour afficher une date au format jj/mm/aaaa
function displayDate($date): string
{
    if ($date == null) {
        return "Non spécifiée";
    }
    return date("d/m/Y", strtotime($date));
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Mes activités</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>
    
        <h1 class="txt-center">Mes activités</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>
    
                <a class='link-1' href="declare_activity.php">Déclarer une activité</a>
                <a class="link-1" href="report_activity.php" >Rapport d'activité</a>
                <a class="link-1" href="import.php"          >Import publication</a>
    
                <h2 class="txt-center">Informations</h2>
    
                <p  class="mp-0"><?= count($liste_activites) ?> activité(s) trouvée(s)</p>
                <?php
                if ($page_state == $state_success) {
                    echo "<p>Co-participant ajouté !</p>";
                } elseif ($page_state == $state_missingRole) {
                    echo "<p>Vous avez oublié de choisir un rôle pour le co-participant. Merci de l'ajouter.</p>";
                } elseif ($page_state == $state_missingUser) {
                    echo "<p>Veuillez choisir un co-participant.</p>";
                } elseif ($page_state == $state_alreadyLinked) {
                    echo "<p>Cette personne participe déjà à l'activité.</p>";
                } elseif ($page_state == $state_notAllowed) {
                    echo "<p>Vous n'avez pas accès à cette activité.</p>";
                }
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <!-- ===================== Filtres et tri ===================== -->
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2>Rechercher, filtrer et trier</h2>
    
                    <form class="width-full" action="research_activity.php" method="get">
                        <div class="flex-main-column form-fields">
                            <div class="flex-main-row">
                                <label>Nom de l'activité :
                                    <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="ex. thèse">
                                </label>
    
                                <div class="vertical-placeholder"></div>
    
                                <label>Type d'activité :
                                    <select name="type">
                                        <option value="">-- Tous les types --</option>
                                        <?php
                                        $categorie_courante = "";
                                        foreach ($list_types as $t) {
                                            // On ouvre un nouveau groupe à chaque changement de catégorie
                                            if ($t["categorie"] != $categorie_courante) {
                                                if ($categorie_courante != "") {
                                                    echo "</optgroup>";
                                                }
                                                $categorie_courante = $t["categorie"];
                                                echo '<optgroup label="' . htmlspecialchars($categorie_courante) . '">';
                                            }
                                            ?>
                                            <option value="<?= $t["idcatalogue"] ?>" <?= ($type == $t["idcatalogue"]) ? "selected" : "" ?>>
                                                <?= htmlspecialchars($t["nomtype"]) ?>
                                            </option>
                                            <?php
                                        }
                                        if ($categorie_courante != "") {
                                            echo "</optgroup>";
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>
    
                            <div class="flex-main-row">
                                <label>Début entre le :
                                    <input type="date" name="date_min" value="<?= htmlspecialchars($date_min) ?>">
                                </label>
    
                                <div class="vertical-placeholder"></div>
    
                                <label>et le :
                                    <input type="date" name="date_max" value="<?= htmlspecialchars($date_max) ?>">
                                </label>
                            </div>
    
                            <div>
                                <label>Statut :
                                    <select name="statut">
                                        <option value="">-- Tous --</option>
                                        <option value="en_cours"<?= ($statut == "en_cours") ? "selected" : "" ?>>En cours</option>
                                        <option value="termine" <?= ($statut == "termine") ? "selected" : "" ?>>Terminée</option>
                                        <option value="a_venir" <?= ($statut == "a_venir") ? "selected" : "" ?>>À venir</option>
                                    </select>
                                </label>
                            </div>
    
                            <div>
                                <label>Trier par :
                                    <select name="tri">
                                        <option value="date_desc"<?= ($tri == "date_desc") ? "selected" : "" ?>>Date (plus récente d'abord)</option>
                                        <option value="date_asc" <?= ($tri == "date_asc") ? "selected" : "" ?>>Date (plus ancienne d'abord)</option>
                                        <option value="nom_asc"  <?= ($tri == "nom_asc") ? "selected" : "" ?>>Nom (A → Z)</option>
                                        <option value="nom_desc" <?= ($tri == "nom_desc") ? "selected" : "" ?>>Nom (Z → A)</option>
                                        <option value="type_asc" <?= ($tri == "type_asc") ? "selected" : "" ?>>Type</option>
                                    </select>
                                </label>
                            </div>
                        </div>
    
                        <div class="horizontal-placeholder"></div>
    
                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit">Rechercher</button>

                            <div class="vertical-placeholder"></div>

                            <a class="link-2 txt-center" href="research_activity.php">Réinitialiser la recherche</a>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>
    
                    <div class="horizontal-placeholder"></div>
                </article>
    
                <!-- ===================== Liste des activités ===================== -->
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2>Résultats</h2>
    
                    <?php if (count($liste_activites) == 0): ?>
                        <p>Aucune activité ne correspond aux critères recherchés.</p>
                    <?php else: ?>
                        <table class="vertical-placeholder">
                            <tr class="bg-color-mg">
                                <th>Nom</th>
                                <th>Type</th>
                                <th>Début</th>
                                <th>Fin</th>
                                <th>Statut</th>
                                <th>Mon rôle</th>
                            </tr>
                            <?php foreach ($liste_activites as $act): ?>
                                <tr class="bg-color-wh">
                                    <td><?= htmlspecialchars($act["nomactivite"]) ?></td>
                                    <td><?= htmlspecialchars($act["nomtype"]) ?></td>
                                    <td><?= displayDate($act["date_debut"]) ?></td>
                                    <td><?= displayDate($act["date_fin"]) ?></td>
                                    <td><?= htmlspecialchars($act["statut"]) ?></td>
                                    <td><?= htmlspecialchars($act["role"] ?? "Non renseigné") ?></td>
                                    <th></th>
                                    <td class="button-space">
                                        <a class="link-2" href="<?= htmlspecialchars($baseLink . "&id_activite=" . $act["idactivite"]) ?>">Voir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
    
                    <div class="horizontal-placeholder"></div>
                </article>
    
                <!-- ===================== Détail de l'activité choisie ===================== -->
                <?php if ($activite): ?>
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2>Récapitulatif de l'activité</h2>
    
                        <?php include "./view/activity.php";?>
    
                        <?php if (isActivityFrozen($bdd, $activityId)) { ?>
                            <p class="txt-center">Cette période est gelée : il n'est plus possible de modifier l'activité.</p>
                        <?php } else { ?>
                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>
    
                            <form class="width-full" action="modify_activity.php" method="post">
                                <input type="hidden" name="activityId" value="<?= htmlspecialchars($activityId) ?>">
                                <input type="hidden" name="action" value="modify">
                                <div>
                                    <button class="link-2" type="submit">Modifier</button>
                                </div>
                            </form>
    
                            <div class="vertical-placeholder"></div>
    
                            <form class="width-full" action="modify_activity.php" method="post">
                                <input type="hidden" name="activityId" value="<?= htmlspecialchars($activityId) ?>">
                                <input type="hidden" name="action" value="add">
                                <div>
                                    <button class="link-2" type="submit">Ajouter un co-participant</button>
                                </div>
                            </form>
    
                            <div class="vertical-placeholder"></div>
                        </div>
                        <?php } ?>
    
                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php endif; ?>
    
            </section>
    
            <div class="vertical-placeholder"></div>
        </section>
    
        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>