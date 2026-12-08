<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Db;
use app\core\Flash;
use app\core\Form;
use app\core\ListQuery;
use app\core\Validator;
use app\models\AuditLog;
use app\services\MailService;

/**
 * ProfileController - une seule page "Profil et parametres" avec trois formulaires :
 * informations, mot de passe, preferences.
 * Le role n'est jamais modifiable ici : un champ "role" envoye est ignore.
 */
class ProfileController extends BaseController
{
    public function index(): void
    {
        $this->render('profile/index', [
            'title' => 'Profil et paramètres',
            'user' => Auth::user(),
            'prefs' => Auth::user()['prefs'],
            'perPageChoices' => ListQuery::PER_PAGE_CHOICES,
        ]);
    }

    public function updateInfo(): void
    {
        if (!$this->csrfOk('/profil')) {
            return;
        }
        $user = Db::one('SELECT * FROM users WHERE id = ?', [Auth::id()]);
        $data = $this->input();
        $email = mb_strtolower($data['email'] ?? '');
        $v = (new Validator($data))
            ->required('nom', 'Nom')->maxLength('nom', 100, 'Nom')
            ->required('email', 'E-mail')->email('email', 'E-mail')->maxLength('email', 190, 'E-mail');
        $emailChange = $email !== mb_strtolower($user['email']);
        if ($emailChange && !$v->error('email')) {
            if (Db::value('SELECT 1 FROM users WHERE lower(email) = ? AND id != ?', [$email, $user['id']])) {
                $v->addError('email', 'Cette adresse est déjà utilisée par un autre compte.');
            }
            // Changer d'adresse e-mail = changer d'identifiant de connexion : mot de passe actuel exige
            if (($data['current_password_info'] ?? '') === '') {
                $v->addError('current_password_info', 'Saisissez votre mot de passe actuel pour changer d\'adresse e-mail.');
            } elseif (!password_verify($data['current_password_info'], $user['password_hash'])) {
                $v->addError('current_password_info', 'Mot de passe actuel incorrect.');
            }
        }
        if ($v->fails()) {
            Form::fail($data, $v->errors());
            $this->redirect('/profil#informations');
            return;
        }
        Db::update('users', [
            'nom' => $data['nom'],
            'email' => $email,
            'email_verifie' => $emailChange ? 0 : (int) $user['email_verifie'],
            'updated_at' => Db::now(),
        ], 'id = ?', [$user['id']]);
        AuditLog::log('modification', 'user', (int) $user['id'], ['champs' => $emailChange ? ['nom', 'email'] : ['nom']]);

        if ($emailChange) {
            $token = bin2hex(random_bytes(32));
            Db::exec("DELETE FROM password_resets WHERE user_id = ? AND type = 'verification'", [$user['id']]);
            Db::insert('password_resets', [
                'user_id' => $user['id'], 'type' => 'verification', 'token_hash' => hash('sha256', $token),
                'expiration' => date('Y-m-d H:i:s', time() + 86400), 'created_at' => Db::now(),
            ]);
            (new MailService())->sendEmailVerification($email, $token);
            Flash::success('Informations enregistrées. Un lien de vérification a été envoyé à votre nouvelle adresse.');
        } else {
            Flash::success('Informations enregistrées.');
        }
        $this->redirect('/profil');
    }

    public function updatePassword(): void
    {
        if (!$this->csrfOk('/profil')) {
            return;
        }
        $user = Db::one('SELECT * FROM users WHERE id = ?', [Auth::id()]);
        $data = $this->input();
        $v = (new Validator($data))
            ->required('current_password', 'Mot de passe actuel')
            ->required('new_password', 'Nouveau mot de passe')->minLength('new_password', 8, 'Nouveau mot de passe')->maxLength('new_password', 72, 'Nouveau mot de passe')
            ->required('new_password_confirm', 'Confirmation')->match('new_password_confirm', 'new_password', 'Confirmation');
        if (!$v->error('current_password') && !password_verify($data['current_password'], $user['password_hash'])) {
            $v->addError('current_password', 'Mot de passe actuel incorrect.');
        }
        if (!$v->error('new_password') && ($data['new_password'] ?? '') === ($data['current_password'] ?? '')) {
            $v->addError('new_password', 'Le nouveau mot de passe doit être différent de l\'actuel.');
        }
        if ($v->fails()) {
            Form::fail([], $v->errors());
            $this->redirect('/profil#mot-de-passe');
            return;
        }
        Db::update('users', ['password_hash' => password_hash($data['new_password'], PASSWORD_DEFAULT), 'updated_at' => Db::now()], 'id = ?', [$user['id']]);
        // Nouvel identifiant de session apres un changement de mot de passe
        session_regenerate_id(true);
        AuditLog::log('mot_de_passe', 'user', (int) $user['id'], ['via' => 'profil']);
        Flash::success('Mot de passe modifié.');
        $this->redirect('/profil');
    }

    public function updatePreferences(): void
    {
        if (!$this->csrfOk('/profil')) {
            return;
        }
        $data = $this->input();
        $perPage = (int) ($data['per_page'] ?? 25);
        $prefs = [
            'per_page' => in_array($perPage, ListQuery::PER_PAGE_CHOICES, true) ? $perPage : 25,
            'theme' => in_array($data['theme'] ?? '', ['clair', 'sombre', 'systeme'], true) ? $data['theme'] : 'clair',
            'alerte_retards' => isset($data['alerte_retards']) ? 1 : 0,
        ];
        Db::update('users', ['preferences' => json_encode($prefs), 'updated_at' => Db::now()], 'id = ?', [Auth::id()]);
        Flash::success('Préférences enregistrées.');
        $this->redirect('/profil');
    }
}
