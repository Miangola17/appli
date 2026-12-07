<?php

namespace app\middlewares;

use app\core\Auth;
use app\core\Flash;
use flight\Engine;

/**
 * AuthMiddleware - Verifie que l'utilisateur est connecte
 * 
 * Redirige vers la page de connexion si l'utilisateur n'est pas authentifie
 */
class AuthMiddleware
{
    /**
     * Execute le middleware
     * 
     * @param array $params Les parametres de route
     * @return void
     */
    public function before(array $params): void
    {
        $app = Flight::app();
        
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $app->redirect('/connexion');
            exit;
        }
    }
}
