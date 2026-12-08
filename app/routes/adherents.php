<?php

use app\controllers\AdherentController;
use app\middlewares\AuthMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$adherentController = new AdherentController($app);

// Routes adherents (necessitent d'etre connecte)
$router->group('/adherents', function() use ($router, $adherentController) {
    $router->get('/', [$adherentController, 'index']);
    $router->get('/nouveau', [$adherentController, 'create']);
    $router->post('/', [$adherentController, 'store']);
    $router->get('/@id:[0-9]+', [$adherentController, 'show']);
    $router->get('/@id:[0-9]+/modifier', [$adherentController, 'edit']);
    $router->post('/@id:[0-9]+', [$adherentController, 'update']);
    $router->post('/@id:[0-9]+/supprimer', [$adherentController, 'delete']);
}, [ AuthMiddleware::class ]);
