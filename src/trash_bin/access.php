<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
require_once "./header.php";
/** @var $bdd PDO
* @var $section string
* @var $viewing string
* @var $viewingGet string
* @var $setCanModify bool
* @var $username string
*/

$canModify = false;
if ($setCanModify) {
    $canModify = $username != $viewing && hasPermission($bdd, $username, 202);
}

$editingAccess  = $section && $canModify == "access";
$disabledAccess = $editingAccess ? "" : "disabled";

$listRoles  = getAttributs($bdd, 'role');
$listStatus = getAttributs($bdd, 'statut');

//Viewing User Data
$userRoles  = getUserRolesId($bdd, $viewing);
$userStatus = getUserStatus($bdd, $viewing);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Accès</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="../css/main_style/main.css">
    <link rel="stylesheet" type="text/css" href="../css/main_style/class.css">
    <link rel="stylesheet" type="text/css" href="../css/main_style/id.css">
</head>

<body class="bg-color-wh d-flex flex-1 flex-column">
<header class="bg-color-bu d-flex">
    <div class="placeholder d-flex flex-1 flex-center"></div>

    <div class="d-flex flex-1">
        <a href="../php/index.php"><img src="../img/Logo_UPHF.png" alt="Logo UPHF" id="logo"></a>
    </div>

    <div class="d-flex flex-1 flex-right">
        <a class="link-1 txt-color-bk" href="../php/profile.php">Profil</a>
    </div>
</header>

<div class="horizontal-placeholder"></div>
<div class="horizontal-placeholder"></div>

<section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">

    <?php include "./side_menu.php"; ?>

    <div class="vertical-placeholder"></div>

    <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
        <article class="bg-color-lg d-flex flex-center flex-column sub-display">
            <h2 class="txt-left">Accès</h2>

            <div>
                <form method="post" action="<?=$editingAccess?'update_section.php':'access.php'?>">
                    <input type="hidden" value="access" name="section">
                    <input type="hidden" value="<?=$viewing?>" name="viewing">

                    <label>
                        Rôles
                        <select class="bg-color-wh" name="role[]" multiple <?=count($userRoles)<=1?$disabledAccess:""?>size='1'>
                            <?php
                            foreach ($listRoles as $r) {
                                echo "<option value='" . $r["idattribut"] . "'" . ( in_array($r["idattribut"], $userRoles, true) ? " selected":"") . " " . $disabledAccess . ">" . hsc($r["nom"]) . "</option>";
                            }
                            ?>
                        </select>
                    </label>

                    <div class="horizontal-placeholder"></div>
                    <div class="horizontal-placeholder"></div>

                    <label>
                        Statut
                        <select class="bg-color-wh" name="statut" <?=$disabledAccess?>>
                            <?php
                            foreach ($listStatus as $s) {
                                echo "<option value='" . $s["idattribut"] . "'" . ($s["idattribut"] == $userStatus ? " selected":"") . ">" . hsc($s["nom"]) . "</option>";
                            }
                            ?>
                        </select>
                    </label>

                    <?php if ($editingAccess) {
                        echo "<button type='submit'>Confirmer</button>";
                    }else if ($canModify) {
                        echo "<input type='hidden' value='1' name='editing'>";
                        echo "<button type='submit'>Modifier</button>";
                    } ?>
                </form>
            </div>

            <div class="horizontal-placeholder"></div>
        </article>
    </section>

    <div class="vertical-placeholder"></div>
</section>

<div class="horizontal-placeholder"></div>

<footer class="bg-color-bu"></footer>
</body>
</html>