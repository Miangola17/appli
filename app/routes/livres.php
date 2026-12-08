<?php

use app\controllers\LivreController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$livreController = new LivreController($app);

$router->group('/livres', function() use ($router, $livreController) {
    $router->get('/', [$livreController, 'index']);
    $router->get('/nouveau', [$livreController, 'create']);
    $router->post('/', [$livreController, 'store']);
    $router->get('/@id:[0-9]+', [$livreController, 'show']);
    $router->get('/@id:[0-9]+/modifier', [$livreController, 'edit']);
    $router->post('/@id:[0-9]+', [$livreController, 'update']);
    $router->post('/@id:[0-9]+/supprimer', [$livreController, 'delete']);
}, [AuthMiddleware::class, new RoleMiddleware(['administrateur', 'gestionnaire'])]);
