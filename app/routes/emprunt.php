<?php

use app\controllers\EmpruntController;
use app\middlewares\EmailVerifieMiddleware;
use app\middlewares\RoleMiddleware;

/**
 * Emprunts : bibliothecaire et plus. La propriete (un bibliothecaire ne gere que
 * ses emprunts) et la suppression (gestionnaire) sont verifiees dans le controleur.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$emprunts = new EmpruntController($app);

$router->group('/emprunts', function ($router) use ($emprunts) {
    $router->get('', [$emprunts, 'index']);
    $router->get('/nouveau', [$emprunts, 'create']);
    $router->post('', [$emprunts, 'store']);
    $router->get('/@id:[0-9]+', [$emprunts, 'show']);
    $router->post('/@id:[0-9]+/retour', [$emprunts, 'returnBooks']);
    $router->post('/@id:[0-9]+/annuler', [$emprunts, 'cancel']);
    $router->post('/@id:[0-9]+/supprimer', [$emprunts, 'delete']);
}, [new RoleMiddleware('utilisateur'), new EmailVerifieMiddleware()]);
