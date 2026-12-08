<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Db;
use app\core\Flash;
use app\core\ListQuery;
use app\core\View;
use app\models\AuditLog;

/**
 * AdminUserController - comptes du personnel (administrateur uniquement) :
 * liste paginee, changement de role, activation/desactivation.
 * L'administrateur ne peut ni changer son propre role ni desactiver son propre compte.
 */
class AdminUserController extends BaseController
{
    public function index(): void
    {
        $list = new ListQuery('utilisateurs', [
            'nom' => 'u.nom COLLATE NOCASE',
            'email' => 'u.email',
            'role' => 'u.role',
            'creation' => 'u.created_at',
        ], 'nom');
        $where = ['1 = 1'];
        $params = [];
        if ($list->search() !== '') {
            $where[] = "(u.nom LIKE ? ESCAPE '\\' OR u.email LIKE ? ESCAPE '\\')";
            array_push($params, $list->like(), $list->like());
        }
        $role = $list->choice('role', Auth::ROLES);
        if ($role !== '') {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }
        $etat = $list->choice('etat', ['actif', 'inactif']);
        if ($etat !== '') {
            $where[] = 'u.actif = ?';
            $params[] = $etat === 'actif' ? 1 : 0;
        }
        $users = $list->fetch(
            'SELECT u.id, u.nom, u.email, u.role, u.actif, u.email_verifie, u.created_at,
                    (SELECT COUNT(*) FROM emprunts e WHERE e.user_id = u.id AND e.deleted_at IS NULL) AS nb_emprunts',
            'FROM users u WHERE ' . implode(' AND ', $where),
            $params
        );
        $this->render('admin/users', [
            'title' => 'Comptes du personnel',
            'list' => $list,
            'users' => $users,
            'role' => $role,
            'etat' => $etat,
            'filtered' => $list->isFiltered(['role', 'etat']),
        ]);
    }

    public function updateRole($id): void
    {
        $user = $this->target($id);
        if (!$user || !$this->csrfOk('/admin/utilisateurs')) {
            return;
        }
        $role = $_POST['role'] ?? '';
        if (!in_array($role, Auth::ROLES, true)) {
            Flash::error('Rôle invalide.');
            $this->redirect($this->safeReferer('/admin/utilisateurs'));
            return;
        }
        if ($role !== $user['role']) {
            Db::update('users', ['role' => $role, 'updated_at' => Db::now()], 'id = ?', [$user['id']]);
            AuditLog::log('changement_role', 'user', (int) $user['id'], ['de' => $user['role'], 'vers' => $role]);
            Flash::success(sprintf('%s est maintenant « %s ».', $user['nom'], Auth::roleLabel($role)));
        }
        $this->redirect($this->safeReferer('/admin/utilisateurs'));
    }

    public function toggleActive($id): void
    {
        $user = $this->target($id);
        if (!$user || !$this->csrfOk('/admin/utilisateurs')) {
            return;
        }
        $actif = (int) $user['actif'] === 1 ? 0 : 1;
        Db::update('users', ['actif' => $actif, 'updated_at' => Db::now()], 'id = ?', [$user['id']]);
        AuditLog::log($actif ? 'activation' : 'desactivation', 'user', (int) $user['id']);
        Flash::success(sprintf('Le compte de %s est %s.', $user['nom'], $actif ? 'réactivé' : 'désactivé : la personne ne peut plus se connecter'));
        $this->redirect($this->safeReferer('/admin/utilisateurs'));
    }

    /** Compte cible d'une action, jamais le sien */
    private function target($id): ?array
    {
        $id = $this->id($id);
        $user = $id ? Db::one('SELECT * FROM users WHERE id = ?', [$id]) : null;
        if (!$user) {
            View::notFound('Ce compte n\'existe pas.');
            return null;
        }
        if ((int) $user['id'] === Auth::id()) {
            Flash::error('Vous ne pouvez pas modifier votre propre rôle ni désactiver votre propre compte.');
            $this->redirect('/admin/utilisateurs');
            return null;
        }
        return $user;
    }
}
