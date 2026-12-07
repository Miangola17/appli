<?php

namespace app\core;

/**
 * Flash - Gestion des messages flash (succes, erreur, info)
 * 
 * Les messages sont stockes en session et affiches une seule fois
 */
class Flash
{
    /**
     * Ajoute un message flash
     * 
     * @param string $type Le type de message (success, error, info, warning)
     * @param string $message Le contenu du message
     * @return void
     */
    public static function add(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['flash'])) {
            $_SESSION['flash'] = [];
        }
        
        $_SESSION['flash'][] = [
            'type' => $type,
            'message' => $message
        ];
    }

    /**
     * Recupere tous les messages flash et les supprime de la session
     * 
     * @return array
     */
    public static function get(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        
        return $messages;
    }

    /**
     * Verifie s'il y a des messages flash
     * 
     * @return bool
     */
    public static function has(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return !empty($_SESSION['flash']);
    }

    /**
     * Ajoute un message de succes
     * 
     * @param string $message
     * @return void
     */
    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    /**
     * Ajoute un message d'erreur
     * 
     * @param string $message
     * @return void
     */
    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    /**
     * Ajoute un message d'information
     * 
     * @param string $message
     * @return void
     */
    public static function info(string $message): void
    {
        self::add('info', $message);
    }

    /**
     * Ajoute un message d'avertissement
     * 
     * @param string $message
     * @return void
     */
    public static function warning(string $message): void
    {
        self::add('warning', $message);
    }
}
