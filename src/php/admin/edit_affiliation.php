<?php /** @var $bdd PDO*/

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use JetBrains\PhpStorm\NoReturn;

session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/check.php";

require_once "../utils/bdd_connect.php";
require_once "../utils/update_utils.php";
require_once "../utils/user_utils.php";
require_once "../utils/admin_utils.php";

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

$username = $_SESSION["username"];

$structure = null;
$targetUser = "";
$owner = false;
$has = [];
$hasNot = [];
$editionEnabled = false;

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
            $owner = isset($_POST["owner"]);
            if (!getUserAffiliations($bdd, $targetUser, $structure)) {
                addUserAffiliation($bdd, $username, $targetUser, $structure, $owner);
                getBack($targetUser);
            }
        }else if (isset($_POST["delete"])) {
            removeUserAffiliation($bdd, $username, $targetUser, $structure);
            getBack($targetUser);
        }else if (isset($_POST["edit"])) {
            $editionEnabled = true;
        }
        else if (isset($_POST["edit-confirm"])) {
            $editionEnabled = true;
        }
    }
}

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
$quota = 0; //TODO use a method to query affiliation quota getAffiliationQuota(idUser, idStructure)
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Édition de rattachement</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>
    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <nav  class="bg-color-lg d-flex flex-left flex-column">
                    <h2 class="txt-center">Navigation</h2>
                    <a class="link-1 txt-color-bk" href="./panel.php">Retour au panneau</a>
                    <a class="link-1 txt-color-bk" href="../personal_profile/view.php?viewing=<?=$targetUser?>">Retour à la fiche</a>
                </nav>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
                <!--Creation-->
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Ajouter un rattachement</h2>

                    <form class="max-width" method="post" action="edit_affiliation.php">
                        <div class="d-flex flex-center flex-column form-fields">
                            <input type="hidden" name="user" value="<?=$targetUser?>">

                            <div class="d-flex flex-center flex-row">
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

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label class="txt-center">
                                    Résponsable:
                                    <input type="checkbox" name="owner" <?=$owner?" selected" : ""?>>
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div>
                            <button type="submit" name="create" value="1">Ajouter</button>
                        </div>
                    </form>
                </article>

                <div class="horizontal-placeholder"></div>

                <!--Modification-->
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier un rattachement</h2>

                    <form class="max-width" method="post" action="edit_affiliation.php">
                        <div class="d-flex flex-center flex-column form-fields">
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
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="d-flex flex-center flex-column form-fields">
                            <label>
                                Date de fin
                                <input type="date" name="ending"<?=$disabledEdit?>>
                            </label>

                            <div class="vertical-placeholder"></div>

                            <label>
                                Quotité (%)
                                <input type="number" min="0" max="100" step="1" name="quota" value="<?=$quota?>"<?=$disabledEdit?>>
                            </label>

                            <div class="vertical-placeholder"></div>

                            <label class="txt-center">
                                Résponsable (<?=$owner?'Oui':'Non'?>):
                                <input type="checkbox" name="owner" <?=$owner?" selected" : ""?><?=$disabledEdit?>>
                            </label>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div>
                            <button type="submit" name="edit<?=$editionEnabled?'-confirm':''?>" value="1"><?=$editionEnabled?'Confirmer':'Modifier'?></button>
                        </div>
                    </form>
                </article>

                <div class="horizontal-placeholder"></div>

                <!--Deletion-->
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Retirer un rattachement</h2>

                    <form class="max-width" method="post" action="edit_affiliation.php">
                        <div class="d-flex flex-center flex-column form-fields">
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

                        <div>
                            <button type="submit" name="delete" value="1">Retirer</button>
                        </div>
                    </form>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>
