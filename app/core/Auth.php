<?php

namespace app\core;

class Auth
{
    public const ROLES = ['utilisateur', 'gestionnaire', 'administrateur'];

    public const ROLE_LABELS = [
        'utilisateur' => 'Bibliothécaire',
        'gestionnaire' => 'Gestionnaire',
        'administrateur' => 'Administrateur',
    ];

    private const LEVELS = ['utilisateur' => 1, 'gestionnaire' => 2, 'administrateur' => 3];

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = $_SESSION['user_id'] ?? null;
        if (!$id) {
            return self::$user = null;
        }
        $user = Db::one('SELECT id, nom, email, pending_email, role, actif, email_verifie, preferences, created_at FROM users WHERE id = ?', [$id]);
        if ($user === null || (int) $user['actif'] !== 1) {
           
            unset($_SESSION['user_id']);
            return self::$user = null;
        }
        $user['prefs'] = self::decodePreferences($user['preferences']);
        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    /** @param string|string[] $roles */
    public static function hasRole($roles): bool
    {
        $role = self::role();
        return $role !== null && in_array($role, (array) $roles, true);
    }

    /** Vrai si le role courant est au moins $role dans la hierarchie */
    public static function atLeast(string $role): bool
    {
        $current = self::role();
        return $current !== null && self::LEVELS[$current] >= self::LEVELS[$role];
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_activity'] = time();
        Csrf::regenerate();
        self::$loaded = false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$user = null;
        self::$loaded = true;
    }

    
    public static function touch(int $lifetime): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['user_id'])) {
            return;
        }
        $last = $_SESSION['last_activity'] ?? time();
        if (time() - $last > $lifetime) {
            self::logout();
            session_start();
            Flash::info('Votre session a expiré après une période d\'inactivité. Reconnectez-vous.');
            return;
        }
        $_SESSION['last_activity'] = time();
    }

    public static function preference(string $key, $default = null)
    {
        return self::user()['prefs'][$key] ?? $default;
    }

    public static function decodePreferences(?string $json): array
    {
        $defaults = ['per_page' => 25, 'theme' => 'clair', 'alerte_retards' => 1, 'language' => 'fr'];
        $prefs = $json ? (json_decode($json, true) ?: []) : [];
        $prefs = array_merge($defaults, array_intersect_key($prefs, $defaults));
        if (!in_array($prefs['language'], ['fr', 'en'], true)) {
            $prefs['language'] = 'fr';
        }
        return $prefs;
    }

    public static function roleLabel(?string $role): string
    {
        return self::ROLE_LABELS[$role] ?? (string) $role;
    }

    
    public static function homeUrl(): string
    {
        if (!self::check()) {
            return '/';
        }
        return self::atLeast('gestionnaire') ? '/tableau-de-bord' : '/emprunts';
    }
}
