<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\Validator;
use app\services\MailService;
use flight\Engine;

/**
 * AuthController - Gestion de l'authentification
 * 
 * Gere l'inscription, la connexion, la deconnexion et les fonctionnalites
 * liees a la securite des comptes utilisateurs.
 */
class AuthController
{
    private Engine $app;
    private int $maxLoginAttempts = 5;
    private int $loginAttemptCooldown = 900; // 15 minutes en secondes
    private int $sessionLifetime = 3600; // 1 heure en secondes
    private MailService $mailService;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->mailService = new MailService();
    }

    /**
     * Affiche le formulaire d'inscription
     */
    public function register(): void
    {
        $this->app->render('auth/register', [
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Traite le formulaire d'inscription
     */
    public function handleRegister(): void
    {
        Csrf::check();

        $nom = $this->app->request()->data['nom'] ?? '';
        $email = $this->app->request()->data['email'] ?? '';
        $password = $this->app->request()->data['password'] ?? '';
        $passwordConfirm = $this->app->request()->data['password_confirm'] ?? '';

        // Validation
        $data = [
            'nom' => $nom,
            'email' => $email,
            'password' => $password
        ];
        $validator = new Validator($data);
        $validator->required('nom');
        $validator->required('email');
        $validator->email('email');
        $validator->required('password');
        $validator->minLength('password', 8);
        $validator->match('password', $passwordConfirm);

        if ($validator->fails()) {
            Flash::error('Veuillez corriger les erreurs du formulaire.');
            $this->app->render('auth/register', [
                'csrf_token' => Csrf::get(),
                'errors' => $validator->errors(),
                'old' => ['nom' => $nom, 'email' => $email]
            ]);
            return;
        }

        // Verifier si l'email existe deja
        $stmt = $this->app->db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $existingUser = $stmt->fetch();

        if ($existingUser) {
            Flash::error('Cet email est deja utilise.');
            $this->app->render('auth/register', [
                'csrf_token' => Csrf::get(),
                'old' => ['nom' => $nom, 'email' => $email]
            ]);
            return;
        }

        // Hasher le mot de passe
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Inserer l'utilisateur (role par defaut: utilisateur)
        $stmt = $this->app->db()->prepare(
            'INSERT INTO users (nom, email, password_hash, role, actif, email_verifie, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $nom,
            $email,
            $passwordHash,
            'utilisateur',
            1,
            0,
            date('Y-m-d H:i:s'),
            date('Y-m-d H:i:s')
        ]);

        $userId = $this->app->db()->lastInsertId();

        // Generer un token de verification
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $stmt = $this->app->db()->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expiration) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $tokenHash, $expiresAt]);

        // Envoyer l'email de verification
        $this->mailService->sendEmailVerification($email, $token);

        Flash::success('Votre compte a ete cree. Un email de verification a ete envoye a votre adresse.');
        $this->app->redirect('/connexion');
    }

    /**
     * Affiche le formulaire de connexion
     */
    public function login(): void
    {
        $this->app->render('layout', [
            'title' => 'Connexion',
            'contentView' => 'auth/login',
            'contentData' => [
                'csrf_token' => Csrf::get()
            ],
            'flashMessages' => \app\core\Flash::get()
        ]);
    }

    /**
     * Traite le formulaire de connexion
     */
    public function handleLogin(): void
    {
        Csrf::check();

        $email = $this->app->request()->data['email'] ?? '';
        $password = $this->app->request()->data['password'] ?? '';

        // Validation basique
        $data = [
            'email' => $email,
            'password' => $password
        ];
        $validator = new Validator($data);
        $validator->required('email');
        $validator->required('password');

        if ($validator->fails()) {
            Flash::error('Veuillez remplir tous les champs.');
            $this->app->render('layout', [
                'title' => 'Connexion',
                'contentView' => 'auth/login',
                'contentData' => [
                    'csrf_token' => Csrf::get(),
                    'errors' => $validator->errors(),
                    'old' => ['email' => $email]
                ],
                'flashMessages' => \app\core\Flash::get()
            ]);
            return;
        }

        // Verifier les tentatives de connexion
        $ip = $this->app->request()->ip;
        $stmt = $this->app->db()->prepare(
            'SELECT COUNT(*) as count FROM login_attempts 
             WHERE email = ? AND ip = ? AND date > datetime("now", "-' . $this->loginAttemptCooldown . ' seconds")'
        );
        $stmt->execute([$email, $ip]);
        $recentAttempts = $stmt->fetch();

        if ($recentAttempts['count'] >= $this->maxLoginAttempts) {
            Flash::error('Trop de tentatives de connexion. Veuillez reessayer dans 15 minutes.');
            $this->app->render('layout', [
                'title' => 'Connexion',
                'contentView' => 'auth/login',
                'contentData' => [
                    'csrf_token' => Csrf::get(),
                    'old' => ['email' => $email]
                ],
                'flashMessages' => \app\core\Flash::get()
            ]);
            return;
        }

        // Chercher l'utilisateur
        $stmt = $this->app->db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Verifier le mot de passe
        if (!$user || !password_verify($password, $user['password_hash'])) {
            // Enregistrer la tentative echouee
            $stmt = $this->app->db()->prepare(
                'INSERT INTO login_attempts (email, ip, date) VALUES (?, ?, ?)'
            );
            $stmt->execute([$email, $ip, date('Y-m-d H:i:s')]);

            Flash::error('Email ou mot de passe incorrect.');
            $this->app->render('layout', [
                'title' => 'Connexion',
                'contentView' => 'auth/login',
                'contentData' => [
                    'csrf_token' => Csrf::get(),
                    'old' => ['email' => $email]
                ],
                'flashMessages' => \app\core\Flash::get()
            ]);
            return;
        }

        // Verifier si le compte est actif
        if (!$user['actif']) {
            Flash::error('Votre compte a ete desactive.');
            $this->app->render('layout', [
                'title' => 'Connexion',
                'contentView' => 'auth/login',
                'contentData' => [
                    'csrf_token' => Csrf::get(),
                    'old' => ['email' => $email]
                ],
                'flashMessages' => \app\core\Flash::get()
            ]);
            return;
        }

        // Nettoyer les anciennes tentatives
        $stmt = $this->app->db()->prepare('DELETE FROM login_attempts WHERE email = ?');
        $stmt->execute([$email]);

        // Connecter l'utilisateur
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['last_activity'] = time();

        Flash::success('Bienvenue, ' . htmlspecialchars($user['nom']) . ' !');

        // Redirection selon le role
        if ($user['role'] === 'administrateur' || $user['role'] === 'gestionnaire') {
            $this->app->redirect('/tableau-de-bord');
        } elseif ($user['role'] === 'utilisateur') {
            $this->app->redirect('/emprunts');
        } else {
            $this->app->redirect('/');
        }
    }

    /**
     * Deconnecte l'utilisateur
     */
    public function logout(): void
    {
        // Detruire la session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        // Supprimer le cookie de session
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        // Rediriger sans message flash pour eviter les problemes de session
        $this->app->redirect('/connexion?logout=1');
    }

    /**
     * Verifie si la session est expiree
     */
    public function checkSessionExpiration(): bool
    {
        if (!isset($_SESSION['last_activity'])) {
            return false;
        }

        if (time() - $_SESSION['last_activity'] > $this->sessionLifetime) {
            $this->logout();
            return true;
        }

        $_SESSION['last_activity'] = time();
        return false;
    }

    /**
     * Affiche le formulaire de mot de passe oublie
     */
    public function forgotPassword(): void
    {
        $this->app->render('auth/forgot_password', [
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Traite la demande de reinitialisation de mot de passe
     */
    public function handleForgotPassword(): void
    {
        Csrf::check();

        $email = $this->app->request()->data['email'] ?? '';

        $data = ['email' => $email];
        $validator = new Validator($data);
        $validator->required('email');
        $validator->email('email');

        if ($validator->fails()) {
            Flash::error('Veuillez entrer une adresse email valide.');
            $this->app->render('auth/forgot_password', [
                'csrf_token' => Csrf::get(),
                'old' => ['email' => $email]
            ]);
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            Flash::success('Si cette adresse email existe, vous recevrez un lien de reinitialisation.');
            $this->app->redirect('/connexion');
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $this->app->db()->prepare('SELECT id FROM password_resets WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        $existingReset = $stmt->fetch();

        if ($existingReset) {
            $stmt = $this->app->db()->prepare(
                'UPDATE password_resets SET token_hash = ?, expiration = ? WHERE user_id = ?'
            );
            $stmt->execute([$tokenHash, $expiresAt, $user['id']]);
        } else {
            $stmt = $this->app->db()->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expiration) VALUES (?, ?, ?)'
            );
            $stmt->execute([$user['id'], $tokenHash, $expiresAt]);
        }

        $this->mailService->sendPasswordReset($email, $token);

        Flash::success('Si cette adresse email existe, vous recevrez un lien de reinitialisation.');
        $this->app->redirect('/connexion');
    }

    /**
     * Affiche le formulaire de reinitialisation de mot de passe
     */
    public function resetPassword(): void
    {
        $token = $this->app->request()->query['token'] ?? '';

        if (!$token) {
            Flash::error('Lien de reinitialisation invalide.');
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $this->app->render('auth/reset_password', [
            'token' => $token,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Traite la reinitialisation de mot de passe
     */
    public function handleResetPassword(): void
    {
        Csrf::check();

        $token = $this->app->request()->data['token'] ?? '';
        $password = $this->app->request()->data['password'] ?? '';
        $passwordConfirm = $this->app->request()->data['password_confirm'] ?? '';

        $data = ['password' => $password];
        $validator = new Validator($data);
        $validator->required('password');
        $validator->minLength('password', 8);
        $validator->match('password', $passwordConfirm);

        if ($validator->fails()) {
            Flash::error('Veuillez corriger les erreurs du formulaire.');
            $this->app->render('auth/reset_password', [
                'token' => $token,
                'csrf_token' => Csrf::get(),
                'errors' => $validator->errors()
            ]);
            return;
        }

        $tokenHash = hash('sha256', $token);
        $stmt = $this->app->db()->prepare(
            'SELECT user_id, expiration FROM password_resets WHERE token_hash = ?'
        );
        $stmt->execute([$tokenHash]);
        $reset = $stmt->fetch();

        if (!$reset) {
            Flash::error('Lien de reinitialisation invalide ou expire.');
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        if (strtotime($reset['expiration']) < time()) {
            Flash::error('Lien de reinitialisation expire.');
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->app->db()->prepare(
            'UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([$passwordHash, date('Y-m-d H:i:s'), $reset['user_id']]);

        $stmt = $this->app->db()->prepare(
            'DELETE FROM password_resets WHERE user_id = ?'
        );
        $stmt->execute([$reset['user_id']]);

        Flash::success('Votre mot de passe a ete reinitialise. Vous pouvez maintenant vous connecter.');
        $this->app->redirect('/connexion');
    }

    /**
     * Verifie l'adresse email
     */
    public function verifyEmail(): void
    {
        $token = $this->app->request()->query['token'] ?? '';

        if (!$token) {
            Flash::error('Lien de verification invalide.');
            $this->app->redirect('/connexion');
            return;
        }

        $tokenHash = hash('sha256', $token);
        $stmt = $this->app->db()->prepare(
            'SELECT user_id, expiration FROM password_resets WHERE token_hash = ?'
        );
        $stmt->execute([$tokenHash]);
        $reset = $stmt->fetch();

        if (!$reset) {
            Flash::error('Lien de verification invalide ou expire.');
            $this->app->redirect('/connexion');
            return;
        }

        if (strtotime($reset['expiration']) < time()) {
            Flash::error('Lien de verification expire.');
            $this->app->redirect('/connexion');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'UPDATE users SET email_verifie = 1, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([date('Y-m-d H:i:s'), $reset['user_id']]);

        $stmt = $this->app->db()->prepare(
            'DELETE FROM password_resets WHERE user_id = ?'
        );
        $stmt->execute([$reset['user_id']]);

        Flash::success('Votre adresse email a ete verifiee avec succes.');
        $this->app->redirect('/connexion');
    }
}
