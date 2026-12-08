<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\Validator;
use flight\Engine;

/**
 * AdherentController - Gestion des adherents
 */
class AdherentController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Liste des adherents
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
            $where .= ' AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ?)';
            $params = ["%$search%", "%$search%", "%$search%"];
        }

        $stmt = $this->app->db()->prepare("SELECT COUNT(*) FROM adherents WHERE $where");
        $stmt->execute($params);
        $total = $stmt->fetch()[0];
        $totalPages = ceil($total / $perPage);

        $stmt = $this->app->db()->prepare("SELECT * FROM adherents WHERE $where ORDER BY nom LIMIT ? OFFSET ?");
        $stmt->execute(array_merge($params, [$perPage, $offset]));
        $adherents = $stmt->fetchAll();

        $this->app->render('adherents/index', [
            'adherents' => $adherents,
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

        $this->app->render('adherents/create', [
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Creer un adherent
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
        $validator->required('prenom');
        $validator->required('email');
        $validator->email('email');
        $validator->required('telephone');

        if ($validator->fails()) {
            Flash::error('Donnees invalides.');
            $this->app->redirect('/adherents/nouveau');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT id FROM adherents WHERE email = ? AND deleted_at IS NULL');
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            Flash::error('Cet email est deja utilise.');
            $this->app->redirect('/adherents/nouveau');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'INSERT INTO adherents (nom, prenom, email, telephone, adresse) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['nom'],
            $data['prenom'],
            $data['email'],
            $data['telephone'],
            $data['adresse'] ?? ''
        ]);

        Flash::success('Adherent cree avec succes.');
        $this->app->redirect('/adherents');
    }

    /**
     * Afficher un adherent
     */
    public function show(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT * FROM adherents WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $adherent = $stmt->fetch();

        if (!$adherent) {
            Flash::error('Adherent introuvable.');
            $this->app->redirect('/adherents');
            return;
        }

        $this->app->render('adherents/show', [
            'adherent' => $adherent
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

        $stmt = $this->app->db()->prepare('SELECT * FROM adherents WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $adherent = $stmt->fetch();

        if (!$adherent) {
            Flash::error('Adherent introuvable.');
            $this->app->redirect('/adherents');
            return;
        }

        $this->app->render('adherents/edit', [
            'adherent' => $adherent,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Modifier un adherent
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
        $validator->required('prenom');
        $validator->required('email');
        $validator->email('email');
        $validator->required('telephone');

        if ($validator->fails()) {
            Flash::error('Donnees invalides.');
            $this->app->redirect('/adherents/' . $id . '/modifier');
            return;
        }

        $stmt = $this->app->db()->prepare('SELECT id FROM adherents WHERE email = ? AND id != ? AND deleted_at IS NULL');
        $stmt->execute([$data['email'], $id]);
        if ($stmt->fetch()) {
            Flash::error('Cet email est deja utilise.');
            $this->app->redirect('/adherents/' . $id . '/modifier');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'UPDATE adherents SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ? WHERE id = ?'
        );
        $stmt->execute([
            $data['nom'],
            $data['prenom'],
            $data['email'],
            $data['telephone'],
            $data['adresse'] ?? '',
            $id
        ]);

        Flash::success('Adherent modifie avec succes.');
        $this->app->redirect('/adherents/' . $id);
    }

    /**
     * Supprimer un adherent (soft delete)
     */
    public function delete(int $id): void
    {
        if (!Auth::check()) {
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        // Verifier s'il y a des emprunts en cours
        $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM emprunts WHERE adherent_id = ? AND date_retour IS NULL');
        $stmt->execute([$id]);
        $empruntsEnCours = $stmt->fetch()[0];

        if ($empruntsEnCours > 0) {
            Flash::error('Cet adherent a des emprunts en cours. Impossible de supprimer.');
            $this->app->redirect('/adherents/' . $id);
            return;
        }

        $stmt = $this->app->db()->prepare('UPDATE adherents SET deleted_at = ? WHERE id = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $id]);

        Flash::success('Adherent supprime avec succes.');
        $this->app->redirect('/adherents');
    }
}
