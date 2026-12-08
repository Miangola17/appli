<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\Validator;
use flight\Engine;

/**
 * ProfileController - Gestion du profil utilisateur
 */
class ProfileController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Affiche le profil
     */
    public function index(): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        $user = Auth::user();

        // Parser les preferences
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
     * Met a jour le profil
     */
    public function update(): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        $data = $this->app->request()->data;
        $user = Auth::user();

        // Si changement d'email ou mot de passe, verifier l'ancien mot de passe
        if (isset($data['email']) && $data['email'] !== $user['email']) {
            if (empty($data['old_password'])) {
                Flash::error('Pour changer d\'email, vous devez fournir votre mot de passe actuel.');
                $this->app->redirect('/profil');
                return;
            }

            if (!password_verify($data['old_password'], $user['password'])) {
                Flash::error('Mot de passe actuel incorrect.');
                $this->app->redirect('/profil');
                return;
            }
        }

        if (!empty($data['new_password'])) {
            if (empty($data['old_password'])) {
                Flash::error('Pour changer de mot de passe, vous devez fournir votre mot de passe actuel.');
                $this->app->redirect('/profil');
                return;
            }

            if (!password_verify($data['old_password'], $user['password'])) {
                Flash::error('Mot de passe actuel incorrect.');
                $this->app->redirect('/profil');
                return;
            }

            $validator = new Validator($data);
            $validator->minLength('new_password', 8);
            $validator->match('new_password', $data['confirm_password'] ?? '');

            if ($validator->fails()) {
                Flash::error('Mot de passe invalide (minimum 8 caracteres).');
                $this->app->redirect('/profil');
                return;
            }

            $passwordHash = password_hash($data['new_password'], PASSWORD_DEFAULT);

            $stmt = $this->app->db()->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$passwordHash, $user['id']]);

            // Regenerer la session
            session_regenerate_id(true);
            $_SESSION['user']['password'] = $passwordHash;

            Flash::success('Mot de passe modifie avec succes.');
        }

        // Mise a jour de l'email
        if (isset($data['email']) && $data['email'] !== $user['email']) {
            $validator = new Validator($data);
            $validator->email('email');

            if ($validator->fails()) {
                Flash::error('Email invalide.');
                $this->app->redirect('/profil');
                return;
            }

            $stmt = $this->app->db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $stmt->execute([$data['email'], $user['id']]);
            if ($stmt->fetch()) {
                Flash::error('Cet email est deja utilise.');
                $this->app->redirect('/profil');
                return;
            }

            $stmt = $this->app->db()->prepare('UPDATE users SET email = ? WHERE id = ?');
            $stmt->execute([$data['email'], $user['id']]);

            $_SESSION['user']['email'] = $data['email'];
            Flash::success('Email modifie avec succes.');
        }

        // Mise a jour du nom
        if (isset($data['nom'])) {
            $stmt = $this->app->db()->prepare('UPDATE users SET nom = ? WHERE id = ?');
            $stmt->execute([$data['nom'], $user['id']]);

            $_SESSION['user']['nom'] = $data['nom'];
        }

        // Mise a jour des preferences
        $preferences = [
            'notifications_email' => isset($data['notifications_email']),
            'theme' => $data['theme'] ?? 'light'
        ];

        $stmt = $this->app->db()->prepare('UPDATE users SET preferences = ? WHERE id = ?');
        $stmt->execute([json_encode($preferences), $user['id']]);

        $_SESSION['user']['preferences'] = json_encode($preferences);

        Flash::success('Profil mis a jour avec succes.');
        $this->app->redirect('/profil');
    }
}
