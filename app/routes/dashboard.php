<?php

use app\controllers\DashboardController;
use app\middlewares\RoleMiddleware;

/**
 * Tableau de bord : gestionnaire et administrateur.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$dashboard = new DashboardController($app);

$router->get('/tableau-de-bord', [$dashboard, 'index'])->addMiddleware(new RoleMiddleware('gestionnaire'));
