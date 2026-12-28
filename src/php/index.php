<?php
// ==================================================================================
// Home page
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "./";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ==================================================================================
/** @var $bdd PDO */

$connected = isset($_SESSION['username']);

// Campagnes de saisie ouvertes, affichées aux personnels qui déclarent des activités
$liste_campagnes = [];
$nb_invitations  = 0;     // Participations en attente d'une réponse de l'utilisateur
if ($connected) {
    require_once $_PHP . "utils/bdd_connect.php";
    require_once $_PHP . "utils/user_utils.php";
    require_once $_PHP . "utils/campaign_utils.php";
    require_once $_PHP . "utils/invitation_utils.php";

    if (in_array("PE", getUserRolesId($bdd, $_SESSION["username"]))) {
        $liste_campagnes = getOpenCampaigns($bdd);
    }
    $nb_invitations = count(getActivityInvitations($bdd, $_SESSION["username"]))
                    + count(getPublicationInvitations($bdd, $_SESSION["username"]));
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Gestion scientifique</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include  $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Gestion scientifique</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>
                <?=
                $connected ? "<a class='link-1' href='profile.php'>Profil</a>
                              <a class='link-1' href='./auth/logout.php'>Se déconnecter</a>"
                           : "<a class='link-1' href='auth/login.php'>Se connecter</a>"
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <section class="bg-color-lg flex-main-column sub-display">
                    <?=
                    $connected ? "<p>Connecté en tant que " . htmlspecialchars($_SESSION["username"]) . "</p>" : "<p>Connectez-vous</p>"
                    ?>
                </section>

                <?php if ($nb_invitations > 0) { ?>
                    <section class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center">Invitations en attente</h2>

                        <p class="mp-0"><?= $nb_invitations ?> participation(s) à confirmer.</p>

                        <a class="link-1 txt-center" href="activity/invitations.php">Répondre</a>
                    </section>
                <?php } ?>

                <?php if (count($liste_campagnes) > 0) { ?>
                    <section class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center">Campagne de saisie en cours</h2>

                        <?php foreach ($liste_campagnes as $campagne) { ?>
                            <p class="mp-0">
                                Déclarez vos activités du <?= date("d/m/Y", strtotime($campagne["periode_debut"])) ?>
                                au <?= date("d/m/Y", strtotime($campagne["periode_fin"])) ?>
                                jusqu'au <b><?= date("d/m/Y", strtotime($campagne["date_cloture"])) ?></b> inclus.
                            </p>
                        <?php } ?>

                        <a class="link-1 txt-center" href="activity/declare_activity.php">Déclarer une activité</a>
                    </section>
                <?php } ?><br>

                <section class="d-flex flex-1">
                    <img class="img-display" src="../img/Image_Accueil.png" alt="Logo de l'UPHF">
                </section>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
