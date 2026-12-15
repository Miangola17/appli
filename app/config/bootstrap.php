<?php

/*
 * Bootstrap : charge tout ce dont chaque requete a besoin
 * (autoload, .env, config, session, services, gestion des erreurs, routes).
 */

use app\core\Auth;
use app\core\Env;
use app\core\View;

$ds = DIRECTORY_SEPARATOR;
$rootDir = dirname(__DIR__, 2);

require $rootDir . $ds . 'vendor' . $ds . 'autoload.php';

if (file_exists(__DIR__ . $ds . 'config.php') === false) {
    Flight::halt(500, 'Fichier app/config/config.php manquant : copier app/config/config_sample.php.');
}

$app = Flight::app();

// Le chargeur de classes de Flight : app\core\Auth => app/core/Auth.php
$app->path($rootDir);

// Variables d'environnement (.env non versionne, .env.example versionne)
require_once $rootDir . $ds . 'app' . $ds . 'core' . $ds . 'Env.php';
Env::load($rootDir . $ds . '.env');

$config = require __DIR__ . $ds . 'config.php';
$app->set('app.config', $config);
$app->set('app.debug', (bool) $config['app']['debug']);

require __DIR__ . $ds . 'services.php';
require $rootDir . $ds . 'app' . $ds . 'core' . $ds . 'helpers.php';

/*
 * Session PHP (choix justifie dans le README : appli rendue cote serveur,
 * pas d'API consommee par un client tiers => session plutot que JWT).
 */
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('bibli_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) $config['session']['lifetime']);
    session_start();
}

// Formulaire envoye par app.js : on donne l'adresse au lieu de rediriger,
// c'est le navigateur qui change de page
$app->map('redirect', function (string $url, int $code = 303) use ($app) {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        $app->response()->clearBody()->status(200)->header('X-Redirect', $url)->send();
        return;
    }
    $app->_redirect($url, $code);
});

// En-tetes de securite sur toutes les reponses
$app->before('start', function () use ($app) {
    $response = $app->response();
    $response->header('X-Frame-Options', 'SAMEORIGIN');
    $response->header('X-Content-Type-Options', 'nosniff');
    $response->header('Referrer-Policy', 'same-origin');
    $response->header('Permissions-Policy', 'geolocation=(), camera=(), microphone=()');
    if (!$app->get('app.debug')) {
        // Pas de script en ligne dans nos vues : tout est dans /assets/js/app.js
        $response->header('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; frame-ancestors 'self'");
    }
});

// Page 404 (route inconnue)
$app->map('notFound', function () use ($app) {
    if (str_starts_with($app->request()->url, '/api')) {
        Flight::halt(404, json_encode(['erreur' => 'Route introuvable']));
        return;
    }
    $app->response()->status(404);
    View::page('errors/404', ['title' => 'Page introuvable']);
});

// Page 500 : message generique pour l'utilisateur, details dans le log
$app->map('error', function (\Throwable $e) use ($app) {
    error_log(sprintf('[%s] %s in %s:%d%s%s', date('c'), $e->getMessage(), $e->getFile(), $e->getLine(), PHP_EOL, $e->getTraceAsString()));
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $app->response()->clear();
    $app->response()->status(500);
    try {
        View::page('errors/500', ['title' => 'Erreur serveur']);
    } catch (\Throwable $ignored) {
        echo '<h1>Erreur serveur</h1><p>Une erreur inattendue est survenue. Reessayez plus tard.</p>';
    }
    $app->response()->send();
});

// Expiration de session pour inactivite (verifiee a chaque requete)
Auth::touch((int) $config['session']['lifetime']);

// Chargement automatique de tous les fichiers de routes
foreach (glob($rootDir . $ds . 'app' . $ds . 'routes' . $ds . '*.php') as $routeFile) {
    $router = $app->router();
    require $routeFile;
}

// Chargement des routes API
if (file_exists($rootDir . $ds . 'app' . $ds . 'api' . $ds . 'routes.php')) {
    require $rootDir . $ds . 'app' . $ds . 'api' . $ds . 'routes.php';
}

$app->start();
