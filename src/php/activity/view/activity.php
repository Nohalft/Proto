<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// Display for activity preview and modification.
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
 * @var $username string The user's ID (its username).
 * @var $activityId integer The activity ID.
 * @var $modify boolean wether we are modifying the activity or not.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Rough data used to define information used in the file.
$activity  = getActivity($bdd, $activityId);                    // The current activity
$categoryId= getCategoryByName($bdd, $activity['categorie']);   // Its category
$typeId    = getTypeByName($bdd, $activity['nomtype']);         // Its type
// TODO: make a function which get the user's role within the activity.
$userRole  = null;                                              // The user's role within the activity

// Information related to the activity
$activityName= $activity['nomactivite'] ?? "Erreur";
$typeName    = $activity['nomtype']     ?? "Erreur";
$categoryName= $activity['categorie']   ?? "Erreur";
$startDate   = $activity['date_debut']  ?? "Erreur";
$endDate     = $activity['date_fin']    ?? "";
$coDirectorName  = $activity['nomcodirecteur']  ?? "";
$supervisionRatio= $activity['tauxsupervision'] ?? "";
$coDirectorRatio = $activity['tauxcodirector']  ?? "";
$additionalInfo  = $activity['modefinancement'] ?? "";
$scientificProd  = $activity['productionscientifique'] ?? "";

// Placeholders for visual modifications
// depend on the type and category of the activity
$startText= null;
$hasEnd   = null;
$endText  = null;
$hasCoDirector      = null;
$hasAdditionalInfo  = null;
$additionalInfoText = null;
$scientificProdText = null;
$additionalInfoPhldr= null;
$scientificProdPhldr= null;

