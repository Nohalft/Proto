<?php
/**
 * Méthodes utilisées pour les rappels envoyés par mail (tables Rappel et Echeance).
 * (activity/reminders, profile, cron/send_reminders)
 */
require_once __DIR__ . "/bdd_connect.php";

const MAX_REMINDER_DAYS = 365;      // Durée maximum d'un rappel, en jours

// =====================================================================
// PARAMÉTRAGE
// =====================================================================

/**
 * Get the reminders configured by a User.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return array 'frequence' and 'absence' (number of days, null if not configured).
 */
function getReminderSettings(PDO $bdd, string $user):array
{
    $settings = prepareAndExecute($bdd, "SELECT frequence, absence FROM rappel WHERE utilisateur = ?", [$user])
        ->fetch(PDO::FETCH_ASSOC);
    return $settings ?: ["frequence" => null, "absence" => null];
}

/**
 * Configure the periodic reminder of a User. The first one is sent after a full period.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param int|null $days Number of days between two reminders, null to disable it.
 * @return void
 */
function setReminderFrequency(PDO $bdd, string $user, ?int $days):void
{
    prepareAndExecute($bdd,
        "INSERT INTO rappel (utilisateur, frequence, frequence_depuis) VALUES (?, ?, ?)
         ON CONFLICT (utilisateur) DO UPDATE SET frequence = excluded.frequence, frequence_depuis = excluded.frequence_depuis",
        [$user, $days, $days === null ? null : date("Y-m-d")]);
}

/**
 * Configure the maximum duration without any entry of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param int|null $days Number of days, null to disable it.
 * @return void
 */
function setMaxAbsence(PDO $bdd, string $user, ?int $days):void
{
    prepareAndExecute($bdd,
        "INSERT INTO rappel (utilisateur, absence, absence_depuis) VALUES (?, ?, ?)
         ON CONFLICT (utilisateur) DO UPDATE SET absence = excluded.absence, absence_depuis = excluded.absence_depuis,
                                                 absence_relance = NULL",
        [$user, $days, $days === null ? null : date("Y-m-d")]);
}

// =====================================================================
// ÉCHÉANCES
// =====================================================================

/**
 * Get the deadlines of a User, the next one first.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return array The deadlines (all the columns + 'etat' : 'Rappel envoyé', 'Passée' or 'Prévu').
 */
