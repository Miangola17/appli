<?php

namespace app\controllers;

use app\core\Db;
use app\core\Flash;
use app\core\Form;
use app\core\ListQuery;
use app\core\View;
use app\models\AuditLog;
use app\models\Categorie;

/**
 * CategorieController - categories (genres) des livres.
 * Lecture : bibliothecaire et plus. Ecriture : gestionnaire et plus.
 */
class CategorieController extends BaseController
{
    public function index(): void
    {
        $list = new ListQuery('categories', [
            'nom' => 'c.nom COLLATE NOCASE',
            'livres' => 'nb_livres',
            'disponibles' => 'nb_disponibles',
        ], 'nom');

        $where = 'c.deleted_at IS NULL';
        $params = [];
        if ($list->search() !== '') {
            $where .= " AND (c.nom LIKE ? ESCAPE '\\' OR c.description LIKE ? ESCAPE '\\')";
            $params = [$list->like(), $list->like()];
        }
        $rows = $list->fetch(
            'SELECT c.*,
                (SELECT COUNT(*) FROM livres l WHERE l.categorie_id = c.id AND l.deleted_at IS NULL) AS nb_livres,
                (SELECT COALESCE(SUM(l.nb_disponibles), 0) FROM livres l WHERE l.categorie_id = c.id AND l.deleted_at IS NULL) AS nb_disponibles',
            "FROM categories c WHERE $where",
            $params
        );
        $this->render('categories/liste', [
            'title' => 'Catégories',
            'list' => $list,
            'categories' => $rows,
            'filtered' => $list->isFiltered([]),
        ]);
    }

    public function show($id): void
    {
        $categorie = Categorie::find($id);
        if (!$categorie) {
            View::notFound('Cette catégorie n\'existe pas ou a été mise à la corbeille.');
            return;
        }
        $stats = Categorie::stats($id);
        $livres = Categorie::livres($id);
        $this->render('categories/fiche', [
            'title' => $categorie['nom'],
            'breadcrumb' => [['Catégories', ListQuery::backUrl('categories', '/categories')], [$categorie['nom'], null]],
            'categorie' => $categorie,
            'stats' => $stats,
            'livres' => $livres,
            'historique' => can('gestionnaire') ? AuditLog::forEntity('categorie', (int) $categorie['id']) : [],
            'backUrl' => ListQuery::backUrl('categories', '/categories'),
        ]);
    }

    public function create(): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $this->render('categories/form', [
            'title' => 'Nouvelle catégorie',
            'breadcrumb' => [['Catégories', ListQuery::backUrl('categories', '/categories')], ['Nouvelle catégorie', null]],
            'categorie' => [],
            'action' => '/categories',
            'cancelUrl' => ListQuery::backUrl('categories', '/categories'),
        ]);
    }

    public function store(): void
    {
        if (!$this->allow('gestionnaire') || !$this->csrfOk('/categories/nouveau') || $this->dejaEnvoye()) {
            return;
        }
        $data = $this->input();
        $errors = Categorie::validate($data);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/categories/nouveau');
            return;
        }
        $id = Categorie::create($data['nom'], ($data['description'] ?? '') !== '' ? $data['description'] : null);
        AuditLog::log('creation', 'categorie', $id, ['nom' => $data['nom']]);
        Flash::success('Catégorie « ' . $data['nom'] . ' » créée.');
        $this->retenirEnvoi('/categories/' . $id);
        $this->redirect('/categories/' . $id);
    }

    public function edit($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $categorie = Categorie::find($id);
        if (!$categorie) {
            View::notFound();
            return;
        }
        $this->render('categories/form', [
            'title' => 'Modifier ' . $categorie['nom'],
            'breadcrumb' => [['Catégories', ListQuery::backUrl('categories', '/categories')], [$categorie['nom'], '/categories/' . $categorie['id']], ['Modifier', null]],
            'categorie' => $categorie,
            'action' => '/categories/' . $categorie['id'],
            'cancelUrl' => '/categories/' . $categorie['id'],
        ]);
    }

    public function update($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $categorie = Categorie::find($id);
        if (!$categorie) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/categories/' . $categorie['id'] . '/modifier')) {
            return;
        }
        $data = $this->input();
        $errors = Categorie::validate($data, (int) $categorie['id']);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/categories/' . $categorie['id'] . '/modifier');
            return;
        }
        Categorie::update((int) $categorie['id'], $data['nom'], ($data['description'] ?? '') !== '' ? $data['description'] : null);
        AuditLog::log('modification', 'categorie', (int) $categorie['id'], ['nom' => $categorie['nom'] === $data['nom'] ? $data['nom'] : $categorie['nom'] . ' → ' . $data['nom']]);
        Flash::success('Catégorie « ' . $data['nom'] . ' » mise à jour.');
        $this->redirect('/categories/' . $categorie['id']);
    }

    public function delete($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $categorie = Categorie::find($id);
        if (!$categorie) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/categories/' . $categorie['id'])) {
            return;
        }
        if (Categorie::hasLivres((int) $categorie['id'])) {
            $nb = (int) Db::value('SELECT COUNT(*) FROM livres WHERE categorie_id = ? AND deleted_at IS NULL', [$categorie['id']]);
            Flash::error("Suppression impossible : la catégorie contient encore $nb livre(s). Déplacez-les dans une autre catégorie d'abord.");
            $this->redirect('/categories/' . $categorie['id']);
            return;
        }
        Categorie::delete((int) $categorie['id']);
        AuditLog::log('suppression', 'categorie', (int) $categorie['id'], ['nom' => $categorie['nom']]);
        Flash::success('Catégorie « ' . $categorie['nom'] . ' » placée dans la corbeille.');
        $this->redirect(ListQuery::backUrl('categories', '/categories'));
    }

}
