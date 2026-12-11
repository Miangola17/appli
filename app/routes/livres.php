<?php

use app\controllers\LivreController;
use app\middlewares\EmailVerifieMiddleware;
use app\middlewares\RoleMiddleware;

/**
 * Livres : lecture bibliothecaire et plus ; ecriture gestionnaire et plus.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$livres = new LivreController($app);

$router->group('/livres', function ($router) use ($livres) {
    $router->get('', [$livres, 'index']);
    $router->get('/@id:[0-9]+', [$livres, 'show']);
}, [new RoleMiddleware('utilisateur'), new EmailVerifieMiddleware()]);

$router->group('/livres', function ($router) use ($livres) {
    $router->get('/nouveau', [$livres, 'create']);
    $router->post('', [$livres, 'store']);
    $router->get('/@id:[0-9]+/modifier', [$livres, 'edit']);
    $router->post('/@id:[0-9]+', [$livres, 'update']);
    $router->post('/@id:[0-9]+/supprimer', [$livres, 'delete']);
}, [new RoleMiddleware('gestionnaire'), new EmailVerifieMiddleware()]);
