<?php
// ==================================================================================
// Home page
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "./";

session_start();
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/campaign_utils.php";
require_once $_PHP . "utils/invitation_utils.php";
require_once $_PHP . "utils/reminder_utils.php";
// ==================================================================================
/** @var $bdd PDO */

$username= $_SESSION["username"];
$isAdmin = false;

if (hasPermission($bdd, $username, 101)) {
    $isAdmin = true;
}

// Campagnes de saisie ouvertes, affichées aux personnels qui déclarent des activités
$liste_campagnes = [];
$nb_invitations  = 0;     // Participations en attente d'une réponse de l'utilisateur
$rappels_absents = [];    // Rappels que l'utilisateur n'a pas encore paramétrés
// ==================================================================================

if (in_array("PE", getUserRolesId($bdd, $username))) {
    $liste_campagnes = getOpenCampaigns($bdd);

    $rappels = getReminderSettings($bdd, $username);
    if ($rappels["frequence"] === null) {
        $rappels_absents[] = "une fréquence de rappel, pour penser à saisir vos activités";
    }
    if ($rappels["absence"] === null) {
        $rappels_absents[] = "une durée maximum sans saisie";
    }
    if (count(getUserDeadlines($bdd, $username)) == 0) {
        $rappels_absents[] = "une échéance et sa date de rappel";
    }
}
$nb_invitations = count(getActivityInvitations($bdd, $username)) + count(getPublicationInvitations($bdd, $username));
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Profile</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <header class="bg-color-bu flex-main-row">
            <div class="d-flex flex-left width-quarter padding-10"></div>

            <div class="d-flex flex-center width-half">
                <a href="index.php"><img src="../img/Logo_UPHF.png" alt="Logo UPHF" id="logo"></a>
            </div>

            <div class="d-flex flex-right width-quarter padding-10">
                <a class="link-1" href="./auth/model/logout.php">Se déconnecter</a>
            </div>
        </header>

        <h1 class="txt-center">Profil</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="personal_profile/view.php">Fiche personnel</a>
                <a class="link-1" href="activity/invitations.php" >Invitations</a>
                <a class="link-1" href="activity/reminders.php">Rappels</a>
                <a class="link-1" href="activity/research_activity.php">Activités</a>
                <a class="link-1" href="activity/catalog.php">Catalogue</a>
                <?php if ($isAdmin) { ?>
                    <a class="link-1" href="admin/panel.php">Panneau administratif</a>
                <?php } ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <section class="bg-color-lg flex-main-column sub-display">
                    <?php if (count($liste_campagnes) > 0) { ?>
                        <h2 class="txt-center">Campagne de saisie en cours</h2>

                        <?php foreach ($liste_campagnes as $campagne) { ?>
                            <p class="mp-0">
                                Déclarez vos activités du <?= date("d/m/Y", strtotime($campagne["periode_debut"])) ?>
                                au <?= date("d/m/Y", strtotime($campagne["periode_fin"])) ?>
                                jusqu'au <b><?= date("d/m/Y", strtotime($campagne["date_cloture"])) ?></b> inclus.
                            </p>
                        <?php } ?>

                        <a class="link-1 txt-center" href="activity/declare_activity.php">Déclarer une activité</a>
                    <?php } else { ?>
                        <h2 class="txt-center">Aucune campagne de saisie en cours</h2>
                    <?php } ?>
                </section>

                <section class="bg-color-lg flex-main-column sub-display">
                    <?php if ($nb_invitations > 0) { ?>
                        <h2 class="txt-center">Invitations en attente</h2>

                        <p class="mp-0"><?= $nb_invitations ?> participation(s) à confirmer.</p>

                        <a class="link-1 txt-center" href="activity/invitations.php">Répondre</a>
                    <?php } else { ?>
                        <h2 class="txt-center">Aucune invitations en attente</h2>
                    <?php } ?>
                </section>

                <?php if (count($rappels_absents) > 0) { ?>
                    <section class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center">Recevoir des rappels par mail</h2>

                        <p class="mp-0">Vous pouvez paramétrer :</p>

                        <ul>
                            <?php foreach ($rappels_absents as $rappel) { ?>
                                <li><?= $rappel ?></li>
                            <?php } ?>
                        </ul>

                        <a class="link-1 txt-center" href="activity/reminders.php">Paramétrer</a>
                    </section>
                <?php } ?>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
