<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\Validator;
use flight\Engine;

/**
 * LivreController - Gestion des livres
 */
class LivreController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Liste des livres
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
        $categorie = $this->app->request()->query['categorie'] ?? '';

        $where = 'deleted_at IS NULL';
        $params = [];

        if (!empty($search)) {
            $where .= ' AND (titre LIKE ? OR auteur LIKE ? OR isbn LIKE ?)';
            $params = ["%$search%", "%$search%", "%$search%"];
        }

        if (!empty($categorie)) {
            $where .= ' AND categorie_id = ?';
            $params[] = $categorie;
        }

        $stmt = $this->app->db()->prepare("SELECT COUNT(*) FROM livres WHERE $where");
        $stmt->execute($params);
        $total = $stmt->fetch()[0];
        $totalPages = ceil($total / $perPage);

        $stmt = $this->app->db()->prepare("SELECT l.*, c.nom as categorie_nom FROM livres l LEFT JOIN categories c ON l.categorie_id = c.id WHERE $where ORDER BY titre LIMIT ? OFFSET ?");
        $stmt->execute(array_merge($params, [$perPage, $offset]));
        $livres = $stmt->fetchAll();

        $stmt = $this->app->db()->prepare('SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY nom');
        $stmt->execute();
        $categories = $stmt->fetchAll();

        $this->app->render('livres/index', [
            'livres' => $livres,
            'categories' => $categories,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'search' => $search,
            'categorie' => $categorie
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

        $stmt = $this->app->db()->prepare('SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY nom');
        $stmt->execute();
        $categories = $stmt->fetchAll();

        $this->app->render('livres/create', [
            'categories' => $categories,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Creer un livre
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
        $validator->required('titre');
        $validator->required('auteur');
        $validator->required('isbn');
        $validator->required('exemplaires');

        if ($validator->fails()) {
            Flash::error('Donnees invalides.');
            $this->app->redirect('/livres/nouveau');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT id FROM livres WHERE isbn = ? AND deleted_at IS NULL');
        $stmt->execute([$data['isbn']]);
        if ($stmt->fetch()) {
            Flash::error('Cet ISBN est deja utilise.');
            $this->app->redirect('/livres/nouveau');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'INSERT INTO livres (titre, auteur, isbn, categorie_id, exemplaires, description) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['titre'],
            $data['auteur'],
            $data['isbn'],
            $data['categorie_id'] ?? null,
            $data['exemplaires'],
            $data['description'] ?? ''
        ]);

        Flash::success('Livre cree avec succes.');
        $this->app->redirect('/livres');
    }

    /**
     * Afficher un livre
     */
    public function show(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT l.*, c.nom as categorie_nom FROM livres l LEFT JOIN categories c ON l.categorie_id = c.id WHERE l.id = ? AND l.deleted_at IS NULL');
        $stmt->execute([$id]);
        $livre = $stmt->fetch();

        if (!$livre) {
            Flash::error('Livre introuvable.');
            $this->app->redirect('/livres');
            return;
        }

        $this->app->render('livres/show', [
            'livre' => $livre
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

        $stmt = $this->app->db()->prepare('SELECT * FROM livres WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $livre = $stmt->fetch();

        if (!$livre) {
            Flash::error('Livre introuvable.');
            $this->app->redirect('/livres');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY nom');
        $stmt->execute();
        $categories = $stmt->fetchAll();

        $this->app->render('livres/edit', [
            'livre' => $livre,
            'categories' => $categories,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Modifier un livre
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
        $validator->required('titre');
        $validator->required('auteur');
        $validator->required('isbn');
        $validator->required('exemplaires');

        if ($validator->fails()) {
            Flash::error('Donnees invalides.');
            $this->app->redirect('/livres/' . $id . '/modifier');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT id FROM livres WHERE isbn = ? AND id != ? AND deleted_at IS NULL');
        $stmt->execute([$data['isbn'], $id]);
        if ($stmt->fetch()) {
            Flash::error('Cet ISBN est deja utilise.');
            $this->app->redirect('/livres/' . $id . '/modifier');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'UPDATE livres SET titre = ?, auteur = ?, isbn = ?, categorie_id = ?, exemplaires = ?, description = ? WHERE id = ?'
        );
        $stmt->execute([
            $data['titre'],
            $data['auteur'],
            $data['isbn'],
            $data['categorie_id'] ?? null,
            $data['exemplaires'],
            $data['description'] ?? '',
            $id
        ]);

        Flash::success('Livre modifie avec succes.');
        $this->app->redirect('/livres/' . $id);
    }

    /**
     * Supprimer un livre (soft delete)
     */
    public function delete(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        // Verifier s'il y a des emprunts en cours
        $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM emprunts WHERE livre_id = ? AND date_retour IS NULL');
        $stmt->execute([$id]);
        $empruntsEnCours = $stmt->fetch()[0];

        if ($empruntsEnCours > 0) {
            Flash::error('Ce livre a des emprunts en cours. Impossible de supprimer.');
            $this->app->redirect('/livres/' . $id);
            return;
        }

        $stmt = $this->app->db()->prepare('UPDATE livres SET deleted_at = ? WHERE id = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $id]);

        Flash::success('Livre supprime avec succes.');
        $this->app->redirect('/livres');
    }
}
