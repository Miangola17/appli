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
    protected array $allowedRoles;

    /**
     * Cree une nouvelle instance du middleware de role
     *
     * @param string|array $roles Le ou les roles autorises
     */
    public function __construct($roles)
    {
        $this->allowedRoles = is_array($roles) ? $roles : explode(',', $roles);
        $this->allowedRoles = array_map('trim', $this->allowedRoles);
    }

    /**
     * Execute le middleware
     *
     * @param array $params Les parametres de route
     * @return void
     */
    public function before(array $params): void
    {
        $app = \Flight::app();

        // D'abord verifier si connecte
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $app->redirect('/connexion');
            exit;
        }

        // Ensuite verifier le role
        $user = Auth::user();

        if (!in_array($user['role'], $this->allowedRoles, true)) {
            $app->response()->status(403);
            $app->render('errors/403', [
                'message' => 'Acces refuse. Vous n\'avez pas les droits necessaires pour acceder a cette page.',
                'user_role' => $user['role'],
                'required_roles' => $this->allowedRoles
            ]);
            exit;
        }
    }
}
