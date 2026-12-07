<?php

use app\controllers\TrashController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$trashController = new TrashController($app);

// Routes corbeille (necessitent d'etre connecte)
// Suppression definitive reservee au gestionnaire/admin
$router->group('/corbeille', function() use ($router, $trashController) {
    $router->get('/', [$trashController, 'index']);
    $router->post('/restaurer', [$trashController, 'restore']);
    $router->post('/supprimer', [$trashController, 'delete']);
}, [ AuthMiddleware::class ]);
