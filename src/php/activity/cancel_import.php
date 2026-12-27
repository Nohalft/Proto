<?php
// ==================================================================================
// Display the user's imports of publications and cancel a validated import.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
require_once $_PHP . "utils/import_publication_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // L'import a été annulé
$state_error   = -1;    // Erreur de la base de données
$page_state    = $state_default;

// Advanced page state
$state_InvalidForm   = -2;    // Le formulaire a expiré
$state_notValidated  = -3;    // L'import à annuler n'a pas encore été validé
$state_notCancellable= -4;    // L'import n'existe pas ou a déjà été annulé

// Rough data used to define information used in the file.
$username = $_SESSION["username"];
$apercu   = $_SESSION["import_preview"] ?? null;    // Import pas encore validé (voir import_publication.php)
if (empty($_SESSION["import_csrf"])) {
    $_SESSION["import_csrf"] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION["import_csrf"];

// Placeholders
$bilan = [];    // Nombre de publications concernées par l'annulation

// ---------------------------------------------------------------------
// 1. Traitement du formulaire
//    La page est ensuite rechargée : le résultat passe par la session.
// ---------------------------------------------------------------------
if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
    if (!hash_equals($csrf, (string)($_POST["csrf"] ?? ""))) {
        $page_state = $state_InvalidForm;
    }

    // Annulation d'un import validé
    elseif (isset($_POST["annuler_import"])) {
        try {
            $bilan = cancelImport($bdd, $username, (int)$_POST["annuler_import"]);
            $page_state = $bilan === null ? $state_notCancellable : $state_success;
        }
        catch (PDOException $e) {
            error_log($e->getMessage());
            $page_state = $state_error;
        }
    }

    // Annulation d'un import qui n'a pas encore été validé : impossible
    elseif (isset($_POST["annuler_non_valide"])) {
        $page_state = $state_notValidated;
    }

    $_SESSION["cancel_result"] = ["state" => $page_state, "bilan" => $bilan];
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// ---------------------------------------------------------------------
// 2. Résultat de la dernière annulation
// ---------------------------------------------------------------------
if (isset($_SESSION["cancel_result"])) {
    $page_state = $_SESSION["cancel_result"]["state"];
    $bilan      = $_SESSION["cancel_result"]["bilan"];
    unset($_SESSION["cancel_result"]);
}

// ---------------------------------------------------------------------
// 3. Liste des imports validés par l'utilisateur
// ---------------------------------------------------------------------
$liste_imports = getUserImports($bdd, $username);
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Mes imports</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
        <link rel="stylesheet" type="text/css" href="../../css/special_style/import.css">
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Mes imports</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="import_publication.php">Importer des publications</a>
                <a class="link-1" href="research_activity.php">Chercher une activité</a>
                <a class="link-1" href="declare_activity.php">Déclarer une activité</a>

                <h2 class="txt-center">Informations</h2>

                <?php
                if ($page_state == $state_success) {
                    echo "<p class='mp-0 msg-ok'>Import annulé !</p>";
                    echo "<p class='mp-0'>Publications supprimées : " . $bilan["supprimees"] . "</p>";
                    if ($bilan["conservees"] > 0) {
                        echo "<p class='mp-0'>Conservées, car déjà en base ou importées par un co-auteur : " . $bilan["conservees"] . "</p>";
                    }
                } elseif ($page_state == $state_InvalidForm) {
                    echo "<p class='mp-0 msg-error'>Formulaire expiré, veuillez recommencer.</p>";
                } elseif ($page_state == $state_notValidated) {
                    echo "<p class='mp-0 msg-error'>Cet import ne peut pas être annulé car il n'a pas encore été validé.</p>";
                } elseif ($page_state == $state_notCancellable) {
                    echo "<p class='mp-0 msg-error'>Cet import est introuvable ou a déjà été annulé.</p>";
                } elseif ($page_state == $state_error) {
                    echo "<p class='mp-0 msg-error'>Erreur de la base de données : rien n'a été modifié.</p>";
                } else {
                    echo "<p class='mp-0'>" . count($liste_imports) . " import(s) validé(s)</p>";
                }
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Annuler un import</h2>

                    <?php if (count($liste_imports) == 0 && !$apercu) { ?>
                        <p class="txt-center">Vous n'avez encore validé aucun import.</p>
                    <?php } else { ?>
                        <p class="txt-center">
                            Annuler un import retire ses publications de votre dossier et de celui des co-auteurs qu'il a rattachés.
                            Celles qu'un co-auteur a importées lui-même restent dans le sien.
                        </p>

                        <form class="width-full" action="cancel_import.php" method="post">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">

                            <div class="table-wrap">
                                <table class="import">
                                    <thead>
                                        <tr>
                                            <th class="bg-color-mg">Fichier</th>
                                            <th class="bg-color-mg">Validé le</th>
                                            <th class="bg-color-mg">Publications</th>
                                            <th class="bg-color-mg">État</th>
                                            <th class="bg-color-mg">Action</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if ($apercu) { ?>
                                            <tr>
                                                <td class="bg-color-wh"><?= htmlspecialchars($apercu["filename"]) ?></td>
                                                <td class="bg-color-wh">—</td>
                                                <td class="bg-color-wh">—</td>
                                                <td class="bg-color-wh"><span class="badge badge-warning">Non validé</span></td>
                                                <td class="bg-color-wh">
                                                    <button class="link-2" type="submit" name="annuler_non_valide">Annuler l'import</button>
                                                </td>
                                            </tr>
                                        <?php } ?>

                                        <?php foreach ($liste_imports as $import) { ?>
                                            <tr>
                                                <td class="bg-color-wh"><?= htmlspecialchars($import["fichier"]) ?></td>
                                                <td class="bg-color-wh"><?= $import["date_import"] ?></td>
                                                <td class="bg-color-wh"><?= $import["nbpublications"] ?></td>
                                                <?php if ($import["date_annulation"] == null) { ?>
                                                    <td class="bg-color-wh"><span class="badge badge-ok">Validé</span></td>
                                                    <td class="bg-color-wh">
                                                        <button class="link-2" type="submit" name="annuler_import" value="<?= $import["idlot"] ?>"
                                                                onclick="return confirm('Annuler cet import ?');">Annuler l'import</button>
                                                    </td>
                                                <?php } else { ?>
                                                    <td class="bg-color-wh"><span class="badge badge-error">Annulé</span></td>
                                                    <td class="bg-color-wh">Annulé le <?= $import["date_annulation"] ?></td>
                                                <?php } ?>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    <?php } ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
