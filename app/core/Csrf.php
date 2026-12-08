<?php

namespace app\core;


class Csrf
{
    public const FIELD_NAME = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            self::regenerate();
        }
        return $_SESSION['_csrf'];
    }

  
    public static function get(): string
    {
        return self::token();
    }

    public static function regenerate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function check(): bool
    {
        $sent = $_POST[self::FIELD_NAME] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($sent) && $sent !== '' && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $sent);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="' . e(self::token()) . '">';
    }
}
