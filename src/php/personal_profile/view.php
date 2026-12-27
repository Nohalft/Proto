<?php
// ==================================================================================
// This is a template for regular a page file.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";
require_once "./header.php";
require_once "../utils/personal_profile_utils.php";
// ==================================================================================
/** @var $bdd PDO
 * @var $section string
 * @var $viewing string
 * @var $viewingGet string
 * @var $username string
 */

//Permissions
$notSelfProfile= $username != $viewing;
$canModifyRole = $notSelfProfile && hasPermission($bdd, $username, 202);
$canModifyInfo = $notSelfProfile && hasPermission($bdd, $username, 201);
$canModifyAny  = $canModifyInfo || $canModifyRole;
$canChangeState= $notSelfProfile && hasPermission($bdd, $username, 102);

//Editability
$editingIdentity = $canModifyInfo && $section == "identity";
$editingContacts = $canModifyInfo && $section == "contacts";
$editingAccess   = ($canModifyInfo || $canModifyRole) && $section == "access";

$disabledIdentity= $editingIdentity ? "" : "disabled";
$disabledContacts= $editingContacts ? "" : "disabled";
$disabledRoles   = $editingAccess && $canModifyRole ? "" : "disabled";
$disabledStatus  = $editingAccess && $canModifyInfo ? "" : "disabled";

//Viewing User Data
$listRoles = getRoles($bdd);
$listStatus= getStatus($bdd);
$userRoles = getUserRolesId($bdd, $viewing);
$userStatus= getUserStatusId($bdd, $viewing);
$quota     = getUserQuota($bdd, $viewing);
$userStructures = getUserAffiliations($bdd, $viewing, includeName: true);


// Le nom, prénom, la date de naissance et les information professional
$personalProfile = getUserProfile($bdd, $viewing);
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title><?=$notSelfProfile ? "Fiche de " . $viewing : "Votre fiche personnel" ?></title>
        <?php include "../utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include "../utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Fiche personnel</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <?php include "./side_menu.php"; ?>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-left">Identité</h2>

                    <form class="width-full" method="post" action="<?=$editingIdentity?'update_section.php':'view.php'?>">
                        <div class="flex-main-column form-fields">
                            <input type="hidden" value="identity" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div class="flex-main-row">
                                <label>
                                    Nom
                                    <input class="bg-color-wh" type="text" name="last_name" value="<?=htmlspecialchars($personalProfile["nom"]??'')?>" <?=$disabledIdentity?>>
                                </label>

                                <div class="vertical-placeholder"></div>

                                <label>
                                    Prénom
                                    <input class="bg-color-wh" type="text" name="first_name" value="<?=htmlspecialchars($personalProfile["prenom"]??'')?>" <?=$disabledIdentity?>>
                                </label>

                                <div class="vertical-placeholder"></div>

                                <label>
                                    Date de naissance
                                    <input class="bg-color-wh" type="date" name="birth_date" value="<?=htmlspecialchars($personalProfile["date_naissance"]??'')?>" <?=$disabledIdentity?>>
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="flex-main-row">
                            <?php if ($editingIdentity) { ?>
                                <button type='submit'>Confirmer</button>

                                <div class='vertical-placeholder'></div>

                                <button type='submit' name='cancel' value='1'>Annuler</button>
                            <?php }else if ($canModifyInfo) { ?>
                                <button type='submit' name='editing' value='1'>Modifier</button>
                            <?php  } ?>
                        </div>

                        <div class="horizontal-placeholder"></div>
                    </form>
                </article>

                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-left">Contacts</h2>

                    <form class="width-full" method="post" action="<?=$editingContacts?'update_section.php':'view.php'?>">
                        <div class="flex-main-column form-fields">
                            <input type="hidden" value="contacts" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">

                            <div class="flex-main-row">
                                <label>
                                    Téléphone
                                    <input class="bg-color-wh" type="tel" name="tel" value="<?=htmlspecialchars($personalProfile["telephone"]??'')?>" <?=$disabledContacts?>>
                                </label>

                                <div class="vertical-placeholder"></div>

                                <label>
                                    E-mail professionnel
                                    <input class="bg-color-wh" type="email" name="email" value="<?=htmlspecialchars($personalProfile["email_pro"]??'')?>" disabled>
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="flex-main-row">
                            <?php if ($editingContacts) { ?>
                                <button type='submit'>Confirmer</button>

                                <div class='vertical-placeholder'></div>

                                <button type='submit' name='cancel' value='1'>Annuler</button>
                            <?php } else if ($canModifyInfo) { ?>
                                <button type='submit' name='editing' value='1'>Modifier</button>
                            <?php } ?>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-left">Accès</h2>

                    <form class="width-full" id="access" method="post" action="<?=$editingAccess?'update_section.php':'view.php#access'?>">
                        <div class="flex-main-column form-fields">
                            <input type="hidden" value="access" name="section">
                            <input type="hidden" value="<?=$viewing?>" name="viewing">
                            <input type="hidden" value="access" name="hash">

                            <div class="flex-main-row">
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

                                <div class="vertical-placeholder"></div>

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

                            <div class="flex-main-row">
                                <label>
                                    Rattachements
                                    <select class="bg-color-wh" multiple <?=count($userStructures)<=1?"disabled":""?> size='1'>
                                        <?php
                                        foreach ($userStructures as $s) {
                                            echo "<option selected disabled>" . htmlspecialchars($s["nom"]) . ($s["estresponsable"] ? " (Responsable)":"") . "</option>";
                                        }
                                        ?>
                                    </select>
                                </label>

                                <div class="vertical-placeholder"></div>

                                <label>
                                    Quotité (%)
                                    <input type="number" min="0" max="100" step="1" name="quota" value="<?=$quota?>" <?=$disabledStatus?>>
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="flex-main-row">
                            <?php if ($editingAccess) { ?>
                                <button type='submit'>Confirmer</button>
                                <div class='vertical-placeholder'></div>
                                <button type='submit' name='cancel' value='1'>Annuler</button>
                            <?php } elseif ($canModifyAny) { ?>
                                <button type='submit' name='editing' value='1'>Modifier</button>
                            <?php } ?>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>
                <?php if ($canChangeState) require "./admin_section.php" ?>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/shortcut/footer.php"; ?>
    </body>
</html>
