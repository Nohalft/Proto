<?php

$destinataire = "Noha.lefort@uphf.fr";

$sujet = "Test PHP - Notifications";

$message = "Ceci est un test d'envoi PHP.";

$headers = "From: notifications@example.com";

$resultat = mail(
    $destinataire,
    $sujet,
    $message,
    $headers
);

var_dump($resultat);

?>