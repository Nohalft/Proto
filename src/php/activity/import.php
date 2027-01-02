<?php
// ==================================================================================
// This is a template for regular a page file.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/import_publication_utils.php";
require_once $_PHP . "utils/mail_utils.php";

use Random\RandomException;
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
$error_message = "Une erreur inattendu est survenue";
$page_state    = $state_default;

// Advanced page state
$state_abandoned     = 2;     // La prévisualisation a été abandonnée
$state_InvalidForm   = -2;    // Le formulaire a expiré
$state_noFile        = -3;    // Aucun fichier n'a été envoyé
$state_fileTooBig    = -4;    // Le fichier dépasse la taille maximale
$state_uploadError   = -5;    // Le fichier n'a pas pu être envoyé
$state_wrongFormat   = -6;    // Le fichier n'est pas un .bib
$state_noEntry       = -7;    // Aucune entrée n'a été trouvée dans le fichier
$state_tooManyEntries= -8;    // Le fichier contient trop d'entrées
$state_noPreview     = -9;    // Aucune prévisualisation n'est en cours
$state_noSelection   = -10;   // Aucune entrée n'a été cochée
$state_notValidated  = -11;   // L'import à annuler n'a pas encore été validé
$state_notCancellable= -12;   // L'import n'existe pas ou a déjà été annulé

// Rough data used to define information used in the file.
$username= $_SESSION["username"];
$viewing = $_GET["viewing"] ?? "make";
$imports = getUserImports($bdd, $username);

// Placeholders
$csrf   = null;
$preview= [];
$bilan  = [];             // Nombre de publications concernées par la dernière action
$liste_entries = [];
$nb_per_status = [];
// ==================================================================================

if (empty($_SESSION["import_csrf"])) {
    try {
        $_SESSION["import_csrf"] = bin2hex(random_bytes(16));
    } catch (RandomException) {
        $page_state = $state_error;
    }
}
$csrf = $_SESSION["import_csrf"];
// ==================================================================================
// Load the file in charge of the logic of this page
include "model/tech_make_import.php";
include "model/tech_cancel_import.php";
// ==================================================================================
?>
<!DOCTYPE html>
<!--suppress HtmlUnknownTarget -->
<html lang="fr">
    <head>
        <title>Import</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
        <link rel="stylesheet" type="text/css" href="<?=$_PHP . "../css/special_style/import.css"?>">
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Gestion des imports</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="import.php?viewing=<?=$viewing=="make" ? "cancel" : "make"?>"><?=$viewing=="make" ? "Mes imports" : "Nouvel import"?></a>
                <a class="link-1" href="research_activity.php">Chercher une activité</a>
                <a class="link-1" href="declare_activity.php">Déclarer une activité</a>

                <h2 class="txt-center">Information</h2>
                <?php if ($viewing=="make") { ?>
                    <?php if ($page_state == $state_success) { ?>
                        <p class='mp-0 msg-ok'>Import validé !</p>
                        <p class='mp-0'>
                            Publications ajoutées : <?=$bilan["ajoutees"] ?? "erreur"?><br><br>
                            Déjà en base, rattachées à vous : <?=$bilan["rattachees"] ?? "erreur"?><br><br>
                            Co-auteurs invités, en attente de leur réponse : <?=count($bilan["invitations"]) ?? "erreur"?>
                        </p>
                    <?php } elseif ($page_state == $state_abandoned) { ?>
                        <p class='mp-0 msg-error'>Prévisualisation abandonnée, rien n'a été enregistré.</p>
                    <?php } elseif ($page_state < 0) { ?>
                        <p class='mp-0'><?=$error_message?></p>
                    <?php } ?>

                    <?php if ($preview) { ?>
                        <div class="horizontal-placeholder"></div>

                        <p class="mp-0">Fichier : <?= htmlspecialchars($preview["filename"]) ?></p>
                        <p class="mp-0">Entrées lues : <?= count($liste_entries) ?></p>
                        <p class="mp-0 msg-ok">OK : <?= $nb_per_status["ok"] ?></p>
                        <p class="mp-0 lvl-warning">À vérifier : <?= $nb_per_status["warning"] ?></p>
                        <p class="mp-0 msg-error">Erreurs (exclues) : <?= $nb_per_status["error"] ?></p>
                    <?php } else { ?>
                        <p class="mp-0">Aucun import en cours.</p>
                    <?php } ?>
                <?php } elseif ($viewing=="cancel") {
                    if ($page_state == $state_success) { ?>
                        <p class="mp-0 msg-ok">Import annulé !</p>
                        <p class="mp-0">Publications supprimées : <?=$bilan["supprimees"]?></p>
                        <?php if ($bilan["conservees"] > 0) { ?>
                            <p class="mp-0">Conservées, car déjà en base ou importées par un co-auteur : <?=$bilan["conservees"]?></p>
                        <?php }
                    } elseif ($page_state < 0) { ?>
                        <p class="mp-0"><?=$error_message?></p>
                    <?php } else { ?>
                        <p class="mp-0"><?=count($imports)?> import(s) validé(s)</p>
                    <?php }
                } ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="sub-display bg-color-lg flex-main-column">
                    <?php if ($viewing=="make") {
                        include "view/make_import.php";
                    } elseif ($viewing=="cancel") {
                        include "view/cancel_import.php";
                    }?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
