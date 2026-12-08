<?php

namespace app\core;

/**
 * Form - conserve la saisie et les erreurs d'un formulaire a travers la redirection
 * (Post/Redirect/Get) : apres une erreur, le formulaire est re-affiche avec la saisie
 * de l'utilisateur (sauf mots de passe) et un message a cote de chaque champ fautif.
 */
class Form
{
    private static array $old = [];
    private static array $errors = [];

    /** A appeler avant la redirection vers le formulaire */
    public static function fail(array $input, array $errors, string $message = 'Le formulaire contient des erreurs : corrigez les champs signalés.'): void
    {
        foreach (array_keys($input) as $key) {
            if (stripos((string) $key, 'password') !== false || $key === Csrf::FIELD_NAME) {
                unset($input[$key]);
            }
        }
        $_SESSION['_old'] = $input;
        $_SESSION['_errors'] = $errors;
        Flash::error($message);
    }

    /** Appele par View::page() : recupere puis efface les donnees de la session */
    public static function load(): void
    {
        self::$old = $_SESSION['_old'] ?? [];
        self::$errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_old'], $_SESSION['_errors']);
    }

    public static function old(string $key, $default = '')
    {
        return array_key_exists($key, self::$old) ? self::$old[$key] : $default;
    }

    public static function hasOld(): bool
    {
        return self::$old !== [];
    }

    public static function error(string $key): ?string
    {
        return self::$errors[$key] ?? null;
    }

    public static function errors(): array
    {
        return self::$errors;
    }
}
