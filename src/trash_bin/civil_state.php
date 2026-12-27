<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
require_once "./header.php";
/* @var $bdd PDO*/
/* @var $section string*/
/* @var $viewing string*//* @var $viewingGet string*/
/* @var $setCanModify bool*/
/* @var $username string*/

$canModify = false;
if ($setCanModify) {
    $canModify = $username != $viewing && hasPermission($bdd, $username, 201);
}

$editingIdentity = $section && $canModify == "identity";
$editingBirth = $section && $canModify == "birth";
$disabledIdentity = $editingIdentity ? "" : "disabled";
$disabledBirth = $editingBirth ? "" : "disabled";

//Viewing User Data
//["nom"=>"a", "prenom"=>"b", "date_naissance"=>"2006-10-30", "ville_naissance"=>"c", "pays_naissance"=>"d", "nationalite"=>"e"]
$personalProfile = prepareAndExecute($bdd, "SELECT nom, prenom, date_naissance, ville_naissance, pays_naissance, nationalite FROM fichepersonnel WHERE utilisateur = ?", [$viewing])->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>État civil</title>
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
                    <h2 class="txt-left">Identité</h2>

                    <form method="post" action="<?=$editingIdentity?'update_section.php':'civil_state.php'?>">
                        <div class="d-flex flex-center flex-row">
                            <input type="hidden" value="identity" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div>
                                <label>
                                    Nom
                                    <input class="bg-color-wh" type="text" name="last_name" value="<?=hsc($personalProfile["nom"]??'')?>" <?=$disabledIdentity?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Prénom
                                    <input class="bg-color-wh" type="text" name="name" value="<?=hsc($personalProfile["prenom"]??'')?>" <?=$disabledIdentity?>>
                                </label>
                            </div>
                        </div>

                        <div>
                            <?php if ($editingIdentity) {
                                echo "<button type='submit'>Confirmer</button>";
                            }else if ($canModify) {
                                echo "<input type='hidden' value='1' name='editing'>";
                                echo "<button type='submit'>Modifier</button>";
                            } ?>
                        </div>

                        <div class="horizontal-placeholder"></div>
                    </form>
                </article>

                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-left">Naissance</h2>

                    <form method="post" action="<?=$editingBirth?'update_section.php':'civil_state.php'?>">
                        <div class="d-flex flex-center flex-row">
                            <input type="hidden" value="birth" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div>
                                <label>
                                    Date
                                    <input class="bg-color-wh" type="date" name="birth_date" value="<?=hsc($personalProfile["date_naissance"]??'')?>" <?=$disabledBirth?>>
                                </label>

                                <label>
                                    Commune
                                    <input class="bg-color-wh" type="text" name="birth_town" value="<?=hsc($personalProfile["ville_naissance"]??'')?>" <?=$disabledBirth?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Pays
                                    <input class="bg-color-wh" type="text" name="birth_country" value="<?=hsc($personalProfile["pays_naissance"]??'')?>" <?=$disabledBirth?>>
                                </label>

                                <label>
                                    Nationalité
                                    <input class="bg-color-wh" type="text" name="nationality" value="<?=hsc($personalProfile["nationalite"]??'')?>" <?=$disabledBirth?>>
                                </label>
                            </div>
                        </div>

                        <div>
                            <?php if ($editingBirth) {
                                echo "<button type='submit'>Confirmer</button>";
                            }else if ($canModify) {
                                echo "<input type='hidden' value='1' name='editing'>";
                                echo "<button type='submit'>Modifier</button>";
                            } ?>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <div class="horizontal-placeholder"></div>

        <footer class="bg-color-bu"></footer>
    </body>
</html>
