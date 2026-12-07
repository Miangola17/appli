<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\Validator;
use flight\Engine;

/**
 * ProfileController - Gestion du profil utilisateur et des parametres
 */
class ProfileController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Affiche la page de profil et parametres
     */
    public function index(): void
    {
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $this->app->redirect('/connexion');
            return;
        }

        $user = Auth::user();

        // Decoder les preferences
        $preferences = [];
        if (!empty($user['preferences'])) {
            $preferences = json_decode($user['preferences'], true) ?? [];
        }

        $this->app->render('profile/index', [
            'user' => $user,
            'preferences' => $preferences,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Met a jour le profil et les parametres
     */
    public function update(): void
    {
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        $userId = Auth::id();
        $data = $this->app->request()->data;

        // Recuperer l'utilisateur actuel
        $stmt = $this->app->db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            Flash::error('Utilisateur introuvable.');
            $this->app->redirect('/profil');
            return;
        }

        // Mise a jour du nom
        if (isset($data['nom'])) {
            $stmt = $this->app->db()->prepare('UPDATE users SET nom = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$data['nom'], date('Y-m-d H:i:s'), $userId]);
        }

        // Mise a jour de l'email (requiert le mot de passe actuel)
        if (isset($data['email']) && $data['email'] !== $user['email']) {
            if (empty($data['current_password'])) {
                Flash::error('Le mot de passe actuel est requis pour changer l\'email.');
                $this->app->redirect('/profil');
                return;
            }

            if (!password_verify($data['current_password'], $user['password_hash'])) {
                Flash::error('Mot de passe actuel incorrect.');
                $this->app->redirect('/profil');
                return;
            }

            $stmt = $this->app->db()->prepare('UPDATE users SET email = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$data['email'], date('Y-m-d H:i:s'), $userId]);
        }

        // Mise a jour du mot de passe
        if (!empty($data['new_password'])) {
            if (empty($data['current_password'])) {
                Flash::error('Le mot de passe actuel est requis pour changer de mot de passe.');
                $this->app->redirect('/profil');
                return;
            }

            if (!password_verify($data['current_password'], $user['password_hash'])) {
                Flash::error('Mot de passe actuel incorrect.');
                $this->app->redirect('/profil');
                return;
            }

            if ($data['new_password'] !== ($data['password_confirm'] ?? '')) {
                Flash::error('La confirmation du mot de passe ne correspond pas.');
                $this->app->redirect('/profil');
                return;
            }

            if (strlen($data['new_password']) < 8) {
                Flash::error('Le mot de passe doit contenir au moins 8 caracteres.');
                $this->app->redirect('/profil');
                return;
            }

            $passwordHash = password_hash($data['new_password'], PASSWORD_DEFAULT);
            $stmt = $this->app->db()->prepare('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$passwordHash, date('Y-m-d H:i:s'), $userId]);

            // Regenerer la session apres changement de mot de passe
            session_regenerate_id(true);
        }

        // Mise a jour des preferences
        $preferences = [
            'lignes_par_page' => (int)($data['lignes_par_page'] ?? 10),
            'theme' => $data['theme'] ?? 'light',
            'langue' => $data['langue'] ?? 'fr',
            'notification_retards' => isset($data['notification_retards']) ? 1 : 0
        ];

        $preferencesJson = json_encode($preferences);
        $stmt = $this->app->db()->prepare('UPDATE users SET preferences = ?, updated_at = ? WHERE id = ?');
        $stmt->execute([$preferencesJson, date('Y-m-d H:i:s'), $userId]);

        // Mettre a jour la session
        $_SESSION['user']['nom'] = $data['nom'] ?? $user['nom'];
        $_SESSION['user']['email'] = $data['email'] ?? $user['email'];
        $_SESSION['user']['preferences'] = $preferencesJson;

        Flash::success('Votre profil a ete mis a jour avec succes.');
        $this->app->redirect('/profil');
    }
}
