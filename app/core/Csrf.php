<?php

namespace app\core;

/**
 * Csrf - Protection contre les attaques CSRF (Cross-Site Request Forgery)
 * 
 * Genere et verifie les jetons CSRF pour les formulaires POST
 */
class Csrf
{
    /**
     * Nom du champ de formulaire pour le jeton CSRF
     */
    public const FIELD_NAME = '_csrf_token';

    /**
     * Nom de la session pour stocker le jeton
     */
    private const SESSION_KEY = '_csrf_token';

    /**
     * Durée de validité du jeton en secondes (1 heure)
     */
    private const TOKEN_LIFETIME = 3600;

    /**
     * Genere un nouveau jeton CSRF
     * 
     * @return string Le jeton genere
     */
    public static function generate(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY] = [
            'token' => $token,
            'expires' => time() + self::TOKEN_LIFETIME
        ];
        
        return $token;
    }

    /**
     * Recupere le jeton CSRF actuel (en genere un nouveau si inexistant)
     * 
     * @return string
     */
    public static function get(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[self::SESSION_KEY]) || self::isExpired()) {
            return self::generate();
        }
        
        return $_SESSION[self::SESSION_KEY]['token'];
    }

    /**
     * Verifie si le jeton actuel est expire
     * 
     * @return bool
     */
    private static function isExpired(): bool
    {
        return !isset($_SESSION[self::SESSION_KEY]['expires']) || 
               $_SESSION[self::SESSION_KEY]['expires'] < time();
    }

    /**
     * Verifie un jeton CSRF soumis
     * 
     * @param string $token Le jeton a verifier
     * @return bool
     */
    public static function verify(string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[self::SESSION_KEY])) {
            return false;
        }
        
        if (self::isExpired()) {
            unset($_SESSION[self::SESSION_KEY]);
            return false;
        }
        
        $valid = hash_equals($_SESSION[self::SESSION_KEY]['token'], $token);
        
        // Regenerer le jeton apres verification pour eviter la reutilisation
        if ($valid) {
            self::generate();
        }
        
        return $valid;
    }

    /**
     * Verifie le jeton CSRF depuis la requete POST
     * 
     * @return bool
     */
    public static function check(): bool
    {
        $token = $_POST[self::FIELD_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        
        if (empty($token)) {
            return false;
        }
        
        return self::verify($token);
    }

    /**
     * Genere le champ HTML cache pour le formulaire
     * 
     * @return string Le HTML du champ input
     */
    public static function field(): string
    {
        $token = self::get();
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Genere le champ HTML cache avec attributs supplementaires
     * 
     * @param array $attrs Attributs HTML supplementaires
     * @return string
     */
    public static function fieldWithAttrs(array $attrs = []): string
    {
        $token = self::get();
        $attrString = '';
        
        foreach ($attrs as $key => $value) {
            $attrString .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
        }
        
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="' . htmlspecialchars($token) . '"' . $attrString . '>';
    }
}
