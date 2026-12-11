<?php

use app\controllers\CategorieController;
use app\middlewares\EmailVerifieMiddleware;
use app\middlewares\RoleMiddleware;

/**
 * Categories : lecture bibliothecaire et plus ; ecriture gestionnaire et plus.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$categories = new CategorieController($app);

$router->group('/categories', function ($router) use ($categories) {
    $router->get('', [$categories, 'index']);
    $router->get('/@id:[0-9]+', [$categories, 'show']);
}, [new RoleMiddleware('utilisateur'), new EmailVerifieMiddleware()]);

$router->group('/categories', function ($router) use ($categories) {
    $router->get('/nouveau', [$categories, 'create']);
    $router->post('', [$categories, 'store']);
    $router->get('/@id:[0-9]+/modifier', [$categories, 'edit']);
    $router->post('/@id:[0-9]+', [$categories, 'update']);
    $router->post('/@id:[0-9]+/supprimer', [$categories, 'delete']);
}, [new RoleMiddleware('gestionnaire'), new EmailVerifieMiddleware()]);
