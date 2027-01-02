<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// This is a template for regular a model file.
// ==================================================================================

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 * @var $page_state integer The current state of the page.
 * <br><br>
 * Other variables:
 * @var $username string The user's id (its username).
 * @var $error_message string Custom error message.
 * @var $viewing string
 * @var $csrf string
 * @var $imports array
 * @var $bilan array
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Advanced page state
$state_InvalidForm   = -2;    // Le formulaire a expiré
$state_notValidated  = -11;   // L'import à annuler n'a pas encore été validé
$state_notCancellable= -12;   // L'import n'existe pas ou a déjà été annulé
$state_frozen        = -13;   // L'import contient des publications d'une période gelée
// ==================================================================================

if (isset($_POST["action"]) && $_POST["action"] === "cancel") {
    $viewing = "cancel";
    if (!hash_equals($csrf, (string)($_POST["csrf"] ?? ""))) {
        $page_state = $state_InvalidForm;
        $error_message = "Le formulaire a expiré.";
    }

    // Import contenant des publications d'une période gelée : impossible
    elseif (isset($_POST["annuler_import"]) && isImportFrozen($bdd, (int)$_POST["annuler_import"])) {
        $page_state = $state_frozen;
        $error_message = "Cet import contient des publications d'une période gelée : il ne peut plus être annulé.";
    }

    // Annulation d'un import validé
    elseif (isset($_POST["annuler_import"])) {
        try {
            $bilan = cancelImport($bdd, $username, (int)$_POST["annuler_import"]);
            $page_state = $bilan === null ? $state_notCancellable : $state_success;
            if ($page_state == $state_notCancellable) {
                $error_message = "L'import n'existe pas ou a déjà été annulé.";
            }
        }
        catch (PDOException $e) {
            error_log($e->getMessage());
            $page_state = $state_error;
        }
    }

    // Annulation d'un import qui n'a pas encore été validé : impossible
    elseif (isset($_POST["annuler_non_valide"])) {
        $page_state = $state_notValidated;
        $error_message = "L'import à annuler n'a pas encore été validé.";
    }

    $_SESSION["cancel_result"] = ["state" => $page_state, "bilan" => $bilan, "message" => $error_message];
    header("Location: " . $_SERVER["PHP_SELF"] . "?viewing=cancel");
    exit;
}

// ---------------------------------------------------------------------
// 2. Résultat de la dernière annulation
// ---------------------------------------------------------------------
if (isset($_SESSION["cancel_result"])) {
    $page_state = $_SESSION["cancel_result"]["state"];
    $bilan      = $_SESSION["cancel_result"]["bilan"];
    $error_message = $_SESSION["cancel_result"]["message"] ?? $error_message;
    unset($_SESSION["cancel_result"]);
}

// ---------------------------------------------------------------------
// 3. Liste des imports validés par l'utilisateur
// ---------------------------------------------------------------------
$imports = getUserImports($bdd, $username);
// ==================================================================================