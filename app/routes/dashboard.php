<?php

use app\controllers\DashboardController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$dashboardController = new DashboardController($app);

$router->group('/tableau-de-bord', function() use ($router, $dashboardController) {
    $router->get('/', [$dashboardController, 'index']);
}, [AuthMiddleware::class, new RoleMiddleware(['administrateur', 'gestionnaire'])]);
