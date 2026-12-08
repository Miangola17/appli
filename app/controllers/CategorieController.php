<?php

namespace app\controllers;

use app\core\Csrf;
use app\core\Flash;
use app\models\AuditLog;
use flight\Engine;

class CategorieController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $stmt = $this->app->db()->prepare(
            'SELECT c.id, c.nom, c.description, COUNT(l.id) AS livres_count
             FROM categories c
             LEFT JOIN livres l ON l.categorie_id = c.id AND l.deleted_at IS NULL
             WHERE c.deleted_at IS NULL
             GROUP BY c.id
             ORDER BY c.nom COLLATE NOCASE'
        );
        $stmt->execute();

        $this->renderPage('Catégories', 'categories/liste', [
            'categories' => $stmt->fetchAll()
        ]);
    }

    public function create(): void
    {
        $this->renderForm([
            'nom' => '',
            'description' => ''
        ]);
    }

    public function store(): void
    {
        if (!$this->checkCsrf('/categories/nouveau')) {
            return;
        }

        $data = $this->formData();
        $errors = $this->validateCategory($data);
        if ($errors !== []) {
            $this->renderForm($data, $errors, false, 422);
            return;
        }

        try {
            $now = date('Y-m-d H:i:s');
            $stmt = $this->app->db()->prepare(
                'INSERT INTO categories (nom, description, created_at, updated_at)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['nom'],
                $data['description'] !== '' ? $data['description'] : null,
                $now,
                $now
            ]);

            $id = (int)$this->app->db()->lastInsertId();
            AuditLog::log('create', 'categorie', $id, ['nom' => $data['nom']]);
            Flash::success('La catégorie a été créée.');
            $this->app->redirect('/categories/' . $id);
        } catch (\PDOException $e) {
            error_log('Erreur lors de la création de catégorie : ' . $e->getMessage());
            $this->renderForm($data, ['general' => 'Impossible de créer la catégorie. Vérifiez son nom et réessayez.'], false, 500);
        }
    }

    public function show(string $id): void
    {
        $categoryId = $this->parseId($id);
        if ($categoryId === null) {
            $this->renderNotFound();
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT id, nom, description, created_at, updated_at
             FROM categories
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$categoryId]);
        $category = $stmt->fetch();
        if (!$category) {
            $this->renderNotFound();
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT id, isbn, titre, auteur, nb_exemplaires, nb_disponibles
             FROM livres
             WHERE categorie_id = ? AND deleted_at IS NULL
             ORDER BY titre COLLATE NOCASE'
        );
        $stmt->execute([$categoryId]);

        $this->renderPage('Catégorie : ' . $category['nom'], 'categories/fiche', [
            'category' => $category,
            'livres' => $stmt->fetchAll()
        ]);
    }

    public function edit(string $id): void
    {
        $categoryId = $this->parseId($id);
        if ($categoryId === null) {
            $this->renderNotFound();
            return;
        }

        $category = $this->findActiveCategory($categoryId);
        if (!$category) {
            $this->renderNotFound();
            return;
        }

        $this->renderForm($category, [], true, 200, $categoryId);
    }

    public function update(string $id): void
    {
        $categoryId = $this->parseId($id);
        if ($categoryId === null) {
            $this->renderNotFound();
            return;
        }

        if (!$this->checkCsrf('/categories/' . $categoryId . '/modifier')) {
            return;
        }

        $category = $this->findActiveCategory($categoryId);
        if (!$category) {
            $this->renderNotFound();
            return;
        }

        $data = $this->formData();
        $errors = $this->validateCategory($data, $categoryId);
        if ($errors !== []) {
            $this->renderForm($data, $errors, true, 422, $categoryId);
            return;
        }

        try {
            $stmt = $this->app->db()->prepare(
                'UPDATE categories
                 SET nom = ?, description = ?, updated_at = ?
                 WHERE id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([
                $data['nom'],
                $data['description'] !== '' ? $data['description'] : null,
                date('Y-m-d H:i:s'),
                $categoryId
            ]);

            AuditLog::log('update', 'categorie', $categoryId, ['nom' => $data['nom']]);
            Flash::success('La catégorie a été modifiée.');
            $this->app->redirect('/categories/' . $categoryId);
        } catch (\PDOException $e) {
            error_log('Erreur lors de la modification de catégorie : ' . $e->getMessage());
            $this->renderForm($data, ['general' => 'Impossible de modifier la catégorie. Vérifiez son nom et réessayez.'], true, 500, $categoryId);
        }
    }

    public function delete(string $id): void
    {
        $categoryId = $this->parseId($id);
        if ($categoryId === null) {
            $this->renderNotFound();
            return;
        }

        if (!$this->checkCsrf('/categories/' . $categoryId)) {
            return;
        }

        $category = $this->findActiveCategory($categoryId);
        if (!$category) {
            $this->renderNotFound();
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT COUNT(*) FROM livres
             WHERE categorie_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$categoryId]);
        if ((int)$stmt->fetchColumn() > 0) {
            Flash::error('Impossible de supprimer cette catégorie : elle contient encore des livres actifs.');
            $this->app->redirect('/categories/' . $categoryId);
            return;
        }

        try {
            $stmt = $this->app->db()->prepare(
                'UPDATE categories SET deleted_at = ?, updated_at = ?
                 WHERE id = ? AND deleted_at IS NULL'
            );
            $now = date('Y-m-d H:i:s');
            $stmt->execute([$now, $now, $categoryId]);

            AuditLog::log('delete', 'categorie', $categoryId, ['nom' => $category['nom']]);
            Flash::success('La catégorie a été supprimée.');
            $this->app->redirect('/categories');
        } catch (\PDOException $e) {
            error_log('Erreur lors de la suppression de catégorie : ' . $e->getMessage());
            Flash::error('Impossible de supprimer la catégorie pour le moment.');
            $this->app->redirect('/categories/' . $categoryId);
        }
    }

    private function renderForm(array $data, array $errors = [], bool $isEdit = false, int $status = 200, ?int $id = null): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $this->renderPage($isEdit ? 'Modifier une catégorie' : 'Nouvelle catégorie', 'categories/form', [
            'formData' => $data,
            'errors' => $errors,
            'isEdit' => $isEdit,
            'categoryId' => $id
        ]);
    }

    private function renderPage(string $title, string $view, array $data = []): void
    {
        $data['csrf_token'] = Csrf::get();
        $this->app->render('layout', [
            'title' => $title,
            'contentView' => $view,
            'contentData' => $data,
            'flashMessages' => Flash::get()
        ]);
    }

    private function renderNotFound(): void
    {
        $this->app->response()->status(404);
        $this->renderPage('Page non trouvée', 'errors/404');
    }

    private function checkCsrf(string $redirectTo): bool
    {
        if (Csrf::check()) {
            return true;
        }

        Flash::error('Le formulaire a expiré. Veuillez réessayer.');
        $this->app->redirect($redirectTo);
        return false;
    }

    private function formData(): array
    {
        $input = $this->app->request()->data;
        return [
            'nom' => is_string($input['nom'] ?? null) ? trim($input['nom']) : '',
            'description' => is_string($input['description'] ?? null) ? trim($input['description']) : ''
        ];
    }

    private function validateCategory(array $data, ?int $excludeId = null): array
    {
        $errors = [];
        if ($data['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        } else {
            $sql = 'SELECT id FROM categories WHERE nom = ? COLLATE NOCASE';
            $params = [$data['nom']];
            if ($excludeId !== null) {
                $sql .= ' AND id != ?';
                $params[] = $excludeId;
            }
            $stmt = $this->app->db()->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetch()) {
                $errors['nom'] = 'Une catégorie porte déjà ce nom.';
            }
        }

        if (strlen($data['description']) > 1000) {
            $errors['description'] = 'La description ne doit pas dépasser 1000 caractères.';
        }

        return $errors;
    }

    private function findActiveCategory(int $id): ?array
    {
        $stmt = $this->app->db()->prepare(
            'SELECT id, nom, description FROM categories WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        $category = $stmt->fetch();

        return $category ?: null;
    }

    private function parseId(string $id): ?int
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $validatedId === false ? null : $validatedId;
    }
}
