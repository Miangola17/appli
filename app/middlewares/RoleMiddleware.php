<?php

namespace app\middlewares;

use app\core\Auth;
use app\core\View;

/**
 * RoleMiddleware - la route exige un role minimum
 * (utilisateur < gestionnaire < administrateur).
 *
 * Le role est relu en base par Auth::user() : il ne vient jamais du formulaire,
 * d'un cookie ou de l'URL.
 */
class RoleMiddleware
{
    private string $minRole;

    public function __construct(string $minRole)
    {
        $this->minRole = $minRole;
    }

    public function before(array $params): void
    {
        (new AuthMiddleware())->before($params);
        if (Auth::atLeast($this->minRole)) {
            return;
        }
        $html = View::html('errors/403', [
            'title' => 'Accès refusé',
            'message' => 'Cette page est réservée au rôle « ' . Auth::roleLabel($this->minRole) . ' » ou supérieur. Votre rôle : « ' . Auth::roleLabel(Auth::role()) . ' ».',
        ]);
        \Flight::halt(403, $html);
    }
}
