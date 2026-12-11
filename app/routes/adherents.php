<?php

use app\controllers\AdherentController;
use app\middlewares\EmailVerifieMiddleware;
use app\middlewares\RoleMiddleware;

/**
 * Adherents : bibliothecaire et plus (la suppression est reverifiee dans le controleur : gestionnaire).
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$adherents = new AdherentController($app);

$router->group('/adherents', function ($router) use ($adherents) {
    $router->get('', [$adherents, 'index']);
    $router->get('/nouveau', [$adherents, 'create']);
    $router->post('', [$adherents, 'store']);
    $router->get('/@id:[0-9]+', [$adherents, 'show']);
    $router->get('/@id:[0-9]+/modifier', [$adherents, 'edit']);
    $router->post('/@id:[0-9]+', [$adherents, 'update']);
    $router->post('/@id:[0-9]+/supprimer', [$adherents, 'delete']);
}, [new RoleMiddleware('utilisateur'), new EmailVerifieMiddleware()]);
