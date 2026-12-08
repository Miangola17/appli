<?php

use app\controllers\EmpruntController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$empruntController = new EmpruntController($app);

// Routes emprunts (necessitent d'etre connecte)
// Les roles autorises : administrateur, gestionnaire, bibliothecaire (utilisateur)
$router->group('/emprunts', function() use ($router, $empruntController) {
    $router->get('/', [$empruntController, 'index']);
    $router->get('/nouveau', [$empruntController, 'create']);
    $router->get('/@id', [$empruntController, 'show']);
    $router->post('/', [$empruntController, 'store']);
    $router->post('/@id/retour', [$empruntController, 'return']);
    $router->post('/@id/annuler', [$empruntController, 'cancel']);
}, [ AuthMiddleware::class, new RoleMiddleware(['administrateur', 'gestionnaire', 'utilisateur']) ]);
