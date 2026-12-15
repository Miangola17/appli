<?php

namespace app\controllers;

use app\core\Db;
use app\core\Flash;
use app\core\Form;
use app\core\ListQuery;
use app\core\View;
use app\models\AuditLog;
use app\models\Categorie;
use app\models\Emprunt;
use app\models\Livre;

/**
 * LivreController - livres (= produits) : catalogue, fiche, formulaire, suppression.
 * Lecture : bibliothecaire et plus. Ecriture : gestionnaire et plus.
 */
class LivreController extends BaseController
{
    public function index(): void
    {
        $list = new ListQuery('livres', [
            'titre' => 'l.titre COLLATE NOCASE',
            'auteur' => 'l.auteur COLLATE NOCASE, l.titre COLLATE NOCASE',
            'annee' => 'l.annee',
            'categorie' => 'c.nom COLLATE NOCASE, l.titre COLLATE NOCASE',
            'disponibles' => 'l.nb_disponibles',
        ], 'titre');

        $where = ['l.deleted_at IS NULL'];
        $params = [];
        if ($list->search() !== '') {
            $where[] = "(l.titre LIKE ? ESCAPE '\\' OR l.auteur LIKE ? ESCAPE '\\' OR l.isbn LIKE ? ESCAPE '\\' OR replace(l.isbn, '-', '') LIKE ? ESCAPE '\\')";
            array_push($params, $list->like(), $list->like(), $list->like(), '%' . addcslashes(str_replace('-', '', $list->search()), '%_\\') . '%');
        }
        $categorieId = $list->int('categorie');
        if ($categorieId) {
            $where[] = 'l.categorie_id = ?';
            $params[] = $categorieId;
        }
        $dispo = $list->choice('disponibilite', ['disponible', 'indisponible', 'stock_bas']);
        if ($dispo === 'disponible') {
            $where[] = 'l.nb_disponibles > 0';
        } elseif ($dispo === 'indisponible') {
            $where[] = 'l.nb_disponibles = 0';
        } elseif ($dispo === 'stock_bas') {
            $where[] = 'l.nb_disponibles > 0 AND l.nb_disponibles <= ?';
            $params[] = Livre::SEUIL_STOCK_BAS;
        }

        $rows = $list->fetch(
            'SELECT l.*, c.nom AS categorie_nom',
            'FROM livres l LEFT JOIN categories c ON c.id = l.categorie_id WHERE ' . implode(' AND ', $where),
            $params
        );

        $this->render('livres/liste', [
            'title' => 'Livres',
            'list' => $list,
            'livres' => $rows,
            'categories' => Categorie::listForSelect(),
            'categorieId' => $categorieId,
            'dispo' => $dispo,
            'filtered' => $list->isFiltered(['categorie', 'disponibilite']),
        ]);
    }

    public function show($id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            View::notFound('Ce livre n\'existe pas ou a été mis à la corbeille.');
            return;
        }
        $empruntsEnCours = Livre::empruntsEnCours($livre['id']);
        $nbEmpruntsTotal = Livre::nbEmpruntsTotal($livre['id']);

        $this->render('livres/fiche', [
            'title' => $livre['titre'],
            'breadcrumb' => [['Livres', ListQuery::backUrl('livres', '/livres')], [$livre['titre'], null]],
            'livre' => $livre,
            'empruntsEnCours' => $empruntsEnCours,
            'nbEmpruntsTotal' => $nbEmpruntsTotal,
            'historique' => can('gestionnaire') ? AuditLog::forEntity('livre', (int) $livre['id']) : [],
            'backUrl' => ListQuery::backUrl('livres', '/livres'),
        ]);
    }

    public function create(): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $categorieId = $this->id($_GET['categorie'] ?? '');
        $this->render('livres/form', [
            'title' => 'Nouveau livre',
            'breadcrumb' => [['Livres', ListQuery::backUrl('livres', '/livres')], ['Nouveau livre', null]],
            'livre' => ['nb_exemplaires' => 1, 'categorie_id' => $categorieId],
            'categories' => Categorie::listForSelect(),
            'action' => '/livres',
            'cancelUrl' => ListQuery::backUrl('livres', '/livres'),
            'empruntes' => 0,
        ]);
    }

    public function store(): void
    {
        if (!$this->allow('gestionnaire') || !$this->csrfOk('/livres/nouveau') || $this->dejaEnvoye()) {
            return;
        }
        $data = $this->input();
        $errors = Livre::validate($data, null, 0);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/livres/nouveau');
            return;
        }
        $id = Livre::create($data);
        AuditLog::log('creation', 'livre', $id, ['titre' => $data['titre'], 'exemplaires' => $data['nb_exemplaires']]);
        Flash::success('Livre « ' . $data['titre'] . ' » ajouté au catalogue.');
        $this->retenirEnvoi('/livres/' . $id);
        $this->redirect('/livres/' . $id);
    }

    public function edit($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $livre = Livre::find($id);
        if (!$livre) {
            View::notFound();
            return;
        }
        $this->render('livres/form', [
            'title' => 'Modifier ' . $livre['titre'],
            'breadcrumb' => [['Livres', ListQuery::backUrl('livres', '/livres')], [$livre['titre'], '/livres/' . $livre['id']], ['Modifier', null]],
            'livre' => $livre,
            'categories' => Categorie::listForSelect(),
            'action' => '/livres/' . $livre['id'],
            'cancelUrl' => '/livres/' . $livre['id'],
            'empruntes' => (int) $livre['nb_exemplaires'] - (int) $livre['nb_disponibles'],
        ]);
    }

    public function update($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $livre = Livre::find($id);
        if (!$livre) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/livres/' . $livre['id'] . '/modifier')) {
            return;
        }
        $data = $this->input();
        $empruntes = (int) $livre['nb_exemplaires'] - (int) $livre['nb_disponibles'];
        $errors = Livre::validate($data, (int) $livre['id'], $empruntes);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/livres/' . $livre['id'] . '/modifier');
            return;
        }
        Livre::update((int) $livre['id'], $data, $empruntes);
        AuditLog::log('modification', 'livre', (int) $livre['id'], ['titre' => $livre['titre']]);
        Flash::success('Livre « ' . $data['titre'] . ' » mis à jour.');
        $this->redirect('/livres/' . $livre['id']);
    }

    public function delete($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $livre = Livre::find($id);
        if (!$livre) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/livres/' . $livre['id'])) {
            return;
        }
        $empruntes = (int) $livre['nb_exemplaires'] - (int) $livre['nb_disponibles'];
        if ($empruntes > 0) {
            Flash::error("Suppression impossible : $empruntes exemplaire(s) de ce livre sont actuellement empruntés.");
            $this->redirect('/livres/' . $livre['id']);
            return;
        }
        Livre::delete((int) $livre['id']);
        AuditLog::log('suppression', 'livre', (int) $livre['id'], ['titre' => $livre['titre']]);
        Flash::success('« ' . $livre['titre'] . ' » placé dans la corbeille. Les emprunts passés qui le concernent restent lisibles.');
        $this->redirect(ListQuery::backUrl('livres', '/livres'));
    }

}
