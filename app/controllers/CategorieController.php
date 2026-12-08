<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\Validator;
use flight\Engine;

/**
 * CategorieController - Gestion des categories
 */
class CategorieController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Liste des categories
     */
    public function index(): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        $page = (int)($this->app->request()->query['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $search = $this->app->request()->query['search'] ?? '';

        $where = 'deleted_at IS NULL';
        $params = [];

        if (!empty($search)) {
            $where .= ' AND nom LIKE ?';
            $params = ["%$search%"];
        }

        $stmt = $this->app->db()->prepare("SELECT COUNT(*) FROM categories WHERE $where");
        $stmt->execute($params);
        $total = $stmt->fetch()[0];
        $totalPages = ceil($total / $perPage);

        $stmt = $this->app->db()->prepare("SELECT * FROM categories WHERE $where ORDER BY nom LIMIT ? OFFSET ?");
        $stmt->execute(array_merge($params, [$perPage, $offset]));
        $categories = $stmt->fetchAll();

        $this->app->render('categories/index', [
            'categories' => $categories,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'search' => $search
        ]);
    }

    /**
     * Formulaire de creation
     */
    public function create(): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        $this->app->render('categories/create', [
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Creer une categorie
     */
    public function store(): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        $data = $this->app->request()->data;
        $validator = new Validator($data);
        $validator->required('nom');

        if ($validator->fails()) {
            Flash::error('Donnees invalides.');
            $this->app->redirect('/categories/nouveau');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT id FROM categories WHERE nom = ? AND deleted_at IS NULL');
        $stmt->execute([$data['nom']]);
        if ($stmt->fetch()) {
            Flash::error('Cette categorie existe deja.');
            $this->app->redirect('/categories/nouveau');
            return;
        }

        $stmt = $this->app->db()->prepare('INSERT INTO categories (nom, description) VALUES (?, ?)');
        $stmt->execute([
            $data['nom'],
            $data['description'] ?? ''
        ]);

        Flash::success('Categorie creee avec succes.');
        $this->app->redirect('/categories');
    }

    /**
     * Afficher une categorie
     */
    public function show(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $categorie = $stmt->fetch();

        if (!$categorie) {
            Flash::error('Categorie introuvable.');
            $this->app->redirect('/categories');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT * FROM livres WHERE categorie_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $livres = $stmt->fetchAll();

        $this->app->render('categories/show', [
            'categorie' => $categorie,
            'livres' => $livres
        ]);
    }

    /**
     * Formulaire de modification
     */
    public function edit(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $categorie = $stmt->fetch();

        if (!$categorie) {
            Flash::error('Categorie introuvable.');
            $this->app->redirect('/categories');
            return;
        }

        $this->app->render('categories/edit', [
            'categorie' => $categorie,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Modifier une categorie
     */
    public function update(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        $data = $this->app->request()->data;
        $validator = new Validator($data);
        $validator->required('nom');

        if ($validator->fails()) {
            Flash::error('Donnees invalides.');
            $this->app->redirect('/categories/' . $id . '/modifier');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT id FROM categories WHERE nom = ? AND id != ? AND deleted_at IS NULL');
        $stmt->execute([$data['nom'], $id]);
        if ($stmt->fetch()) {
            Flash::error('Cette categorie existe deja.');
            $this->app->redirect('/categories/' . $id . '/modifier');
            return;
        }

        $stmt = $this->app->db()->prepare('UPDATE categories SET nom = ?, description = ? WHERE id = ?');
        $stmt->execute([
            $data['nom'],
            $data['description'] ?? '',
            $id
        ]);

        Flash::success('Categorie modifiee avec succes.');
        $this->app->redirect('/categories/' . $id);
    }

    /**
     * Supprimer une categorie (soft delete)
     */
    public function delete(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        // Verifier s'il y a des livres dans cette categorie
        $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM livres WHERE categorie_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $livresCount = $stmt->fetch()[0];

        if ($livresCount > 0) {
            Flash::error('Cette categorie contient des livres. Impossible de supprimer.');
            $this->app->redirect('/categories/' . $id);
            return;
        }

        $stmt = $this->app->db()->prepare('UPDATE categories SET deleted_at = ? WHERE id = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $id]);

        Flash::success('Categorie supprimee avec succes.');
        $this->app->redirect('/categories');
    }
}