// ==================================================================================
// Load the fill in charge of the logic of this page
include "model/tech_activity.php"
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<form class="width-full" method="post"<?php if (!$modify) { ?> action="modify_activity.php" <?php } ?>>
    <div class="flex-main-column form-fields">
        <?php if ($modify) { ?>
            <input type="hidden" name="activityId" value="<?= $activityId ?>">
            <input type="hidden" name="action"     value="modify">
        <?php } ?>

        <section class="bottom-splitter">
            <h3 class="margin-b-10">Information générale :</h3>

            <div>
                <label>
                    Nom de l'activité :
                    <input type="text" name="activityName" value="<?= htmlspecialchars($activityName) ?>"
                            <?php if (!$modify) { ?> disabled <?php } ?>>
                </label>
            </div>

            <div class="flex-main-row">
                <label>
                    Type d'activité:
                    <input type="text" name="typeName" value="<?= htmlspecialchars($typeName) ?>" disabled>
                </label>

                <div class="vertical-placeholder"></div>

                <label>
                    Catégorie d'activité :
                    <input type="text" name="categoryName" value="<?= htmlspecialchars($categoryName) ?>" disabled>
                </label>
            </div>

            <div>
                <label>
                    Votre rôle dans l'activité :
                    <input type="text" name="activityRole" disabled>
                </label>
            </div>

            <div class="horizontal-placeholder"></div>
        </section>

        <section class="bottom-splitter">
            <div class="horizontal-placeholder"></div>

            <h3 class="margin-b-10">Dates :</h3>

            <div class="flex-main-row">
                <label><?= htmlspecialchars($startText) ?>
                    <input type="date" name="startDate"
                            <?php if (!$modify) { ?>
                                value="<?= htmlspecialchars($startDate) ?>" disabled
                            <?php } else { ?>
                                placeholder="<?= htmlspecialchars($startDate) ?>"
                            <?php } ?>
                    >
                </label>

                <?php if ($hasEnd) { ?>
                    <div class="vertical-placeholder"></div>

                    <label><?= htmlspecialchars($endText) ?>
                        <?php if ($endDate) { ?>
                            <input type="date" name="endDate"
                                    <?php if (!$modify) { ?>
                                        value="<?= htmlspecialchars($endDate) ?>" disabled
                                    <?php } else { ?>
                                        placeholder="<?= htmlspecialchars($endDate) ?>" <?php }
                                    ?>
                            >
                        <?php } else { ?>
                            <input type="text" name="endDate" value="Non définie"
                                    <?php if (!$modify) { ?> disabled <?php } ?> >
                        <?php } ?>
                    </label>
                <?php } else { ?>
                    <input type="hidden" name="endDate" value="">
                <?php }?>
            </div>

            <div class="horizontal-placeholder"></div>
        </section>

        <?php if ($hasCoDirector) { ?>
            <section class="bottom-splitter">
                <div class="horizontal-placeholder"></div>

                <h3 class="margin-b-10">Information du co-directeur :</h3>

                <div>
                    <label>Nom du co-directeur :
                        <input type="text" name="coDirectorName"
                                <?php if (!$modify) { ?>
                                    value="<?= htmlspecialchars($coDirectorName ?: "") ?>" disabled
                                <?php } else { ?>
                                    placeholder="<?= htmlspecialchars($coDirectorName) ?>"
                                <?php } ?>
                        >
                    </label>

                    <div class="flex-main-row width-full">
                        <label>Taux d'encadrement (%) :
                            <input type="number" name="supervisionRatio"
                                    <?php if (!$modify) { ?>
                                        value="<?= htmlspecialchars($supervisionRatio) ?>" disabled
                                    <?php } else { ?>
                                        placeholder="<?= htmlspecialchars($supervisionRatio) ?>"
                                    <?php } ?>
                            >
                        </label>

                        <div class="vertical-placeholder"></div>

                        <label>Taux du co-directeur (%) :
                            <input type="number" name="coDirectorRatio"
                                    <?php if (!$modify) { ?>
                                        value="<?= htmlspecialchars($coDirectorRatio) ?>" disabled
                                    <?php } else { ?>
                                        placeholder="<?= htmlspecialchars($coDirectorRatio) ?>"
                                    <?php } ?>
                            >
                        </label>
                    </div>
                </div>

                <div class="horizontal-placeholder"></div>
            </section>
        <?php } else { ?>
            <input type="hidden" name="coDirectorName" value="">
            <input type="hidden" name="supervisionRatio" value="">
            <input type="hidden" name="coDirectorRatio" value="">
        <?php }?>

        <section class="bottom-splitter">
            <div class="horizontal-placeholder"></div>

            <h3 class="margin-b-10">Autre information :</h3>
            <?php if ($hasAdditionalInfo) { ?>
                <div>
                    <label><?= htmlspecialchars($additionalInfoText) ?>
                        <input type="text" name="additionalInfo"
                                <?php if (!$modify) { ?>
                                    value="<?= htmlspecialchars($additionalInfo) ?>" disabled
                                <?php } else { ?>
                                    placeholder="<?= htmlspecialchars($additionalInfo) ?>"
                                <?php } ?>>
                    </label>
                </div>
            <?php } else { ?>
                <input type="hidden" name="additionalInfo" value="">
            <?php }?>

            <div>
                <label><?= htmlspecialchars($scientificProdText) ?>
                    <textarea rows="3" name="scientificProductions"
                            <?php if (!$modify) { ?>
                                disabled
                            <?php } ?>
                    ><?= htmlspecialchars($scientificProd) ?></textarea>
                </label>
            </div>

            <div class="horizontal-placeholder"></div>
        </section>

        <section class="bottom-splitter">
            <div class="horizontal-placeholder"></div>

            <h3 class="margin-b-10">Participant :</h3>
            <div class="width-full">
                <table class="width-full">
                    <thead>
                        <tr>
                            <th class="bg-color-mg width-quarter">Nom</th>
                            <th class="bg-color-mg width-quarter">Prenom</th>
                            <th class="bg-color-mg width-quarter">Role</th>
                        </tr>
                    </thead>

                    <?php foreach (getActivityParticipants($bdd, $activityId) as $p): ?>
                        <tbody>
                            <tr>
                                <td class="bg-color-wh"><?= htmlspecialchars($p["nom"]) ?></td>
                                <td class="bg-color-wh"><?= htmlspecialchars($p["prenom"]) ?></td>
                                <td class="bg-color-wh"><?= htmlspecialchars($p["role"] ?? "Rôle non renseigné") ?></td>
                            </tr>
                        </tbody>
                    <?php endforeach; ?>
                </table>
            </div>

            <div class="horizontal-placeholder"></div>
        </section>
    </div>

    <div class="horizontal-placeholder"></div>

    <?php if ($modify) { ?>

        <div class="d-flex">
            <div class="vertical-placeholder"></div>

            <button class="link-2" type="submit" name="modifyActivity">Modifier</button>

            <div class="vertical-placeholder"></div>
        </div>
    <?php } ?>
</form>