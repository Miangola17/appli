<?php

namespace app\controllers;

use app\core\Db;
use app\core\Flash;
use app\core\Form;
use app\core\ListQuery;
use app\core\Validator;
use app\core\View;
use app\models\AuditLog;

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
        $categorie = $this->find($id);
        if (!$categorie) {
            View::notFound('Cette catégorie n\'existe pas ou a été mise à la corbeille.');
            return;
        }
        $stats = Db::one(
            'SELECT COUNT(*) AS nb_livres, COALESCE(SUM(nb_exemplaires), 0) AS nb_exemplaires, COALESCE(SUM(nb_disponibles), 0) AS nb_disponibles
             FROM livres WHERE categorie_id = ? AND deleted_at IS NULL',
            [$categorie['id']]
        );
        $livres = Db::all(
            'SELECT id, titre, auteur, annee, nb_exemplaires, nb_disponibles FROM livres
             WHERE categorie_id = ? AND deleted_at IS NULL ORDER BY titre COLLATE NOCASE LIMIT 50',
            [$categorie['id']]
        );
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
        $errors = $this->validate($data, null);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/categories/nouveau');
            return;
        }
        $now = Db::now();
        $id = Db::insert('categories', [
            'nom' => $data['nom'],
            'description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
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
        $categorie = $this->find($id);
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
        $categorie = $this->find($id);
        if (!$categorie) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/categories/' . $categorie['id'] . '/modifier')) {
            return;
        }
        $data = $this->input();
        $errors = $this->validate($data, (int) $categorie['id']);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/categories/' . $categorie['id'] . '/modifier');
            return;
        }
        Db::update('categories', [
            'nom' => $data['nom'],
            'description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            'updated_at' => Db::now(),
        ], 'id = ?', [$categorie['id']]);
        AuditLog::log('modification', 'categorie', (int) $categorie['id'], ['nom' => $categorie['nom'] === $data['nom'] ? $data['nom'] : $categorie['nom'] . ' → ' . $data['nom']]);
        Flash::success('Catégorie « ' . $data['nom'] . ' » mise à jour.');
        $this->redirect('/categories/' . $categorie['id']);
    }

    public function delete($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $categorie = $this->find($id);
        if (!$categorie) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/categories/' . $categorie['id'])) {
            return;
        }
        $nb = (int) Db::value('SELECT COUNT(*) FROM livres WHERE categorie_id = ? AND deleted_at IS NULL', [$categorie['id']]);
        if ($nb > 0) {
            Flash::error("Suppression impossible : la catégorie contient encore $nb livre(s). Déplacez-les dans une autre catégorie d'abord.");
            $this->redirect('/categories/' . $categorie['id']);
            return;
        }
        Db::update('categories', ['deleted_at' => Db::now(), 'updated_at' => Db::now()], 'id = ?', [$categorie['id']]);
        AuditLog::log('suppression', 'categorie', (int) $categorie['id'], ['nom' => $categorie['nom']]);
        Flash::success('Catégorie « ' . $categorie['nom'] . ' » placée dans la corbeille.');
        $this->redirect(ListQuery::backUrl('categories', '/categories'));
    }

    private function find($id): ?array
    {
        $id = $this->id($id);
        return $id ? Db::one('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
    }

    private function validate(array $data, ?int $currentId): array
    {
        $v = (new Validator($data))
            ->required('nom', 'Nom')->maxLength('nom', 80, 'Nom')
            ->maxLength('description', 500, 'Description');
        if (!$v->error('nom')) {
            $other = Db::one('SELECT id, deleted_at FROM categories WHERE lower(nom) = lower(?) AND id != ?', [$data['nom'], $currentId ?? 0]);
            if ($other) {
                $v->addError('nom', $other['deleted_at'] ? 'Une catégorie de ce nom est dans la corbeille : restaurez-la plutôt.' : 'Une catégorie porte déjà ce nom.');
            }
        }
        return $v->errors();
    }
}
