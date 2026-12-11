<?php

/*
 * Configuration de l'application.
 * Copier ce fichier en app/config/config.php (non versionne).
 * Les valeurs sensibles ou propres a la machine viennent du fichier .env.
 */

use app\core\Env;

date_default_timezone_set(Env::get('APP_TIMEZONE', 'Indian/Antananarivo'));
error_reporting(E_ALL);
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

$ds = DIRECTORY_SEPARATOR;
$rootDir = dirname(__DIR__, 2);
$dbPath = Env::get('DB_FILE_PATH', 'storage/database.sqlite');
if ($dbPath[0] !== '/' && !preg_match('/^[A-Za-z]:\\\\/', $dbPath)) {
    $dbPath = $rootDir . $ds . $dbPath;
}

/** @var \flight\Engine $app */
$app->set('flight.base_url', '/');
$app->set('flight.case_sensitive', false);
$app->set('flight.log_errors', false);
$app->set('flight.handle_errors', true);
$app->set('flight.views.path', $rootDir . $ds . 'app' . $ds . 'views');
$app->set('flight.views.extension', '.php');
$app->set('flight.content_length', false);

return [
    'app' => [
        'name' => Env::get('APP_NAME', 'Bibliothèque'),
        // false en demonstration : aucune trace technique affichee
        'debug' => Env::bool('APP_DEBUG', false),
        'url' => rtrim(Env::get('APP_URL', 'http://localhost:8000'), '/'),
        'log_dir' => $rootDir . $ds . 'log',
    ],
    'database' => [
        'file_path' => $dbPath,
    ],
    'session' => [
        // Duree d'inactivite avant deconnexion (secondes). OWASP Session Management Cheat Sheet : 15 a 30 min.
        'lifetime' => (int) Env::get('SESSION_LIFETIME', 1800),
    ],
    'security' => [
        // Blocage temporaire apres X echecs de connexion sur une fenetre de N secondes
        'login_max_attempts' => (int) Env::get('LOGIN_MAX_ATTEMPTS', 5),
        'login_window' => (int) Env::get('LOGIN_WINDOW', 900),
        // Mot de passe oublie : 3 demandes max en 15 min
        'reset_max_requests' => (int) Env::get('RESET_MAX_REQUESTS', 3),
        'reset_window' => (int) Env::get('RESET_WINDOW', 900),
        // Duree de validite des jetons (secondes)
        'reset_token_lifetime' => 3600,
        'verify_token_lifetime' => 86400,
    ],
    'loans' => [
        // Duree de pret par defaut (jours) et maximum autorise
        'default_days' => 14,
        'max_days' => 60,
    ],
];
