<?php

use app\core\Auth;
use app\core\View;

/**
 * Accueil : visiteur = presentation + connexion ; connecte = ecran principal de son role.
 *
 * @var \flight\net\Router $router
 */
$router->get('/', function () {
    if (Auth::check()) {
        Flight::redirect(Auth::homeUrl(), 303);
        return;
    }
    View::page('home/visiteur', ['title' => 'Accueil']);
});
