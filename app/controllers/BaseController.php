<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\View;
use flight\Engine;

/**
 * BaseController - outils communs a tous les controleurs.
 */
abstract class BaseController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /** Donnees POST nettoyees (chaines coupees) */
    protected function input(): array
    {
        $data = [];
        foreach ($_POST as $key => $value) {
            $data[$key] = is_string($value) ? trim($value) : $value;
        }
        return $data;
    }

    protected function render(string $view, array $data = []): void
    {
        View::page($view, $data);
    }

    protected function redirect(string $url): void
    {
        $this->app->redirect($url, 303);
    }

    /**
     * Verifie le jeton CSRF de la requete POST. En cas d'echec : message et
     * retour a la page precedente, rien n'est modifie.
     */
    protected function csrfOk(string $fallback = '/'): bool
    {
        if (Csrf::check()) {
            return true;
        }
        Flash::error('Le formulaire a expiré ou n\'est pas valide. Rechargez la page et réessayez.');
        $this->redirect($this->safeReferer($fallback));
        return false;
    }

    /** Ce formulaire a deja ete enregistre ? Alors on montre le resultat sans rien recreer */
    protected function dejaEnvoye(): bool
    {
        $numero = $_POST['_envoi'] ?? '';
        if (!is_string($numero) || !isset($_SESSION['_envois'][$numero])) {
            return false;
        }
        Flash::info('C\'était déjà enregistré : aucun doublon n\'a été créé.');
        $this->redirect($_SESSION['_envois'][$numero]);
        return true;
    }

    /** A appeler apres une creation reussie */
    protected function retenirEnvoi(string $url): void
    {
        $numero = $_POST['_envoi'] ?? '';
        if (is_string($numero) && $numero !== '') {
            $_SESSION['_envois'][$numero] = $url;
            // on garde seulement les 20 derniers
            $_SESSION['_envois'] = array_slice($_SESSION['_envois'], -20, null, true);
        }
    }

    /** Controle de role dans le controleur (en plus du middleware de la route) */
    protected function allow(string $minRole, string $message = 'Vous n\'avez pas les droits nécessaires pour cette action.'): bool
    {
        if (Auth::atLeast($minRole)) {
            return true;
        }
        View::forbidden($message);
        return false;
    }

    protected function safeReferer(string $fallback): string
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $parts = parse_url($ref);
        if ($ref && isset($parts['host']) && $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') === $host) {
            return ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        }
        return $fallback;
    }

    /** Valide un id de route (entier positif) */
    protected function id($value): ?int
    {
        return ctype_digit((string) $value) && (int) $value > 0 ? (int) $value : null;
    }
}
