<?php

namespace app\middlewares;

use app\core\Auth;
use app\core\Flash;

/**
 * AuthMiddleware - la route exige d'etre connecte.
 */
class AuthMiddleware
{
    public function before(array $params): void
    {
        if (Auth::check()) {
            return;
        }
        // On memorise la page demandee pour y revenir apres la connexion
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? '/';
        }
        Flash::info('Connectez-vous pour accéder à cette page.');
        \Flight::redirect('/connexion', 303);
        exit;
    }
}
