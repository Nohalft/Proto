<?php
// ==================================================================================
// Page for the creation of a campaign (campagne de saisie).
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/campaign_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

if (!hasPermission($bdd, $_SESSION["username"], 302)) {
    header("Location: ../index.php");
    exit;
}

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // La campagne a été créée
$state_error   = -1;    // Erreur de la base de données
$page_state    = $state_default;

// Advanced page state
$state_EmptyInputFormat= -2;    // Une date est manquante ou invalide
$state_InvalidPeriod   = -3;    // La période de référence se termine avant son début
$state_InvalidClosing  = -4;    // La clôture est avant l'ouverture

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// Placeholders
$periode_debut  = "";
$periode_fin    = "";
$date_ouverture = "";
$date_cloture   = "";

// ---------------------------------------------------------------------
// 1. Traitement du formulaire
// ---------------------------------------------------------------------
if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["creer_campagne"])) {
    $periode_debut  = trim($_POST["periode_debut"]  ?? "");
    $periode_fin    = trim($_POST["periode_fin"]    ?? "");
    $date_ouverture = trim($_POST["date_ouverture"] ?? "");
    $date_cloture   = trim($_POST["date_cloture"]   ?? "");

    // Les dates sont au format AAAA-MM-JJ : on peut les comparer comme du texte
    if (!isValidDate($periode_debut) || !isValidDate($periode_fin) || !isValidDate($date_ouverture) || !isValidDate($date_cloture)) {
        $page_state = $state_EmptyInputFormat;
    } elseif ($periode_fin < $periode_debut) {
        $page_state = $state_InvalidPeriod;
    } elseif ($date_cloture < $date_ouverture) {
        $page_state = $state_InvalidClosing;
    } else {
        try {
            addCampaign($bdd, $username, $periode_debut, $periode_fin, $date_ouverture, $date_cloture);

            // La page est rechargée pour ne pas créer la campagne deux fois si on l'actualise
            $_SESSION["campaign_created"] = true;
            header("Location: " . $_SERVER["PHP_SELF"]);
            exit;
        }
        catch (PDOException $e) {
            error_log($e->getMessage());
            $page_state = $state_error;
        }
    }
} elseif (isset($_SESSION["campaign_created"])) {
    unset($_SESSION["campaign_created"]);
    $page_state = $state_success;
}

// ---------------------------------------------------------------------
// 2. Liste des campagnes
// ---------------------------------------------------------------------
$liste_campagnes = getCampaigns($bdd);
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Créer une campagne de saisie</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Campagnes de saisie</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="panel.php">Retour au panneau</a>

                <h2 class="txt-center">Informations</h2>

                <?php
                if ($page_state == $state_success) {
                    echo "<p class='mp-0'>Campagne créée ! Elle sera visible par les personnels à partir de sa date d'ouverture.</p>";
                } elseif ($page_state == $state_EmptyInputFormat) {
                    echo "<p class='mp-0'>Veuillez renseigner les quatre dates.</p>";
                } elseif ($page_state == $state_InvalidPeriod) {
                    echo "<p class='mp-0'>La fin de la période de référence doit être après son début.</p>";
                } elseif ($page_state == $state_InvalidClosing) {
                    echo "<p class='mp-0'>La date de clôture doit être après la date d'ouverture.</p>";
                } elseif ($page_state == $state_error) {
                    echo "<p class='mp-0'>Erreur de la base de données : la campagne n'a pas été créée.</p>";
                }
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Créer une campagne</h2>

                    <form class="width-full" action="create_campaign.php" method="post">
                        <div class="flex-main-column form-fields">
                            <h3 class="mp-0">Période de référence (activités concernées)</h3>

                            <div class="flex-main-row">
                                <label>
                                    Du :
                                    <input type="date" name="periode_debut" required value="<?= htmlspecialchars($periode_debut) ?>">
                                </label>

                                <div class="vertical-placeholder"></div>

                                <label>
                                    Au :
                                    <input type="date" name="periode_fin" required value="<?= htmlspecialchars($periode_fin) ?>">
                                </label>
                            </div>

                            <div class="horizontal-placeholder"></div>

                            <h3 class="mp-0">Dates de la campagne (saisie possible)</h3>

                            <div class="flex-main-row">
                                <label>
                                    Ouverture :
                                    <input type="date" name="date_ouverture" required value="<?= htmlspecialchars($date_ouverture) ?>">
                                </label>

                                <div class="vertical-placeholder"></div>

                                <label>
                                    Clôture (dernier jour inclus) :
                                    <input type="date" name="date_cloture" required value="<?= htmlspecialchars($date_cloture) ?>">
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit" name="creer_campagne">Créer la campagne</button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Campagnes existantes</h2>

                    <?php if (count($liste_campagnes) == 0) { ?>
                        <p class="txt-center">Aucune campagne n'a encore été créée.</p>
                    <?php } else { ?>
                        <table class="width-full">
                            <thead>
                                <tr>
                                    <th class="bg-color-mg">Période de référence</th>
                                    <th class="bg-color-mg">Ouverture</th>
                                    <th class="bg-color-mg">Clôture</th>
                                    <th class="bg-color-mg">État</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($liste_campagnes as $campagne) { ?>
                                    <tr>
                                        <td class="bg-color-wh">
                                            Du <?= date("d/m/Y", strtotime($campagne["periode_debut"])) ?>
                                            au <?= date("d/m/Y", strtotime($campagne["periode_fin"])) ?>
                                        </td>
                                        <td class="bg-color-wh"><?= date("d/m/Y", strtotime($campagne["date_ouverture"])) ?></td>
                                        <td class="bg-color-wh"><?= date("d/m/Y", strtotime($campagne["date_cloture"])) ?></td>
                                        <td class="bg-color-wh"><?= $campagne["etat"] ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    <?php } ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
