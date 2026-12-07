<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\middlewares\RoleMiddleware;
use flight\Engine;

/**
 * AdminUserController - Gestion administrative des utilisateurs
 * 
 * Permet a l'administrateur de gerer les comptes utilisateurs :
 * - Liste des utilisateurs
 * - Changement de role
 * - Desactivation de compte
 */
class AdminUserController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Verifie que l'utilisateur est administrateur
     */
    private function requireAdmin(): void
    {
        if (!Auth::hasRole(['administrateur'])) {
            $this->app->response()->status(403);
            $this->app->render('errors/403');
            exit;
        }
    }

    /**
     * Affiche la liste des utilisateurs (pagination)
     */
    public function index(): void
    {
        $this->requireAdmin();

        $page = (int)($this->app->request()->query['page'] ?? 1);
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        // Compter le total
        $total = $this->app->db()->fetchOne('SELECT COUNT(*) as count FROM users')['count'];
        $totalPages = ceil($total / $perPage);

        // Recuperer les utilisateurs
        $users = $this->app->db()->fetchAll(
            'SELECT id, nom, email, role, actif, email_verifie, created_at FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$perPage, $offset]
        );

        $this->app->render('admin/users/index', [
            'users' => $users,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'currentUserId' => Auth::id()
        ]);
    }

    /**
     * Affiche le formulaire de modification de role
     */
    public function editRole(int $id): void
    {
        $this->requireAdmin();

        // Empêcher de modifier son propre role
        if ($id === Auth::id()) {
            Flash::error('Vous ne pouvez pas modifier votre propre role.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }

        $user = $this->app->db()->fetchOne(
            'SELECT id, nom, email, role FROM users WHERE id = ?',
            [$id]
        );

        if (!$user) {
            Flash::error('Utilisateur introuvable.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }

        $this->app->render('admin/users/edit_role', [
            'user' => $user,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Traite la modification de role
     */
    public function updateRole(int $id): void
    {
        $this->requireAdmin();
        Csrf::check();

        // Empêcher de modifier son propre role
        if ($id === Auth::id()) {
            Flash::error('Vous ne pouvez pas modifier votre propre role.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }

        $newRole = $this->app->request()->data['role'] ?? '';

        // Valider le role
        $validRoles = ['utilisateur', 'gestionnaire', 'administrateur'];
        if (!in_array($newRole, $validRoles)) {
            Flash::error('Role invalide.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }

        // Mettre a jour le role
        $this->app->db()->execute(
            'UPDATE users SET role = ?, updated_at = ? WHERE id = ?',
            [$newRole, date('Y-m-d H:i:s'), $id]
        );

        Flash::success('Le role de l\'utilisateur a ete modifie.');
        $this->app->redirect('/admin/utilisateurs');
    }

    /**
     * Active ou desactive un compte
     */
    public function toggleActive(int $id): void
    {
        $this->requireAdmin();
        Csrf::check();

        // Empêcher de desactiver son propre compte
        if ($id === Auth::id()) {
            Flash::error('Vous ne pouvez pas desactiver votre propre compte.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }

        $user = $this->app->db()->fetchOne(
            'SELECT id, nom, actif FROM users WHERE id = ?',
            [$id]
        );

        if (!$user) {
            Flash::error('Utilisateur introuvable.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }

        // Inverser l'etat
        $newStatus = $user['actif'] ? 0 : 1;
        $this->app->db()->execute(
            'UPDATE users SET actif = ?, updated_at = ? WHERE id = ?',
            [$newStatus, date('Y-m-d H:i:s'), $id]
        );

        $message = $newStatus ? 'Le compte a ete active.' : 'Le compte a ete desactive.';
        Flash::success($message);
        $this->app->redirect('/admin/utilisateurs');
    }
}
