<?php

use sae\php\MailService;

require_once 'MailService.php';

$mail = new MailService();

$resultat = $mail->envoyer(
    'Noha.Lefort@uphf.fr',
    'Nouvelle notification',
    '<h2>Bonjour !</h2><p>Une notification est disponible.</p>'
);

?>

