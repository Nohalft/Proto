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
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["formExemple"])) {
    $page_state = $state_success;
}
// ==================================================================================