<?php
/**
 * Méthodes utilisées pour envoyer des mails depuis l'adresse Gmail du projet, avec PHPMailer.
 * (activity/modify_activity, activity/import, activity/invitations, cron/send_reminders)
 * La configuration est dans mail_config.php (voir mail_config.example.php).
 * Un mail qui échoue ne bloque jamais la page : l'erreur est écrite dans le journal de PHP.
 *
 * Principe (PHPMailer + SMTP Gmail) repris du projet https://github.com/SlicedPotatoes/SAE_3.01_4.01
 */
require_once __DIR__ . "/bdd_connect.php";
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Load PHPMailer and the configuration.
 * @return bool False if one of them is missing.
 */
function loadMailConfig():bool
{
    $files = [__DIR__ . "/../../../vendor/autoload.php", __DIR__ . "/mail_config.php"];
    foreach ($files as $file) {
        if (!file_exists($file)) {
            error_log("Mail non envoyé, fichier manquant : " . $file);
            return false;
        }
        require_once $file;
    }
    return true;
}

/**
 * Send a mail to a User, only if their account is active.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $subject The subject of the mail.
 * @param string $content The content of the mail (HTML, already secured), without the greetings.
 * @return bool True if the mail was sent.
 */
function sendMail(PDO $bdd, string $user, string $subject, string $content):bool
{
    static $mailer = null;          // La même connexion sert pour tous les mails de la page
    static $unavailable = false;    // Si la connexion échoue, on n'attend pas à nouveau pour les mails suivants

    $recipient = prepareAndExecute($bdd, "SELECT nom, prenom, email_pro FROM fichepersonnel WHERE utilisateur = ? AND actif",
        [$user])->fetch(PDO::FETCH_ASSOC);
    if (!$recipient || $unavailable || !loadMailConfig()) {
        return false;
    }

    $address = $recipient["email_pro"];
    if (MAIL_TEST_MODE) {
        $subject = "[TEST pour " . $address . "] " . $subject;
        $address = MAIL_TEST_ADDRESS;
    }

    try {
        if ($mailer === null) {
            // Connexion au serveur SMTP de Gmail
            $mailer = new PHPMailer(true);
            $mailer->isSMTP();
            $mailer->Host       = MAIL_HOST;
            $mailer->Port       = MAIL_PORT;
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->SMTPAuth   = true;
            $mailer->Username   = MAIL_ADDRESS;
            $mailer->Password   = str_replace(" ", "", MAIL_PASSWORD);     // Google l'affiche avec des espaces
            $mailer->Timeout    = 10;                              // Attente maximale de la connexion (secondes)
            $mailer->getSMTPInstance()->Timelimit = 15;            // Attente maximale d'une réponse (300 par défaut)
            $mailer->SMTPKeepAlive = true;
            $mailer->CharSet    = PHPMailer::CHARSET_UTF8;
            $mailer->setFrom(MAIL_ADDRESS, "Gestion scientifique");
            $mailer->isHTML();
        }
        if (!$mailer->smtpConnect()) {
            $unavailable = true;
            return false;
        }

        $body = "<p>Bonjour " . htmlspecialchars($recipient["prenom"] . " " . $recipient["nom"]) . ",</p>"
            . $content
            . "<p>Cordialement,<br>Le système de gestion scientifique</p>";

        $mailer->clearAddresses();
        $mailer->addAddress($address);
        $mailer->Subject = $subject;
        $mailer->Body    = $body;
        $mailer->AltBody = $mailer->html2text($body);
        return $mailer->send();
    }
    catch (Exception $e) {
        error_log("Mail non envoyé : " . $e->getMessage());
        $unavailable = !$mailer->getSMTPInstance()->connected();
        return false;
    }
}

/**
 * Get the full name of a User, secured for HTML.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return string The first name and last name.
 */
function getMailName(PDO $bdd, string $user):string
{
    return htmlspecialchars((string) prepareAndExecute($bdd,
        "SELECT prenom || ' ' || nom FROM fichepersonnel WHERE utilisateur = ?", [$user])->fetchColumn());
}

/**
 * Get the paragraph leading to the page where the invitations are answered.
 * @return string The paragraph (HTML).
 */
function getInvitationLink():string
{
    $url = loadMailConfig() ? SITE_URL . "/activity/invitations.php" : "";
    return "<p>Votre participation est en attente tant que vous n'avez pas répondu. "
        . "Connectez-vous au site pour l'accepter ou la refuser :<br><a href='$url'>$url</a></p>";
}