function getUserDeadlines(PDO $bdd, string $user):array
{
    return prepareAndExecute($bdd,
        "SELECT *, CASE WHEN envoye IS NOT NULL THEN 'Rappel envoyé'
                        WHEN date_echeance < CURRENT_DATE THEN 'Passée'
                        ELSE 'Prévu' END AS etat
         FROM echeance
         WHERE utilisateur = ?
         ORDER BY date_echeance, idecheance", [$user])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Add a deadline.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $name The deadline's name.
 * @param string $deadline The date of the deadline (YYYY-MM-DD).
 * @param string $reminder The date of the reminder (YYYY-MM-DD).
 * @return void
 */
function addDeadline(PDO $bdd, string $user, string $name, string $deadline, string $reminder):void
{
    prepareAndExecute($bdd, "INSERT INTO echeance (utilisateur, nom, date_echeance, date_rappel) VALUES (?, ?, ?, ?)",
        [$user, $name, $deadline, $reminder]);
}

/**
 * Delete a deadline.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID, who can only delete their own deadlines.
 * @param int $idEcheance The deadline's ID.
 * @return bool False if it doesn't exist or belongs to someone else.
 */
function deleteDeadline(PDO $bdd, string $user, int $idEcheance):bool
{
    return prepareAndExecute($bdd, "DELETE FROM echeance WHERE idecheance = ? AND utilisateur = ?",
        [$idEcheance, $user])->rowCount() > 0;
}

// =====================================================================
// RAPPELS À ENVOYER AUJOURD'HUI
// =====================================================================

/**
 * Get the Users whose periodic reminder must be sent.
 * @param PDO $bdd The connection to the database.
 * @return array The Users' IDs (list of strings).
 */
function getDuePeriodicReminders(PDO $bdd):array
{
    return $bdd->query("SELECT r.utilisateur
                        FROM rappel r
                        JOIN fichepersonnel fp ON fp.utilisateur = r.utilisateur AND fp.actif
                        WHERE CURRENT_DATE >= r.frequence_depuis + r.frequence")->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Get the Users who haven't entered anything for too long.
 * The last entry is the last activity they declared or the last import they validated (and didn't cancel).
 * They are reminded again each time the duration goes by without any new entry.
 * @param PDO $bdd The connection to the database.
 * @return array The Users ('utilisateur', 'jours' : number of days since the last entry).
 */
function getDueAbsenceReminders(PDO $bdd):array
{
    return $bdd->query("SELECT s.utilisateur, CURRENT_DATE - s.derniere AS jours
                        FROM (SELECT r.*, COALESCE(GREATEST(
                                         (SELECT MAX(au.date_ajout)::date FROM activiteutilisateur au
                                          WHERE au.utilisateur = r.utilisateur AND au.invitepar IS NULL),
                                         (SELECT MAX(l.date_import)::date FROM lotimport l
                                          WHERE l.utilisateur = r.utilisateur AND l.date_annulation IS NULL)),
                                     r.absence_depuis) AS derniere
                              FROM rappel r
                              JOIN fichepersonnel fp ON fp.utilisateur = r.utilisateur AND fp.actif
                              WHERE r.absence IS NOT NULL) s
                        WHERE CURRENT_DATE - s.derniere > s.absence
                          AND (s.absence_relance IS NULL OR s.absence_relance < s.derniere
                               OR CURRENT_DATE - s.absence_relance >= s.absence)")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get the deadlines whose reminder must be sent (not the ones already over).
 * @param PDO $bdd The connection to the database.
 * @return array The deadlines (all the columns).
 */
function getDueDeadlines(PDO $bdd):array
{
    return $bdd->query("SELECT e.*
                        FROM echeance e
                        JOIN fichepersonnel fp ON fp.utilisateur = e.utilisateur AND fp.actif
                        WHERE e.envoye IS NULL AND CURRENT_DATE BETWEEN e.date_rappel AND e.date_echeance
                        ORDER BY e.date_echeance")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Send all the reminders of the day. A reminder whose mail failed isn't marked as sent : it will be retried.
 * @param PDO $bdd The connection to the database.
 * @return array The number of reminders 'envoyes' and 'echecs'.
 */
function sendDueReminders(PDO $bdd):array
{
    $count = ["envoyes" => 0, "echecs" => 0];

    foreach (getDuePeriodicReminders($bdd) as $user) {
        if (sendPeriodicReminder($bdd, $user)) {
            prepareAndExecute($bdd, "UPDATE rappel SET frequence_depuis = CURRENT_DATE WHERE utilisateur = ?", [$user]);
            $count["envoyes"]++;
        } else {
            $count["echecs"]++;
        }
    }

    foreach (getDueAbsenceReminders($bdd) as $absence) {
        if (sendAbsenceReminder($bdd, $absence["utilisateur"], $absence["jours"])) {
            prepareAndExecute($bdd, "UPDATE rappel SET absence_relance = CURRENT_DATE WHERE utilisateur = ?", [$absence["utilisateur"]]);
            $count["envoyes"]++;
        } else {
            $count["echecs"]++;
        }
    }

    foreach (getDueDeadlines($bdd) as $deadline) {
        if (sendDeadlineReminder($bdd, $deadline["utilisateur"], $deadline["nom"], $deadline["date_echeance"])) {
            prepareAndExecute($bdd, "UPDATE echeance SET envoye = NOW() WHERE idecheance = ?", [$deadline["idecheance"]]);
            $count["envoyes"]++;
        } else {
            $count["echecs"]++;
        }
    }
    return $count;
}
