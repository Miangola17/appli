<?php

use app\controllers\ProfileController;
use app\middlewares\RoleMiddleware;

/**
 * Profil et parametres : tout utilisateur connecte.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$profile = new ProfileController($app);

$router->group('/profil', function ($router) use ($profile) {
    $router->get('', [$profile, 'index']);
    $router->post('/informations', [$profile, 'updateInfo']);
    $router->post('/mot-de-passe', [$profile, 'updatePassword']);
    $router->post('/preferences', [$profile, 'updatePreferences']);
}, [new RoleMiddleware('utilisateur')]);