/**
 * Invite a User to confirm their participation in an activity.
 * @param PDO $bdd The connection to the database.
 * @param string $author The User who added the participant.
 * @param string $user The invited User's ID.
 * @param string $activityName The activity's name.
 * @param string|null $role The name of the participation role.
 * @return bool True if the mail was sent.
 */
function sendActivityInvitation(PDO $bdd, string $author, string $user, string $activityName, ?string $role):bool
{
    return sendMail($bdd, $user, "Confirmez votre participation à une activité",
        "<p>" . getMailName($bdd, $author) . " vous a ajouté à l'activité « " . htmlspecialchars($activityName) . " »"
        . ($role ? " avec le rôle « " . htmlspecialchars($role) . " »" : "") . ".</p>" . getInvitationLink());
}

/**
 * Invite a User to confirm that they are a co-author of some publications.
 * @param PDO $bdd The connection to the database.
 * @param string $author The User who imported the publications.
 * @param string $user The invited User's ID.
 * @param array $titles The titles of the publications.
 * @return bool True if the mail was sent.
 */
function sendPublicationInvitation(PDO $bdd, string $author, string $user, array $titles):bool
{
    $list = "";
    foreach ($titles as $title) {
        $list .= "<li>" . htmlspecialchars($title) . "</li>";
    }
    return sendMail($bdd, $user, "Confirmez votre participation à " . count($titles) . " publication(s)",
        "<p>" . getMailName($bdd, $author) . " vous a indiqué comme co-auteur de :</p><ul>" . $list . "</ul>" . getInvitationLink());
}

/**
 * Tell a User that someone they added refused to participate.
 * @param PDO $bdd The connection to the database.
 * @param string $author The User who sent the invitation.
 * @param string $user The User who refused.
 * @param string $name The name of the activity or publication.
 * @return bool True if the mail was sent.
 */
function sendRefusal(PDO $bdd, string $author, string $user, string $name):bool
{
    return sendMail($bdd, $author, "Participation refusée",
        "<p>" . getMailName($bdd, $user) . " a refusé sa participation à « " . htmlspecialchars($name) . " ». "
        . "Cette personne n'y est donc pas rattachée.</p>");
}

/**
 * Get a paragraph with a link to a page of the site.
 * @param string $text The text before the link.
 * @param string $page The page, from the "php" folder. Ex : "activity/reminders.php".
 * @return string The paragraph (HTML).
 */
function getMailLink(string $text, string $page):string
{
    $url = loadMailConfig() ? SITE_URL . "/" . $page : "";
    return "<p>$text<br><a href='$url'>$url</a></p>";
}

/**
 * Remind a User to update their activities.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return bool True if the mail was sent.
 */
function sendPeriodicReminder(PDO $bdd, string $user):bool
{
    return sendMail($bdd, $user, "Rappel : mettez à jour vos activités",
        "<p>Pensez à saisir vos dernières activités et publications.</p>"
        . getMailLink("Déclarer une activité :", "activity/declare_activity.php")
        . getMailLink("Modifier ou désactiver ce rappel :", "activity/reminders.php"));
}

/**
 * Tell a User that they haven't entered anything for too long.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param int $days The number of days since the last entry.
 * @return bool True if the mail was sent.
 */
function sendAbsenceReminder(PDO $bdd, string $user, int $days):bool
{
    return sendMail($bdd, $user, "Aucune saisie depuis " . $days . " jours",
        "<p>Vous n'avez rien saisi depuis " . $days . " jours. Avez-vous des activités à déclarer ?</p>"
        . getMailLink("Déclarer une activité :", "activity/declare_activity.php")
        . getMailLink("Modifier ou désactiver ce rappel :", "activity/reminders.php"));
}

/**
 * Remind a User of a deadline.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $name The deadline's name.
 * @param string $date The date of the deadline (YYYY-MM-DD).
 * @return bool True if the mail was sent.
 */
function sendDeadlineReminder(PDO $bdd, string $user, string $name, string $date):bool
{
    $date = date("d/m/Y", strtotime($date));
    return sendMail($bdd, $user, "Échéance le " . $date . " : " . $name,
        "<p>L'échéance « " . htmlspecialchars($name) . " » arrive le <b>" . $date . "</b>.</p>"
        . getMailLink("Voir vos échéances :", "activity/reminders.php"));
}
