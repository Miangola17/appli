<?php

namespace app\core;

/**
 * Env - lecture minimale du fichier .env (cle=valeur, # pour les commentaires).
 * Les secrets ne sont jamais ecrits dans le code.
 */
class Env
{
    private static array $values = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");
            self::$values[$key] = $value;
        }
    }

    public static function get(string $key, $default = null)
    {
        // Une vraie variable d'environnement est prioritaire sur le fichier .env
        $env = getenv($key);
        if ($env !== false) {
            return $env;
        }
        return array_key_exists($key, self::$values) ? self::$values[$key] : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null || $value === '') {
            return $default;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }
}
