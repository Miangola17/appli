<?php

use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$authController = new AuthController($app);

// Routes d'authentification (publiques)
$router->get('/inscription', [$authController, 'showRegister']);
$router->post('/inscription', [$authController, 'handleRegister']);
$router->get('/connexion', [$authController, 'showLogin']);
$router->post('/connexion', [$authController, 'handleLogin']);

// Routes protegees (necessitent d'etre connecte)
$router->group('', function() use ($router, $authController) {
    $router->get('/deconnexion', [$authController, 'logout']);
    $router->post('/deconnexion', [$authController, 'logout']);
}, [ AuthMiddleware::class ]);

// Routes mot de passe oublie
$router->get('/mot-de-passe-oublie', [$authController, 'showForgotPassword']);
$router->post('/mot-de-passe-oublie', [$authController, 'handleForgotPassword']);
$router->get('/reinitialiser-mot-de-passe/@token', [$authController, 'showResetPassword']);
$router->post('/reinitialiser-mot-de-passe/@token', [$authController, 'handleResetPassword']);

// Route verification email
$router->get('/verifier-email/@token', [$authController, 'verifyEmail']);
