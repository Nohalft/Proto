<?php
// ==================================================================================
// Page where the user accepts or refuses the participations added by someone else.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/invitation_utils.php";
require_once $_PHP . "utils/mail_utils.php";
require_once $_PHP . "utils/campaign_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // L'invitation a été acceptée
$state_error   = -1;    // L'invitation n'existe pas ou a déjà reçu une réponse
$page_state    = $state_default;

// Advanced page state
$state_refused = 2;     // L'invitation a été refusée
$state_frozen  = -2;    // La période est gelée : on ne peut plus accepter

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// ---------------------------------------------------------------------
// 1. Traitement de la réponse
//    La page est ensuite rechargée : le résultat passe par la session.
// ---------------------------------------------------------------------
if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
    $id   = (int)($_POST["id"] ?? 0);
    $type = $_POST["type"] ?? "";
    $page_state = $state_error;

    if (isset($_POST["accepter"]) && ($type == "publication" ? isPublicationFrozen($bdd, $id) : isActivityFrozen($bdd, $id))) {
        $page_state = $state_frozen;
    } elseif (isset($_POST["accepter"])) {
        $accepte = $type == "publication" ? acceptPublicationInvitation($bdd, $username, $id)
                                          : acceptActivityInvitation($bdd, $username, $id);
        if ($accepte) {
            $page_state = $state_success;
        }
    } elseif (isset($_POST["refuser"])) {
        $invitations = $type == "publication" ? refusePublicationInvitation($bdd, $username, $id)
                                              : refuseActivityInvitation($bdd, $username, $id);
        if (count($invitations) > 0) {
            $page_state = $state_refused;

            // On prévient la personne à l'origine de l'invitation
            foreach ($invitations as $invitation) {
                sendRefusal($bdd, $invitation["auteur"], $username, $invitation["nom"]);
            }
        }
    }

    $_SESSION["invitation_result"] = $page_state;
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

if (isset($_SESSION["invitation_result"])) {
    $page_state = $_SESSION["invitation_result"];
    unset($_SESSION["invitation_result"]);
}

// ---------------------------------------------------------------------
// 2. Liste des invitations en attente
// ---------------------------------------------------------------------
$invitations = [
    "activite"    => getActivityInvitations($bdd, $username),
    "publication" => getPublicationInvitations($bdd, $username)
];
$titres = ["activite" => "Activités", "publication" => "Publications"];
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Invitations</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Invitations</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="research_activity.php">Chercher une activité</a>
                <a class="link-1" href="declare_activity.php">Déclarer une activité</a>

                <h2 class="txt-center">Informations</h2>

                <?php
                if ($page_state == $state_success) {
                    echo "<p class='mp-0'>Participation confirmée !</p>";
                } elseif ($page_state == $state_refused) {
                    echo "<p class='mp-0'>Participation refusée. La personne qui vous a ajouté en est informée.</p>";
                } elseif ($page_state == $state_frozen) {
                    echo "<p class='mp-0'>Cette période est gelée : il n'est plus possible d'accepter. Vous pouvez seulement refuser.</p>";
                } elseif ($page_state == $state_error) {
                    echo "<p class='mp-0'>Cette invitation n'existe plus.</p>";
                } else {
                    echo "<p class='mp-0'>" . (count($invitations["activite"]) + count($invitations["publication"])) . " invitation(s) en attente</p>";
                }
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <?php foreach ($invitations as $type => $liste) { ?>
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center"><?= $titres[$type] ?></h2>

                        <?php if (count($liste) == 0) { ?>
                            <p class="txt-center">Aucune invitation en attente.</p>
                        <?php } else { ?>
                            <table class="width-full">
                                <thead>
                                    <tr>
                                        <th class="bg-color-mg width-half">Nom</th>
                                        <th class="bg-color-mg">Votre rôle</th>
                                        <th class="bg-color-mg">Ajouté par</th>
                                        <th class="bg-color-mg">Réponse</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($liste as $invitation) { ?>
                                        <tr>
                                            <td class="bg-color-wh"><?= htmlspecialchars($invitation["nom"]) ?></td>
                                            <td class="bg-color-wh"><?= $type == "publication" ? "Auteur" : htmlspecialchars($invitation["role"] ?? "Non renseigné") ?></td>
                                            <td class="bg-color-wh"><?= htmlspecialchars($invitation["auteur"]) ?></td>
                                            <td class="bg-color-wh">
                                                <form action="invitations.php" method="post">
                                                    <input type="hidden" name="type" value="<?= $type ?>">
                                                    <input type="hidden" name="id"   value="<?= $invitation["id"] ?>">
                                                    <button class="link-2" type="submit" name="accepter">Accepter</button>
                                                    <button class="link-2" type="submit" name="refuser">Refuser</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        <?php } ?>

                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php } ?>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
