<?php
// ==================================================================================
// Script sending the reminders of the day by mail. It must be run once a day by the computer
// (Windows Task Scheduler or cron), it can't be opened in a browser.
//
// Usage, from the root of the project : php src/php/cron/send_reminders.php [address of the site]
// Example : php src/php/cron/send_reminders.php localhost:8000
// ==================================================================================
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Accès interdit");
}

// Sans navigateur, PHP ne connaît pas l'adresse du site : mail_config.php en a besoin pour les liens des mails
$_SERVER["HTTP_HOST"]   = $argv[1] ?? "localhost:8000";
$_SERVER["SCRIPT_NAME"] = "/php/cron/send_reminders.php";

require_once __DIR__ . "/../utils/mail_utils.php";
require_once __DIR__ . "/../utils/reminder_utils.php";
/** @var $bdd PDO */

$bilan = sendDueReminders($bdd);
echo date("d/m/Y H:i") . " - Rappels envoyés : " . $bilan["envoyes"] . ", échecs : " . $bilan["echecs"] . PHP_EOL;
exit($bilan["echecs"] > 0 ? 1 : 0);
