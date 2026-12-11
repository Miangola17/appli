<?php

use app\controllers\AdminUserController;
use app\middlewares\EmailVerifieMiddleware;
use app\middlewares\RoleMiddleware;

/**
 * Administration des comptes : administrateur uniquement.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$adminUsers = new AdminUserController($app);

$router->group('/admin/utilisateurs', function ($router) use ($adminUsers) {
    $router->get('', [$adminUsers, 'index']);
    $router->post('/@id:[0-9]+/role', [$adminUsers, 'updateRole']);
    $router->post('/@id:[0-9]+/activation', [$adminUsers, 'toggleActive']);
}, [new RoleMiddleware('administrateur'), new EmailVerifieMiddleware()]);
