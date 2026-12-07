<?php

namespace sae\php;

class MailService
{
    public function envoyer(
        string $destinataire,
        string $sujet,
        string $contenu
    ): bool {

        if (!filter_var(
            $destinataire,
            FILTER_VALIDATE_EMAIL
        )) {
            return false;
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: Mon site <notifications@example.com>'
        ];

        $sujet = '=?UTF-8?B?' .
            base64_encode($sujet) . '?=';

        return mail(
            $destinataire,
            $sujet,
            $contenu,
            implode("\r\n", $headers)
        );
    }
}

?>