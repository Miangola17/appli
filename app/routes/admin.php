<?php

use app\controllers\AdminUserController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$adminUserController = new AdminUserController($app);

// Routes admin (necessitent d'etre connecte et administrateur)
$router->group('/admin', function() use ($router, $adminUserController) {
    $router->group('/utilisateurs', function() use ($router, $adminUserController) {
        $router->get('/', [$adminUserController, 'index']);
        $router->get('/@id/edit/role', [$adminUserController, 'editRole']);
        $router->post('/@id/role', [$adminUserController, 'updateRole']);
        $router->post('/@id/toggle-active', [$adminUserController, 'toggleActive']);
    });
}, [ AuthMiddleware::class, RoleMiddleware::class . ':administrateur' ]);
