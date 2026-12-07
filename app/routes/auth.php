<?php

use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$authController = new AuthController($app);

// Routes d'authentification (publiques)
$router->get('/inscription', [$authController, 'register']);
$router->post('/inscription', [$authController, 'handleRegister']);
$router->get('/connexion', [$authController, 'login']);
$router->post('/connexion', [$authController, 'handleLogin']);

// Routes protegees (necessitent d'etre connecte)
$router->group('', function() use ($router, $authController) {
    $router->get('/deconnexion', [$authController, 'logout']);
    $router->post('/deconnexion', [$authController, 'logout']);
}, [ AuthMiddleware::class ]);

// Routes mot de passe oublie
$router->get('/mot-de-passe-oublie', [$authController, 'forgotPassword']);
$router->post('/mot-de-passe-oublie', [$authController, 'handleForgotPassword']);
$router->get('/reinitialisation-mot-de-passe', [$authController, 'resetPassword']);
$router->post('/reinitialisation-mot-de-passe', [$authController, 'handleResetPassword']);

// Route verification email
$router->get('/verification-email', [$authController, 'verifyEmail']);
