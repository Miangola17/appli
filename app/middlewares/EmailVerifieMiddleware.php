<?php

namespace app\middlewares;

use app\core\Auth;
use app\core\Flash;

/**
 * Compte non verifie : il peut consulter, mais pas enregistrer ni modifier.
 */
class EmailVerifieMiddleware
{
    public function before(array $params): void
    {
        if ((int) (Auth::user()['email_verifie'] ?? 0) === 1) {
            return;
        }
        // Tout ce qui modifie passe par POST. On bloque aussi les pages de formulaire
        // pour ne pas remplir un formulaire pour rien.
        $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $estFormulaire = preg_match('#/(nouveau|modifier)/?$#i', (string) $chemin);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !$estFormulaire) {
            return;
        }
        Flash::error('Vérifiez d\'abord votre adresse e-mail pour pouvoir enregistrer ou modifier.');
        \Flight::redirect('/profil', 303);
        exit;
    }
}
