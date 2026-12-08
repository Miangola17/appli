<?php

use flight\database\PdoWrapper;
use Tracy\Debugger;

/**
 * Services de l'application.
 *
 * @var array $config
 * @var \flight\Engine $app
 */

$logDir = $config['app']['log_dir'];
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('log_errors', '1');
ini_set('error_log', $logDir . DIRECTORY_SEPARATOR . 'php-errors.log');

if ($config['app']['debug'] && PHP_SAPI !== 'cli') {
    // Developpement : Tracy affiche les erreurs detaillees
    $app->set('flight.handle_errors', false);
    Debugger::enable(Debugger::Development);
    Debugger::$logDirectory = $logDir;
    Debugger::$strictMode = true;
} else {
    // Demonstration / production : jamais de detail technique a l'ecran
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

// Connexion SQLite : exceptions, cles etrangeres activees a chaque connexion
$app->register('db', PdoWrapper::class, ['sqlite:' . $config['database']['file_path'], null, null], function (PDO $db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 3000');
});
