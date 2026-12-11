<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Db;
use app\core\Flash;
use app\core\Form;
use app\core\Validator;
use app\models\AuditLog;
use app\models\Emprunt;
use app\services\MailService;

/**
 * AuthController - inscription, connexion, deconnexion, mot de passe oublie,
 * verification de l'adresse e-mail.
 */
class AuthController extends BaseController
{
    private const GENERIC_LOGIN_ERROR = 'E-mail ou mot de passe incorrect.';
    private const GENERIC_RESET_MESSAGE = 'Si un compte existe avec cette adresse, un e-mail contenant un lien de réinitialisation vient d\'être envoyé.';

    private function security(string $key): int
    {
        return (int) $this->app->get('app.config')['security'][$key];
    }

    /* ---------- Inscription ---------- */

    public function register(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::homeUrl());
            return;
        }
        $this->render('auth/register', ['title' => 'Créer un compte']);
    }

    public function handleRegister(): void
    {
        if (!$this->csrfOk('/inscription')) {
            return;
        }
        $data = $this->input();
        $v = new Validator($data);
        $v->required('nom', 'Nom')->maxLength('nom', 100, 'Nom')
          ->required('email', 'E-mail')->email('email', 'E-mail')->maxLength('email', 190, 'E-mail')
          ->required('password', 'Mot de passe')->minLength('password', 8, 'Mot de passe')->maxLength('password', 72, 'Mot de passe')
          ->required('password_confirm', 'Confirmation')->match('password_confirm', 'password', 'Confirmation');

        $email = mb_strtolower($data['email'] ?? '');
        if (!$v->error('email') && Db::value('SELECT 1 FROM users WHERE lower(email) = ? OR lower(pending_email) = ?', [$email, $email])) {
            $v->addError('email', 'Cette adresse est déjà utilisée par un compte.');
        }
        if ($v->fails()) {
            // Le role n'est jamais lu depuis le formulaire : un champ "role" envoye est ignore
            Form::fail(['nom' => $data['nom'] ?? '', 'email' => $data['email'] ?? ''], $v->errors());
            $this->redirect('/inscription');
            return;
        }

        $now = Db::now();
        $userId = Db::insert('users', [
            'nom' => $data['nom'],
            'email' => $email,
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => 'utilisateur',
            'actif' => 1,
            'email_verifie' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditLog::log('inscription', 'user', $userId, ['email' => $email], $userId);

        $token = $this->createToken($userId, 'verification', $this->security('verify_token_lifetime'));
        (new MailService())->sendEmailVerification($email, $token);

        Flash::success('Votre compte a été créé. Vous pouvez vous connecter. Un lien de vérification de votre adresse vous a été envoyé par e-mail.');
        $this->redirect('/connexion');
    }

    /* ---------- Connexion ---------- */

    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::homeUrl());
            return;
        }
        $this->render('auth/login', ['title' => 'Connexion']);
    }

    public function handleLogin(): void
    {
        if (!$this->csrfOk('/connexion')) {
            return;
        }
        $data = $this->input();
        $email = mb_strtolower($data['email'] ?? '');
        $password = (string) ($data['password'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if ($email === '' || $password === '') {
            Form::fail(['email' => $email], array_filter([
                'email' => $email === '' ? 'Saisissez votre adresse e-mail.' : null,
                'password' => $password === '' ? 'Saisissez votre mot de passe.' : null,
            ]));
            $this->redirect('/connexion');
            return;
        }

        // Limite de tentatives : blocage temporaire apres X echecs (par e-mail ou par IP)
        $window = $this->security('login_window');
        $since = date('Y-m-d H:i:s', time() - $window);
        $attempts = (int) Db::value('SELECT COUNT(*) FROM login_attempts WHERE (email = ? OR ip = ?) AND date > ?', [$email, $ip, $since]);
        if ($attempts >= $this->security('login_max_attempts')) {
            Form::fail(['email' => $email], [], sprintf('Trop de tentatives échouées. Réessayez dans %d minutes.', (int) ceil($window / 60)));
            $this->redirect('/connexion');
            return;
        }

        $user = Db::one('SELECT * FROM users WHERE lower(email) = ?', [$email]);
        // Message identique que l'e-mail existe ou non, et que le compte soit actif ou non
        if (!$user || !password_verify($password, $user['password_hash']) || (int) $user['actif'] !== 1) {
            Db::insert('login_attempts', ['email' => $email, 'ip' => $ip, 'date' => Db::now()]);
            // Jamais le mot de passe essaye, seulement l'adresse
            AuditLog::log('connexion_echouee', 'user', $user ? (int) $user['id'] : null, ['email' => $email]);
            Form::fail(['email' => $email], [], self::GENERIC_LOGIN_ERROR);
            $this->redirect('/connexion');
            return;
        }

        Db::exec('DELETE FROM login_attempts WHERE email = ?', [$email]);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Db::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        }
        Auth::login($user);
        AuditLog::log('connexion', 'user', (int) $user['id']);

        Flash::success('Bonjour ' . $user['nom'] . ', vous êtes connecté(e).');
        $this->notifyOverdue();

        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        $this->redirect($intended && str_starts_with($intended, '/') && !str_starts_with($intended, '//') ? $intended : Auth::homeUrl());
    }

    /** Alerte des retards a la connexion (preference du profil) */
    private function notifyOverdue(): void
    {
        if (!Auth::preference('alerte_retards', 1)) {
            return;
        }
        [$ownSql, $ownParams] = Emprunt::ownershipSql('e');
        $count = (int) Db::value('SELECT COUNT(*) FROM emprunts e WHERE e.deleted_at IS NULL AND ' . Emprunt::overdueSql('e') . $ownSql, $ownParams);
        if ($count > 0) {
            Flash::warning(sprintf('%d emprunt%s en retard %s.', $count, $count > 1 ? 's' : '', $count > 1 ? 'sont à relancer' : 'est à relancer'));
        }
    }

    public function logout(): void
    {
        if (!$this->csrfOk('/')) {
            return;
        }
        if (Auth::check()) {
            AuditLog::log('deconnexion', 'user', Auth::id());
        }
        Auth::logout();
        session_start();
        Flash::success('Vous êtes déconnecté(e). À bientôt !');
        $this->redirect('/');
    }

    /* ---------- Mot de passe oublie ---------- */

    public function forgotPassword(): void
    {
        $this->render('auth/forgot_password', ['title' => 'Mot de passe oublié']);
    }

    public function handleForgotPassword(): void
    {
        if (!$this->csrfOk('/mot-de-passe-oublie')) {
            return;
        }
        $data = $this->input();
        $v = (new Validator($data))->required('email', 'E-mail')->email('email', 'E-mail');
        if ($v->fails()) {
            Form::fail($data, $v->errors());
            $this->redirect('/mot-de-passe-oublie');
            return;
        }
        $email = mb_strtolower($data['email']);

        // 3 demandes max en 15 min, on compte meme si l'adresse n'existe pas
        $duree = $this->security('reset_window');
        $depuis = date('Y-m-d H:i:s', time() - $duree);
        $nbDemandes = (int) Db::value('SELECT COUNT(*) FROM reset_requests WHERE email = ? AND date > ?', [$email, $depuis]);
        if ($nbDemandes >= $this->security('reset_max_requests')) {
            $minutes = (int) ceil($duree / 60);
            Form::fail(['email' => $email], [], "Trop de demandes pour cette adresse. Réessayez dans $minutes minutes.");
            $this->redirect('/mot-de-passe-oublie');
            return;
        }
        Db::insert('reset_requests', ['email' => $email, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'date' => Db::now()]);

        $user = Db::one('SELECT id, email FROM users WHERE lower(email) = ? AND actif = 1', [$email]);
        if ($user) {
            $token = $this->createToken((int) $user['id'], 'reset', $this->security('reset_token_lifetime'));
            (new MailService())->sendPasswordReset($user['email'], $token);
        }
        // Meme message dans tous les cas : on ne revele pas si l'adresse existe
        Flash::success(self::GENERIC_RESET_MESSAGE);
        $this->redirect('/connexion');
    }

    public function resetPassword(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if (!$this->findToken($token, 'reset')) {
            Flash::error('Ce lien de réinitialisation est invalide, déjà utilisé ou expiré. Faites une nouvelle demande.');
            $this->redirect('/mot-de-passe-oublie');
            return;
        }
        $this->render('auth/reset_password', ['title' => 'Nouveau mot de passe', 'token' => $token]);
    }

    public function handleResetPassword(): void
    {
        if (!$this->csrfOk('/mot-de-passe-oublie')) {
            return;
        }
        $data = $this->input();
        $token = (string) ($data['token'] ?? '');
        $reset = $this->findToken($token, 'reset');
        if (!$reset) {
            Flash::error('Ce lien de réinitialisation est invalide, déjà utilisé ou expiré. Faites une nouvelle demande.');
            $this->redirect('/mot-de-passe-oublie');
            return;
        }
        $v = (new Validator($data))
            ->required('password', 'Mot de passe')->minLength('password', 8, 'Mot de passe')->maxLength('password', 72, 'Mot de passe')
            ->required('password_confirm', 'Confirmation')->match('password_confirm', 'password', 'Confirmation');
        if ($v->fails()) {
            Form::fail([], $v->errors());
            $this->redirect('/reinitialisation-mot-de-passe?token=' . urlencode($token));
            return;
        }
        Db::transaction(function () use ($reset, $data) {
            Db::update('users', ['password_hash' => password_hash($data['password'], PASSWORD_DEFAULT), 'updated_at' => Db::now()], 'id = ?', [$reset['user_id']]);
            // Jeton a usage unique : tous les jetons de reinitialisation de ce compte sont supprimes
            Db::exec("DELETE FROM password_resets WHERE user_id = ? AND type = 'reset'", [$reset['user_id']]);
        });
        AuditLog::log('mot_de_passe', 'user', (int) $reset['user_id'], ['via' => 'lien e-mail'], (int) $reset['user_id']);
        Flash::success('Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        $this->redirect('/connexion');
    }

    /* ---------- Verification de l'e-mail ---------- */

    public function verifyEmail(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $row = $this->findToken($token, 'verification');
        if (!$row) {
            Flash::error('Ce lien de vérification est invalide ou expiré.');
            $this->redirect(Auth::check() ? '/profil' : '/connexion');
            return;
        }
        $user = Db::one('SELECT id, email, pending_email FROM users WHERE id = ?', [$row['user_id']]);
        if ($user === null) {
            Flash::error('Ce lien de vérification est invalide ou expiré.');
            $this->redirect(Auth::check() ? '/profil' : '/connexion');
            return;
        }

        if ($user['pending_email'] !== null) {
            $promoted = Db::transaction(function () use ($user, $row): bool {
                $conflict = Db::value(
                    'SELECT 1 FROM users WHERE id != ? AND (lower(email) = ? OR lower(pending_email) = ?)',
                    [$user['id'], mb_strtolower($user['pending_email']), mb_strtolower($user['pending_email'])]
                );
                if ($conflict) {
                    return false;
                }

                Db::update('users', [
                    'email' => $user['pending_email'],
                    'pending_email' => null,
                    'email_verifie' => 1,
                    'updated_at' => Db::now(),
                ], 'id = ?', [$user['id']]);
                Db::exec("DELETE FROM password_resets WHERE user_id = ? AND type = 'verification'", [$row['user_id']]);
                return true;
            });

            if (!$promoted) {
                Flash::error('Cette adresse e-mail est maintenant utilisée par un autre compte. Choisissez une autre adresse dans votre profil.');
                $this->redirect(Auth::check() ? '/profil' : '/connexion');
                return;
            }
        } else {
            Db::update('users', ['email_verifie' => 1, 'updated_at' => Db::now()], 'id = ?', [$row['user_id']]);
            Db::exec("DELETE FROM password_resets WHERE user_id = ? AND type = 'verification'", [$row['user_id']]);
        }
        Flash::success('Votre adresse e-mail est vérifiée. Merci !');
        $this->redirect(Auth::check() ? '/profil' : '/connexion');
    }

    /** Bouton "Renvoyer le lien" du profil */
    public function resendVerification(): void
    {
        if (!$this->csrfOk('/profil')) {
            return;
        }
        $user = Auth::user();
        $targetEmail = $user['pending_email'] ?? $user['email'];
        if ((int) $user['email_verifie'] === 1 && $user['pending_email'] === null) {
            Flash::info('Votre adresse est déjà vérifiée.');
            $this->redirect('/profil');
            return;
        }
        // 1 envoi par minute max
        $ilYaUneMinute = date('Y-m-d H:i:s', time() - 60);
        $dejaEnvoye = Db::value("SELECT 1 FROM password_resets WHERE user_id = ? AND type = 'verification' AND created_at > ?", [$user['id'], $ilYaUneMinute]);
        if ($dejaEnvoye) {
            Flash::error('Un lien vient déjà d\'être envoyé. Attendez une minute avant de réessayer.');
            $this->redirect('/profil');
            return;
        }
        // createToken supprime l'ancien lien
        $token = $this->createToken((int) $user['id'], 'verification', $this->security('verify_token_lifetime'));
        if (!(new MailService())->sendEmailVerification($targetEmail, $token)) {
            Db::exec("DELETE FROM password_resets WHERE user_id = ? AND type = 'verification'", [$user['id']]);
            Flash::error('Le lien n’a pas pu être envoyé. Réessayez dans un instant.');
            $this->redirect('/profil');
            return;
        }
        Flash::success('Un nouveau lien a été envoyé à ' . $targetEmail . '.');
        $this->redirect('/profil');
    }

    /* ---------- Jetons ---------- */

    /** Cree un jeton aleatoire ; seul son hash SHA-256 est stocke en base */
    private function createToken(int $userId, string $type, int $lifetime): string
    {
        $token = bin2hex(random_bytes(32));
        Db::exec('DELETE FROM password_resets WHERE user_id = ? AND type = ?', [$userId, $type]);
        Db::insert('password_resets', [
            'user_id' => $userId,
            'type' => $type,
            'token_hash' => hash('sha256', $token),
            'expiration' => date('Y-m-d H:i:s', time() + $lifetime),
            'created_at' => Db::now(),
        ]);
        return $token;
    }

    private function findToken(string $token, string $type): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Db::one(
            'SELECT * FROM password_resets WHERE token_hash = ? AND type = ? AND expiration > ?',
            [hash('sha256', $token), $type, Db::now()]
        );
    }
}
