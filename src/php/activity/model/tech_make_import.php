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
 * @var $preview array
 * @var $bilan array
 * @var $liste_entries array
 * @var $nb_per_status array
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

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
// ==================================================================================

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && (empty($_POST) || ($_POST["action"] ?? "") === "make")) {
    $viewing = "make";
    // if the file is too big
    if (count($_POST) == 0) {
        // PHP vide le formulaire quand l'envoi dépasse la taille acceptée par le serveur
        $page_state = $state_fileTooBig;
        $error_message = "Le fichier dépasse la taille maximale.";
    }
    //
    elseif (!hash_equals($csrf, (string)($_POST["csrf"] ?? ""))) {
        $page_state = $state_InvalidForm;
        $error_message = "Le formulaire a expiré.";
    }

    // Étape 1 : lecture du fichier, sans rien écrire en base
    elseif (isset($_POST["previsualiser"])) {
        unset($_SESSION["import_preview"]);
        $file = $_FILES["bib_file"] ?? null;

        if ($file == null || $file["error"] == UPLOAD_ERR_NO_FILE) {
            $page_state = $state_noFile;
            $error_message = "Aucun fichier n'a été envoyé.";
        }
        elseif ($file["error"] == UPLOAD_ERR_INI_SIZE || $file["size"] > MAX_BIB_SIZE) {
            $page_state = $state_fileTooBig;
            $error_message = "Le fichier dépasse la taille maximale.";
        }
        elseif ($file["error"] != UPLOAD_ERR_OK) {
            $page_state = $state_uploadError;
            $error_message = "Le fichier n'a pas pu être envoyé.";
        }
        elseif (mb_strtolower(pathinfo($file["name"], PATHINFO_EXTENSION)) != "bib") {
            $page_state = $state_wrongFormat;
            $error_message = "Le fichier n'est pas un .bib.";
        }
        else {
            // Le fichier n'est pas conservé : seules ses entrées sont gardées en session
            $content = parseBib(convertToUtf8(file_get_contents($file["tmp_name"])));

            if (count($content["entries"]) == 0) {
                $page_state = $state_noEntry;
                $error_message = "Aucune entrée n'a été trouvée dans le fichier.";
            } elseif (count($content["entries"]) > MAX_ENTRIES) {
                $page_state = $state_tooManyEntries;
                $error_message = "Le fichier contient trop d'entrées.";
            } else {
                $_SESSION["import_preview"] = [
                    "filename" => basename($file["name"]),
                    "entries"  => $content["entries"],
                    "warnings" => $content["warnings"]
                ];
            }
        }
    }

    // Étape 3 : validation des entrées cochées
    elseif (isset($_POST["valider"])) {
        if (!isset($_SESSION["import_preview"])) {
            $page_state = $state_noPreview;
            $error_message = "Aucune prévisualisation n'est en cours.";
        } else {
            // L'analyse est refaite : la base a pu changer depuis la prévisualisation
            $entrees_cochees  = (array)($_POST["selected"]  ?? []);
            $coauteurs_coches = (array)($_POST["coauteurs"] ?? []);
            $a_importer       = [];
            foreach (analyzeEntries($bdd, $username, $_SESSION["import_preview"]["entries"]) as $index => $entree) {
                if ($entree["status"] != "error" && in_array($index, $entrees_cochees)) {
                    // Seuls les co-auteurs proposés ET cochés sont rattachés
                    $coches = (array)($coauteurs_coches[$index] ?? []);
                    $entree["coauteurs"] = array_intersect_key($entree["coauteurs"], array_flip(array_filter($coches, "is_string")));
                    $a_importer[] = $entree;
                }
            }

            if (count($a_importer) == 0) {
                $page_state = $state_noSelection;
                $error_message = "Aucune entrée n'a été cochée.";
            } else {
                try {
                    $bilan = addImport($bdd, $username, $_SESSION["import_preview"]["filename"], $a_importer);
                    unset($_SESSION["import_preview"]);
                    $page_state = $state_success;

                    // Un seul mail par co-auteur, même pour plusieurs publications
                    foreach ($bilan["invitations"] as $coauteur => $titres) {
                        sendPublicationInvitation($bdd, $username, $coauteur, $titres);
                    }
                }
                catch (PDOException $e) {
                    error_log($e->getMessage());
                    $page_state = $state_error;
                }
            }
        }
    }

    // Abandon de la prévisualisation
    elseif (isset($_POST["abandonner"])) {
        unset($_SESSION["import_preview"]);
        $page_state = $state_abandoned;
    }

    // Le bouton est envoyé en dernier : s'il manque, PHP a coupé le formulaire, trop long (max_input_vars)
    else {
        $page_state = $state_tooManyEntries;
        $error_message = "Le fichier contient trop d'entrées.";
    }

    $_SESSION["import_result"] = ["state" => $page_state, "bilan" => $bilan, "message" => $error_message];
    header("Location: " . $_SERVER["PHP_SELF"] . "?viewing=make");
    exit;
}

// ---------------------------------------------------------------------
// 2. Résultat de la dernière action
// ---------------------------------------------------------------------
if (isset($_SESSION["import_result"])) {
    $page_state = $_SESSION["import_result"]["state"];
    $bilan      = $_SESSION["import_result"]["bilan"];
    $error_message = $_SESSION["import_result"]["message"] ?? $error_message;
    unset($_SESSION["import_result"]);
}

// ---------------------------------------------------------------------
// 3. Prévisualisation en cours
// ---------------------------------------------------------------------
if ($preview = $_SESSION["import_preview"] ?? null) {
    $liste_entries = analyzeEntries($bdd, $username, $preview["entries"]);
    $nb_per_status = countStatus($liste_entries);
}