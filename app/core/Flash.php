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
     * @param string|null $type Optionnel, pour recuperer seulement un type de message
     * @return array|string
     */
    public static function get(?string $type = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if ($type === null) {
            $messages = $_SESSION['flash'] ?? [];
            unset($_SESSION['flash']);
            return $messages;
        }
        
        // Recuperer seulement les messages d'un type specifique
        $messages = $_SESSION['flash'] ?? [];
        $filtered = array_filter($messages, fn($m) => $m['type'] === $type);
        
        // Supprimer seulement les messages de ce type
        $_SESSION['flash'] = array_filter($messages, fn($m) => $m['type'] !== $type);
        
        if (empty($_SESSION['flash'])) {
            unset($_SESSION['flash']);
        }
        
        // Retourner le premier message ou le tableau complet
        $filtered = array_values($filtered);
        return count($filtered) > 0 ? $filtered[0]['message'] : '';
    }

    /**
     * Verifie s'il y a des messages flash
     * 
     * @param string|null $type Optionnel, pour verifier seulement un type de message
     * @return bool
     */
    public static function has(?string $type = null): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if ($type === null) {
            return !empty($_SESSION['flash']);
        }
        
        // Verifier s'il y a des messages d'un type specifique
        $messages = $_SESSION['flash'] ?? [];
        return !empty(array_filter($messages, fn($m) => $m['type'] === $type));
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
