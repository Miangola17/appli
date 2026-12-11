<?php

namespace app\services;

/**
 * MailService - Service d'envoi d'emails
 * 
 * En developpement, les emails sont ecrits dans un fichier log
 * au lieu d'etre reels envoyes.
 */
class MailService
{
    private string $logPath;

    private static function baseUrl(): string
    {
        return \Flight::get('app.config')['app']['url'] ?? 'http://localhost:8000';
    }

    public function __construct()
    {
        $this->logPath = __DIR__ . '/../../log/emails.log';
    }

    /**
     * Envoie un email (ou le log en developpement)
     * 
     * @param string $to Adresse email du destinataire
     * @param string $subject Sujet de l'email
     * @param string $body Corps de l'email
     * @return bool
     */
    public function send(string $to, string $subject, string $body): bool
    {
        // En developpement, on ecrit dans un log
        $logEntry = sprintf(
            "[%s] TO: %s | SUBJECT: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            str_repeat('-', 80),
            $body
        );

        // Creer le repertoire de log s'il n'existe pas
        $logDir = dirname($this->logPath);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        // Ecrire dans le fichier de log
        return file_put_contents($this->logPath, $logEntry, FILE_APPEND) !== false;
    }

    /**
     * Envoie l'email de reinitialisation de mot de passe
     * 
     * @param string $to Adresse email
     * @param string $token Token de reinitialisation
     * @return bool
     */
    public function sendPasswordReset(string $to, string $token): bool
    {
        $resetLink = self::baseUrl() . "/reinitialisation-mot-de-passe?token=" . $token;
        
        $subject = "Reinitialisation de votre mot de passe - Bibliotheque";
        $body = "Bonjour,\n\n" .
                 "Vous avez demande la reinitialisation de votre mot de passe.\n\n" .
                 "Cliquez sur le lien ci-dessous pour reinitialiser votre mot de passe :\n\n" .
                 $resetLink . "\n\n" .
                 "Ce lien expire dans 1 heure.\n\n" .
                 "Si vous n'avez pas demande cette reinitialisation, ignorez cet email.\n\n" .
                 "Cordialement,\n" .
                 "L'equipe de la bibliotheque";

        return $this->send($to, $subject, $body);
    }

    /**
     * Envoie l'email de verification d'adresse email
     * 
     * @param string $to Adresse email
     * @param string $token Token de verification
     * @return bool
     */
    public function sendEmailVerification(string $to, string $token): bool
    {
        $verifyLink = self::baseUrl() . "/verification-email?token=" . $token;
        
        $subject = "Verification de votre adresse email - Bibliotheque";
        $body = "Bonjour,\n\n" .
                 "Pour verifier cette adresse e-mail et l'associer a votre compte, cliquez sur le lien ci-dessous :\n\n" .
                 $verifyLink . "\n\n" .
                 "Ce lien expire dans 24 heures. Si vous avez demande un changement d'adresse, celui-ci ne sera applique qu'apres verification.\n\n" .
                 "Cordialement,\n" .
                 "L'equipe de la bibliotheque";

        return $this->send($to, $subject, $body);
    }
}
