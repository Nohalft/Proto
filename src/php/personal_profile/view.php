<?php
require_once "./header.php";
/** @var $bdd PDO
 * @var $section string
 * @var $viewing string
 * @var $viewingGet string
 * @var $username string
 */

//Permissions
$notSelfProfile = $username != $viewing;
$canModifyRole = $notSelfProfile && hasPermission($bdd, $username, 202);
$canModifyInfo = $notSelfProfile && hasPermission($bdd, $username, 201);
$canModifyAny = $canModifyInfo || $canModifyRole;

$canChangeState = $notSelfProfile && hasPermission($bdd, $username, 102);

//Editability
$editingIdentity = $canModifyInfo && $section == "identity";
$editingContacts = $canModifyInfo && $section == "contacts";
$editingAccess  = ($canModifyInfo || $canModifyRole) && $section == "access";

$disabledIdentity = $editingIdentity ? "" : "disabled";
$disabledContacts = $editingContacts ? "" : "disabled";

$disabledRoles = $editingAccess && $canModifyRole ? "" : "disabled";
$disabledStatus = $editingAccess && $canModifyInfo ? "" : "disabled";

//Viewing User Data
$listRoles  = getAttributs($bdd, 'role');   // TODO: use getRoles($bdd) instead
$listStatus = getAttributs($bdd, 'statut'); // TODO: use getStatus($bdd) instead

$userRoles  = getUserRolesId($bdd, $viewing);
$userStatus = getUserStatusId($bdd, $viewing);
$quota = getUserQuota($bdd, $viewing);
$userStructures = getUserStructures($bdd, $viewing);//TODO: use getUserAffiliations($bdd, $viewing) instead


// Le nom, prénom, la date de naissance et les information professional
$personalProfile = prepareAndExecute($bdd, "SELECT nom, prenom, date_naissance, telephone, email_pro FROM fichepersonnel WHERE utilisateur = ?", [$viewing])->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <title><?=$notSelfProfile ? "Fiche de " . $viewing : "Votre fiche personnel" ?></title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <div class="horizontal-placeholder"></div>
        <div class="horizontal-placeholder"></div>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <?php include "./side_menu.php"; ?>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-left">Identité</h2>

                    <form method="post" action="<?=$editingIdentity?'update_section.php':'view.php'?>">
                        <div class="d-flex flex-center flex-row">
                            <input type="hidden" value="identity" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div>
                                <label>
                                    Nom
                                    <input class="bg-color-wh" type="text" name="last_name" value="<?=htmlspecialchars($personalProfile["nom"]??'')?>" <?=$disabledIdentity?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Prénom
                                    <input class="bg-color-wh" type="text" name="first_name" value="<?=htmlspecialchars($personalProfile["prenom"]??'')?>" <?=$disabledIdentity?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>


                            <div>
                                <label>
                                    Date de naissance
                                    <input class="bg-color-wh" type="date" name="birth_date" value="<?=htmlspecialchars($personalProfile["date_naissance"]??'')?>" <?=$disabledIdentity?>>
                                </label>
                            </div>
                        </div>
                        <div class="d-flex flex-center flex-row">
                            <?php if ($editingIdentity) {
                                echo "<button type='submit'>Confirmer</button><div class='vertical-placeholder'></div><button type='submit' name='cancel' value='1'>Annuler</button>";
                            }else if ($canModifyInfo) {
                                echo "<button type='submit' name='editing' value='1'>Modifier</button>";
                            } ?>
                        </div>

                        <div class="horizontal-placeholder"></div>
                    </form>
                </article>
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-left">Contacts</h2>

                    <form method="post" action="<?=$editingContacts?'update_section.php':'view.php'?>">
                        <div class="d-flex flex-center flex-row">
                            <input type="hidden" value="contacts" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div>
                                <label>
                                    Téléphone
                                    <input class="bg-color-wh" type="tel" name="tel" value="<?=htmlspecialchars($personalProfile["telephone"]??'')?>" <?=$disabledContacts?>>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    E-mail professionnel
                                    <input class="bg-color-wh" type="email" name="email" value="<?=htmlspecialchars($personalProfile["email_pro"]??'')?>" disabled>
                                </label>
                            </div>
                        </div>

                        <div class="d-flex flex-center flex-row">
                            <?php if ($editingContacts) {
                                echo "<button type='submit'>Confirmer</button><div class='vertical-placeholder'></div><button type='submit' name='cancel' value='1'>Annuler</button>";
                            }else if ($canModifyInfo) {
                                echo "<button type='submit' name='editing' value='1'>Modifier</button>";
                            } ?>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-left">Accès</h2>


                    <form id="access" method="post" action="<?=$editingAccess?'update_section.php':'view.php#access'?>">
                        <input type="hidden" value="access" name="section">
                        <input type="hidden" value="<?=$viewing?>" name="viewing">
                        <input type="hidden" value="access" name="hash">

                        <div class="d-flex flex-center flex-row">
                            <div>
                                <label>
                                    Rôles
                                    <select class="bg-color-wh" name="role[]" multiple <?=count($userRoles)<=1?$disabledRoles:""?> size='1'>
                                        <?php
                                        foreach ($listRoles as $r) {
                                            echo "<option value='" . $r["idattribut"] . "'" . ( in_array($r["idattribut"], $userRoles, true) ? " selected":"") . " " . $disabledRoles . ">" . htmlspecialchars($r["nom"]) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Statut
                                    <select class="bg-color-wh" name="statut" <?=$disabledStatus?>>

                                        <?php
                                        if (!$userStatus) echo "<option value=''>--Sélectionner un statut--</option>";
                                        foreach ($listStatus as $s) {
                                            echo "<option value='" . $s["idattribut"] . "'" . ($s["idattribut"] == $userStatus ? " selected":"") . ">" . htmlspecialchars($s["nom"]) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>
                        </div>

                        <div class="d-flex flex-center flex-row">
                            <div>
                                <label>
                                    Rattachements
                                    <select class="bg-color-wh" multiple <?=count($userStructures)<=1?"disabled":""?> size='1'>
                                        <?php
                                        foreach ($userStructures as $s) {
                                            echo "<option selected disabled>" . htmlspecialchars($s["name"]) . ($s["owner"] ? " (Responsable)":"") . "</option>";
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Quotité (%)
                                    <input type="number" min="0" max="100" step="1" name="quota" value="<?=$quota?>" <?=$disabledStatus?>>
                                </label>
                            </div>
                        </div>

                        <div class="d-flex flex-center flex-row">
                            <?php if ($editingAccess) {
                                echo "<button type='submit'>Confirmer</button><div class='vertical-placeholder'></div><button type='submit' name='cancel' value='1'>Annuler</button>";
                            }else if ($canModifyAny) {
                                echo "<button type='submit' name='editing' value='1'>Modifier</button>";
                            } ?>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>
                <?php if ($canChangeState) require "./admin_section.php"?>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>
