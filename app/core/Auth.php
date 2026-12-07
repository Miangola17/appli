<?php

namespace app\core;

use flight\Engine;

/**
 * Auth - Gestion de l'authentification et de l'autorisation
 * 
 * Methodes statiques pour gerer la session utilisateur et verifier les droits
 */
class Auth
{
    /**
     * Recupere l'utilisateur connecte depuis la session
     * 
     * @return array|null Les donnees de l'utilisateur ou null si non connecte
     */
    public static function user(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return $_SESSION['user'] ?? null;
    }

    /**
     * Verifie si un utilisateur est connecte
     * 
     * @return bool
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Verifie si l'utilisateur connecte a un role specifique
     * 
     * @param string $role Le role a verifier
     * @return bool
     */
    public static function hasRole(string $role): bool
    {
        $user = self::user();
        return $user !== null && $user['role'] === $role;
    }

    /**
     * Verifie si l'utilisateur connecte a l'un des roles specifies
     * 
     * @param array $roles Les roles acceptes
     * @return bool
     */
    public static function hasAnyRole(array $roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    /**
     * Connecte un utilisateur (stocke dans la session)
     * 
     * @param array $user Les donnees de l'utilisateur
     * @return void
     */
    public static function login(array $user): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $user['id'];
    }

    /**
     * Deconnecte l'utilisateur
     * 
     * @return void
     */
    public static function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        session_destroy();
    }

    /**
     * Redirige vers la page de connexion si l'utilisateur n'est pas connecte
     * 
     * @param Engine $app L'instance Flight
     * @return void
     */
    public static function requireLogin(Engine $app): void
    {
        if (!self::check()) {
            Flash::add('error', 'Vous devez etre connecte pour acceder a cette page.');
            $app->redirect('/connexion');
            exit;
        }
    }

    /**
     * Redirige vers une page 403 si l'utilisateur n'a pas le role requis
     * 
     * @param Engine $app L'instance Flight
     * @param string|array $roles Le ou les roles requis
     * @return void
     */
    public static function requireRole(Engine $app, $roles): void
    {
        self::requireLogin($app);
        
        $user = self::user();
        $allowedRoles = is_array($roles) ? $roles : [$roles];
        
        if (!in_array($user['role'], $allowedRoles, true)) {
            $app->halt(403, 'Acces refuse. Vous n\'avez pas les droits necessaires.');
        }
    }

    /**
     * Recupere l'ID de l'utilisateur connecte
     * 
     * @return int|null
     */
    public static function id(): ?int
    {
        $user = self::user();
        return $user['id'] ?? null;
    }
}
