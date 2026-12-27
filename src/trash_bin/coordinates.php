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

$editingContacts = $section && $canModify == "contacts";
$editingAddress = $section && $canModify == "address";
$disabledContacts = $editingContacts ? "" : "disabled";
$disabledAddress = $editingAddress ? "" : "disabled";

//Viewing User Data
//["email_perso"=>"a", "telephone"=>"b", "email_pro"=>"c", "adresse_rue"=>"d", "adresse_complement"=>"e", "code_postal"=>"f", "ville"=>"g", "pays"=>"h"]
$personalProfile = prepareAndExecute($bdd, "SELECT email_perso, telephone, email_pro, adresse_rue, adresse_complement, code_postal, ville, pays FROM fichepersonnel WHERE utilisateur = ?", [$viewing])->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Coordonnées</title>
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
                    <h2 class="txt-left">Contacts</h2>

                    <form method="post" action="<?=$editingContacts?'update_section.php':'coordinates.php'?>">
                        <div class="d-flex flex-center flex-row">
                            <input type="hidden" value="contacts" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div>
                                <label>
                                    E-mail personnelle
                                    <input class="bg-color-wh" type="email" name="email_perso" value="<?=hsc($personalProfile["email_perso"]??'')?>" <?=$disabledContacts?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Téléphone
                                    <input class="bg-color-wh" type="tel" name="tel" value="<?=hsc($personalProfile["telephone"]??'')?>" <?=$disabledContacts?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    E-mail professionnel
                                    <input class="bg-color-wh" type="email" name="email" value="<?=hsc($personalProfile["email_pro"]??'')?>" <?=$disabledContacts?>>
                                </label>
                            </div>
                        </div>

                        <div>
                            <?php if ($editingContacts) {
                                echo "<button type='submit'>Confirmer</button>";
                            }else if ($canModify) {
                                echo "<input type='hidden' value='1' name='editing'>";
                                echo "<button type='submit'>Modifier</button>";
                            } ?></div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-left">Adresse fixe valide</h2>

                    <form method="post" action="<?=$editingAddress?'update_section.php':'coordinates.php'?>">
                        <div class="d-flex flex-center flex-row">
                            <input type="hidden" value="address" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div>
                                <label>
                                    Adresse
                                    <input class="bg-color-wh" type="text" name="address" value="<?=hsc($personalProfile["adresse_rue"]??'')?>" <?=$disabledAddress?>>
                                </label>

                                <label>
                                    Complément
                                    <input class="bg-color-wh" type="text" name="address_details" value="<?=hsc($personalProfile["adresse_complement"]??'')?>" <?=$disabledAddress?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Pays
                                    <input class="bg-color-wh" type="text" name="country" value="<?=hsc($personalProfile["pays"]??'')?>" <?=$disabledAddress?>>
                                </label>

                                <label>
                                    Code postal
                                    <input class="bg-color-wh" type="text" name="postal_code" value="<?=hsc($personalProfile["code_postal"]??'')?>" <?=$disabledAddress?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Commune
                                    <input class="bg-color-wh" type="text" name="town" value="<?=hsc($personalProfile["ville"]??'')?>" <?=$disabledAddress?>><br><br><br><br>
                                </label>

                                <div class="horizontal-placeholder"></div>
                                <div class="horizontal-placeholder"></div>
                                <div class="horizontal-placeholder"></div>
                            </div>
                        </div>

                        <div>
                            <?php if ($editingAddress) {
                                echo "<button type='submit'>Confirmer</button>";
                            }else if ($canModify) {
                                echo "<input type='hidden' value='1' name='editing'>";
                                echo "<button type='submit'>Modifier</button>";
                            } ?>
                        </div>
                        <div class="horizontal-placeholder"></div>
                    </form>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <div class="horizontal-placeholder"></div>

        <footer class="bg-color-bu"></footer>
    </body>
</html>