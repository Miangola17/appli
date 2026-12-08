<?php

use app\controllers\EmpruntController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$empruntController = new EmpruntController($app);

// Routes emprunts (necessitent d'etre connecte)
$router->group('/emprunts', function() use ($router, $empruntController) {
    $router->get('/', [$empruntController, 'index']);
    $router->get('/nouveau', [$empruntController, 'create']);
    $router->get('/@id:[0-9]+', [$empruntController, 'show']);
    $router->post('/', [$empruntController, 'store']);
    $router->post('/@id:[0-9]+/retour', [$empruntController, 'return']);
    $router->post('/@id:[0-9]+/annuler', [$empruntController, 'cancel']);
}, [ AuthMiddleware::class ]);
