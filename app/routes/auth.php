<?php

use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;

/**
 * Comptes : routes publiques (visiteur) + deconnexion.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$auth = new AuthController($app);

$router->get('/inscription', [$auth, 'register']);
$router->post('/inscription', [$auth, 'handleRegister']);
$router->get('/connexion', [$auth, 'login']);
$router->post('/connexion', [$auth, 'handleLogin']);
$router->get('/mot-de-passe-oublie', [$auth, 'forgotPassword']);
$router->post('/mot-de-passe-oublie', [$auth, 'handleForgotPassword']);
$router->get('/reinitialisation-mot-de-passe', [$auth, 'resetPassword']);
$router->post('/reinitialisation-mot-de-passe', [$auth, 'handleResetPassword']);
$router->get('/verification-email', [$auth, 'verifyEmail']);
$router->post('/verification-email/renvoyer', [$auth, 'resendVerification'])->addMiddleware(new AuthMiddleware());

// Deconnexion en POST (avec jeton CSRF) : un simple lien ne peut pas deconnecter quelqu'un
$router->post('/deconnexion', [$auth, 'logout'])->addMiddleware(new AuthMiddleware());
