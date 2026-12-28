<?php
/**
 * Configuration des mails.
 * Ce fichier doit s'appeler "mail_config.php" et être dans src/php/utils/.
 * Git l'ignore : ne jamais le push, il contient un mot de passe.
 */

// ======================= À COMPLÉTER =======================
const MAIL_ADDRESS  = "ADRESSE_GMAIL_DU_PROJET@gmail.com";
const MAIL_PASSWORD = "MOT_DE_PASSE_D_APPLICATION";     // 16 lettres (https://myaccount.google.com/apppasswords)

// ======================= MODE TEST =========================
// true : tous les mails arrivent à MAIL_TEST_ADDRESS au lieu de leur vrai destinataire.
// À garder tant que la base contient les personnels fictifs de insertions.sql.
const MAIL_TEST_MODE    = true;
const MAIL_TEST_ADDRESS = "prenom.nom@uphf.fr";

// ==================== NE PAS MODIFIER ======================
const MAIL_HOST = "smtp.gmail.com";
const MAIL_PORT = 587;

// Adresse du site jusqu'au dossier "php", pour les liens dans les mails (détectée automatiquement).
// Si le site est mis en ligne, la remplacer par l'adresse réelle, ex : "https://mon-site.fr/php"
define("SITE_URL", (empty($_SERVER["HTTPS"]) || $_SERVER["HTTPS"] === "off" ? "http://" : "https://")
    . $_SERVER["HTTP_HOST"] . preg_replace('#/php/.*$#', "/php", $_SERVER["SCRIPT_NAME"]));
