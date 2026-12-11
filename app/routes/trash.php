<?php

use app\controllers\TrashController;
use app\middlewares\EmailVerifieMiddleware;
use app\middlewares\RoleMiddleware;

/**
 * Corbeille : gestionnaire et plus (suppression definitive : administrateur, verifie dans le controleur).
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$trash = new TrashController($app);

$router->group('/corbeille', function ($router) use ($trash) {
    $router->get('', [$trash, 'index']);
    $router->post('/restaurer', [$trash, 'restore']);
    $router->post('/supprimer', [$trash, 'destroy']);
}, [new RoleMiddleware('gestionnaire'), new EmailVerifieMiddleware()]);
