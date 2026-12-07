<?php

namespace app\middlewares;

use app\core\Auth;
use app\core\Flash;
use flight\Engine;

/**
 * RoleMiddleware - Verifie que l'utilisateur a le role requis
 * 
 * Redirige vers une page 403 si l'utilisateur n'a pas les droits necessaires
 */
class RoleMiddleware
{
    protected Engine $app;
    protected array $allowedRoles;

    /**
     * Cree une nouvelle instance du middleware de role
     * 
     * @param Engine $app L'instance Flight
     * @param string|array $roles Le ou les roles autorises
     */
    public function __construct(Engine $app, $roles)
    {
        $this->app = $app;
        $this->allowedRoles = is_array($roles) ? $roles : [$roles];
    }

    /**
     * Execute le middleware
     * 
     * @param array $params Les parametres de route
     * @return void
     */
    public function before(array $params): void
    {
        // D'abord verifier si connecte
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $this->app->redirect('/connexion');
            exit;
        }

        // Ensuite verifier le role
        $user = Auth::user();
        
        if (!in_array($user['role'], $this->allowedRoles, true)) {
            $this->app->response()->status(403);
            $this->app->render('errors/403', [
                'message' => 'Acces refuse. Vous n\'avez pas les droits necessaires pour acceder a cette page.',
                'user_role' => $user['role'],
                'required_roles' => $this->allowedRoles
            ]);
            exit;
        }
    }
}
