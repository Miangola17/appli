<?php

use app\controllers\ProfileController;
use app\middlewares\AuthMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$profileController = new ProfileController($app);

// Routes profil (necessitent d'etre connecte)
$router->group('/profil', function() use ($router, $profileController) {
    $router->get('/', [$profileController, 'index']);
    $router->post('/', [$profileController, 'update']);
}, [ AuthMiddleware::class ]);
