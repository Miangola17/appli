<?php

use app\controllers\CategorieController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$categorieController = new CategorieController($app);

$router->group('/categories', function() use ($router, $categorieController) {
    $router->get('/', [$categorieController, 'index']);
    $router->get('/nouveau', [$categorieController, 'create']);
    $router->post('/', [$categorieController, 'store']);
    $router->get('/@id:[0-9]+', [$categorieController, 'show']);
    $router->get('/@id:[0-9]+/modifier', [$categorieController, 'edit']);
    $router->post('/@id:[0-9]+', [$categorieController, 'update']);
    $router->post('/@id:[0-9]+/supprimer', [$categorieController, 'delete']);
}, [AuthMiddleware::class, new RoleMiddleware(['administrateur', 'gestionnaire'])]);
