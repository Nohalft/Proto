<?php
// ==================================================================================
// Page dedicated to affiliations editions.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/update_utils.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/admin_utils.php";
// ==================================================================================

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use JetBrains\PhpStorm\NoReturn;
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

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// Placeholders
$has    = [];
$hasNot = [];
$eQuota = 0;
$eEnding= null;
$eOwner = false;
$structure = null;
$targetUser= "";
$editionEnabled = false;
// ==================================================================================

#[NoReturn]
function getBack(string $viewing = ""):void
{
    header("Location: ../personal_profile/view.php" . ($viewing ? "?viewing=".$viewing : ""));
    exit;
}

function validate(PDO $bdd, string $username, string $targetUser): void
{
    if (!$targetUser) {
        getBack();
    }else if ($username == $targetUser || !hasPermission($bdd, $username, 201)) {
        getBack($targetUser);
    }
}
// ==================================================================================

if (($_SERVER["REQUEST_METHOD"]??"") == "GET") {
    $targetUser = $_GET["user"]??"";
    validate($bdd, $username, $targetUser);
}
else if (($_SERVER["REQUEST_METHOD"]??"") == "POST") {
    $targetUser = $_POST["user"]??"";
    validate($bdd, $username, $targetUser);
    $structure = $_POST["structure"]??"";

    //Ewan le foufou

    if ($structure) {
        if (isset($_POST["create"])) {
            $eOwner = isset($_POST["owner"]);
            if (!getUserAffiliations($bdd, $targetUser, $structure)) {
                addUserAffiliation($bdd, $username, $targetUser, $structure, $eOwner);
                getBack($targetUser);
            }
        }else if (isset($_POST["delete"])) {
            removeUserAffiliation($bdd, $username, $targetUser, $structure);
            getBack($targetUser);
        }else if (isset($_POST["edit"])) {
            $editionEnabled = true;
            $affiliation = getUserAffiliations($bdd, $targetUser, $structure);
            $eEnding = $affiliation["date_fin"]??null;
            $eOwner = $affiliation["estresponsable"]??false;
            $eQuota = $affiliation["quotite"]??0;
        }
        else if (isset($_POST["edit-confirm"])) {
            $eEnding = $_POST["ending"]??null;
            $eOwner = $_POST["owner"]??false;
            $eQuota = $_POST["quota"]??0;
            echo "E:" . $eEnding . " O:" . $eOwner . " Q:" . $eQuota;
            trigger_error("Chehhh", E_USER_ERROR);
            updateUserAffiliation($bdd, $username, $targetUser, $structure, $eEnding, $eQuota, $eOwner);
            /*$affiliation = getUserAffiliations($bdd, $targetUser, $structure);
            if ($eQuota != $affiliation["quotite"] || $eOwner != $affiliation["estresponsable"] || $eEnding != $affiliation["date_fin"]) {
                trigger_error("Chehhh", E_USER_ERROR);

            }*/
        }
    }
}
// ==================================================================================

// Liste des structures
$structures = getActiveStructures($bdd);
$userAffIds = array_flip(array_column(getUserAffiliations($bdd, $targetUser), "structure"));

foreach ($structures as $row) {
    $item = ["id"=>$row["idstructure"], "name"=>$row["nom"]];
    if (isset($userAffIds[$row["idstructure"]])) {
        $has[] = $item;
    }else $hasNot[] = $item;
}

$disabledEdit = $editionEnabled ? "" : " disabled";
// ==================================================================================
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Édition de rattachement</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="./panel.php">Retour au panneau</a>
                <a class="link-1" href="../personal_profile/view.php?viewing=<?=$targetUser?>">Retour à la fiche</a>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <!--Creation-->
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Ajouter un rattachement</h2>

                    <form class="width-full" method="post" action="edit_affiliation.php">
                        <div class="flex-main-column form-fields">
                            <input type="hidden" name="user" value="<?=$targetUser?>">

                            <div>
                                <label>
                                    Structure
                                    <select name="structure">
                                        <?php
                                        foreach ($hasNot as $s) {
                                            echo "<option value='" . $s["id"] . "'" . ($s["id"] == $structure ? " selected":"") . ">" . htmlspecialchars($s["name"]) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>

                            <div>
                                <label class="txt-center">
                                    Résponsable:
                                    <input type="checkbox" name="owner" <?=$eOwner?" selected" : ""?>>
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" name="create" value="1">Ajouter</button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>
                </article>

                <div class="horizontal-placeholder"></div>

                <!--Modification-->
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Modifier un rattachement</h2>

                    <form class="width-full" method="post" action="edit_affiliation.php">
                        <div class="flex-main-column form-fields">
                            <input type="hidden" name="user" value="<?=$targetUser?>">

                            <div>
                                <label>
                                    Structure
                                    <select name="structure"<?=$editionEnabled?" disabled":""?>>
                                        <?php
                                        foreach ($has as $s) {
                                            echo "<option value='" . $s["id"] . "'" . ($s["id"] == $structure ? " selected":"") . ">" . htmlspecialchars($s["name"]) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>

                            <div class="horizontal-placeholder"></div>

                            <label>
                                Date de fin
                                <input type="date" name="ending"<?=$disabledEdit?> value="<?=$eEnding?>">
                            </label>

                            <div class="vertical-placeholder"></div>

                            <label>
                                Quotité (%)
                                <input type="number" min="0" max="100" step="1" name="quota" value="<?=$eQuota?>"<?=$disabledEdit?>>
                            </label>

                            <label class="txt-center">
                                Résponsable (<?=$eOwner?'Oui':'Non'?>):
                                <input type="checkbox" name="owner" <?=$eOwner?" selected" : ""?><?=$disabledEdit?>>
                            </label>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit" name="edit<?=$editionEnabled?'-confirm':''?>" value="1"><?=$editionEnabled?'Confirmer':'Modifier'?></button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>
                </article>

                <div class="horizontal-placeholder"></div>

                <!--Deletion-->
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Retirer un rattachement</h2>

                    <form class="width-full" method="post" action="edit_affiliation.php">
                        <div class="flex-main-column form-fields">
                            <input type="hidden" name="user" value="<?=$targetUser?>">

                            <div>
                                <label>
                                    Structure
                                    <select name="structure">
                                        <?php
                                        foreach ($has as $s) {
                                            echo "<option value='" . $s["id"] . "'" . ($s["id"] == $structure ? " selected":"") . ">" . htmlspecialchars($s["name"]) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit" name="delete" value="1">Retirer</button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
