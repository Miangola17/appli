<?php

/**
 * Helpers globaux de l'application
 * Ce fichier est inclus dans bootstrap.php
 */

if (!function_exists('e')) {
    /**
     * Helper d'échappement HTML
     * Échappe les caractères spéciaux pour éviter les injections XSS
     *
     * @param mixed $value La valeur à échapper
     * @return string La valeur échappée
     */
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('attr')) {
    /**
     * Helper d'échappement pour les attributs HTML
     * Similaire à e() mais optimisé pour les attributs
     *
     * @param mixed $value La valeur à échapper
     * @return string La valeur échappée
     */
    function attr($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('js')) {
    /**
     * Helper d'échappement pour JavaScript
     * Échappe les caractères pour une utilisation sécurisée dans du code JavaScript
     *
     * @param mixed $value La valeur à échapper
     * @return string La valeur échappée
     */
    function js($value): string
    {
        $value = (string) $value;
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace('"', '\\"', $value);
        $value = str_replace("'", "\\'", $value);
        $value = str_replace("\n", '\\n', $value);
        $value = str_replace("\r", '\\r', $value);
        $value = str_replace("\t", '\\t', $value);
        return $value;
    }
}

if (!function_exists('url')) {
    /**
     * Helper pour générer une URL absolue
     *
     * @param string $path Le chemin relatif
     * @return string L'URL absolue
     */
    function url(string $path = ''): string
    {
        $baseUrl = $_SERVER['REQUEST_SCHEME'] ?? 'http';
        $baseUrl .= '://';
        $baseUrl .= $_SERVER['HTTP_HOST'] ?? 'localhost';
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    /**
     * Helper pour générer l'URL d'un asset
     *
     * @param string $path Le chemin de l'asset
     * @return string L'URL de l'asset
     */
    function asset(string $path): string
    {
        return url('/assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('flash')) {
    /**
     * Helper pour ajouter un message flash
     * Note: nécessite que la classe Flash soit implémentée par Miangola
     *
     * @param string $type Le type du message (success, error, warning, info)
     * @param string $message Le message
     * @return void
     */
    function flash(string $type, string $message): void
    {
        if (class_exists('Flash')) {
            Flash::add($type, $message);
        } else {
            // Fallback: stocker en session
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['flash'])) {
                $_SESSION['flash'] = [];
            }
            $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
        }
    }
}

if (!function_exists('old')) {
    /**
     * Helper pour récupérer l'ancienne valeur d'un champ (après erreur de formulaire)
     *
     * @param string $key La clé du champ
     * @param mixed $default La valeur par défaut
     * @return mixed L'ancienne valeur ou la valeur par défaut
     */
    function old(string $key, $default = '')
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return $_SESSION['old'][$key] ?? $default;
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Helper pour générer un champ CSRF caché
     * Note: nécessite que la classe Csrf soit implémentée par Miangola
     *
     * @return string Le champ HTML
     */
    function csrf_field(): string
    {
        if (class_exists('Csrf')) {
            return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
        }
        return '';
    }
}

if (!function_exists('method_field')) {
    /**
     * Helper pour générer un champ HTTP method caché (pour PUT/DELETE)
     *
     * @param string $method La méthode HTTP
     * @return string Le champ HTML
     */
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}
