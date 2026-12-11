<?php

namespace app\controllers;

use app\core\Db;
use app\core\Flash;
use app\core\Form;
use app\core\ListQuery;
use app\core\Validator;
use app\core\View;
use app\models\AuditLog;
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
            'categories' => $this->categories(),
            'categorieId' => $categorieId,
            'dispo' => $dispo,
            'filtered' => $list->isFiltered(['categorie', 'disponibilite']),
        ]);
    }

    public function show($id): void
    {
        $livre = $this->find($id);
        if (!$livre) {
            View::notFound('Ce livre n\'existe pas ou a été mis à la corbeille.');
            return;
        }
        $empruntsEnCours = Db::all(
            "SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.statut, e.user_id, le.quantite,
                    a.id AS adherent_id, a.nom AS adherent_nom, a.prenom AS adherent_prenom
             FROM lignes_emprunt le
             JOIN emprunts e ON e.id = le.emprunt_id
             JOIN adherents a ON a.id = e.adherent_id
             WHERE le.livre_id = ? AND le.rendu = 0 AND e.statut = 'en_cours' AND e.deleted_at IS NULL
             ORDER BY e.date_retour_prevue",
            [$livre['id']]
        );
        foreach ($empruntsEnCours as &$e) {
            $e['en_retard'] = Emprunt::isOverdue($e);
        }
        unset($e);
        $nbEmpruntsTotal = (int) Db::value(
            'SELECT COUNT(DISTINCT le.emprunt_id) FROM lignes_emprunt le JOIN emprunts e ON e.id = le.emprunt_id WHERE le.livre_id = ? AND e.deleted_at IS NULL',
            [$livre['id']]
        );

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
            'categories' => $this->categories(),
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
        $errors = $this->validate($data, null, 0);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/livres/nouveau');
            return;
        }
        $now = Db::now();
        $fields = $this->fields($data);
        $id = Db::insert('livres', $fields + [
            'nb_disponibles' => $fields['nb_exemplaires'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        AuditLog::log('creation', 'livre', $id, ['titre' => $data['titre'], 'exemplaires' => $fields['nb_exemplaires']]);
        Flash::success('Livre « ' . $data['titre'] . ' » ajouté au catalogue.');
        $this->retenirEnvoi('/livres/' . $id);
        $this->redirect('/livres/' . $id);
    }

    public function edit($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $livre = $this->find($id);
        if (!$livre) {
            View::notFound();
            return;
        }
        $this->render('livres/form', [
            'title' => 'Modifier ' . $livre['titre'],
            'breadcrumb' => [['Livres', ListQuery::backUrl('livres', '/livres')], [$livre['titre'], '/livres/' . $livre['id']], ['Modifier', null]],
            'livre' => $livre,
            'categories' => $this->categories(),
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
        $livre = $this->find($id);
        if (!$livre) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/livres/' . $livre['id'] . '/modifier')) {
            return;
        }
        $data = $this->input();
        $empruntes = (int) $livre['nb_exemplaires'] - (int) $livre['nb_disponibles'];
        $errors = $this->validate($data, (int) $livre['id'], $empruntes);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/livres/' . $livre['id'] . '/modifier');
            return;
        }
        $fields = $this->fields($data);
        // Les exemplaires actuellement empruntes restent comptes : disponibles = total - empruntes
        $fields['nb_disponibles'] = $fields['nb_exemplaires'] - $empruntes;
        $changes = [];
        foreach ($fields as $key => $value) {
            if ((string) $livre[$key] !== (string) $value) {
                $changes[] = $key;
            }
        }
        Db::update('livres', $fields + ['updated_at' => Db::now()], 'id = ?', [$livre['id']]);
        AuditLog::log('modification', 'livre', (int) $livre['id'], ['champs' => $changes ?: ['aucun']]);
        Flash::success('Livre « ' . $data['titre'] . ' » mis à jour.');
        $this->redirect('/livres/' . $livre['id']);
    }

    public function delete($id): void
    {
        if (!$this->allow('gestionnaire')) {
            return;
        }
        $livre = $this->find($id);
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
        Db::update('livres', ['deleted_at' => Db::now(), 'updated_at' => Db::now()], 'id = ?', [$livre['id']]);
        AuditLog::log('suppression', 'livre', (int) $livre['id'], ['titre' => $livre['titre']]);
        Flash::success('« ' . $livre['titre'] . ' » placé dans la corbeille. Les emprunts passés qui le concernent restent lisibles.');
        $this->redirect(ListQuery::backUrl('livres', '/livres'));
    }

    /* ---------- outils ---------- */

    private function find($id): ?array
    {
        $id = $this->id($id);
        return $id ? Db::one(
            'SELECT l.*, c.nom AS categorie_nom, c.deleted_at AS categorie_supprimee FROM livres l LEFT JOIN categories c ON c.id = l.categorie_id
             WHERE l.id = ? AND l.deleted_at IS NULL',
            [$id]
        ) : null;
    }

    private function categories(): array
    {
        return Db::all('SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE');
    }

    private function validate(array $data, ?int $currentId, int $empruntes): array
    {
        $year = (int) date('Y');
        $v = (new Validator($data))
            ->required('isbn', 'ISBN')
            ->custom('isbn', [self::class, 'isbnValide'], 'ISBN invalide : 10 ou 13 chiffres (tirets autorisés), clé de contrôle comprise. Ex : 978-2-07-036822-8.')
            ->required('titre', 'Titre')->maxLength('titre', 200, 'Titre')
            ->required('auteur', 'Auteur')->maxLength('auteur', 150, 'Auteur')
            ->maxLength('editeur', 100, 'Éditeur')
            ->integer('annee', 'Année', 1450, $year)
            ->required('categorie_id', 'Catégorie')
            ->custom('categorie_id', fn ($id) => (bool) Db::value('SELECT 1 FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]), 'Choisissez une catégorie de la liste.')
            ->required('nb_exemplaires', 'Nombre d\'exemplaires')->integer('nb_exemplaires', 'Nombre d\'exemplaires', 0, 500);

        if (!$v->error('nb_exemplaires') && (int) $data['nb_exemplaires'] < $empruntes) {
            $v->addError('nb_exemplaires', "Impossible de descendre sous $empruntes : ce nombre d'exemplaires est actuellement emprunté.");
        }
        if (!$v->error('isbn')) {
            $isbn = self::normaliserIsbn($data['isbn']);
            $other = Db::one("SELECT id, deleted_at FROM livres WHERE replace(isbn, '-', '') = ? AND id != ?", [$isbn, $currentId ?? 0]);
            if ($other) {
                $v->addError('isbn', $other['deleted_at'] ? 'Un livre avec cet ISBN est dans la corbeille : restaurez-le plutôt.' : 'Un livre avec cet ISBN existe déjà dans le catalogue.');
            }
        }
        return $v->errors();
    }

    private function fields(array $data): array
    {
        return [
            'isbn' => trim($data['isbn']),
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'editeur' => ($data['editeur'] ?? '') !== '' ? $data['editeur'] : null,
            'annee' => ($data['annee'] ?? '') !== '' ? (int) $data['annee'] : null,
            'categorie_id' => (int) $data['categorie_id'],
            'nb_exemplaires' => (int) $data['nb_exemplaires'],
        ];
    }

    public static function normaliserIsbn(string $isbn): string
    {
        return strtoupper(str_replace(['-', ' '], '', $isbn));
    }

    /** Verifie la cle de controle d'un ISBN-10 ou ISBN-13 */
    public static function isbnValide(string $isbn): bool
    {
        $isbn = self::normaliserIsbn($isbn);
        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $digit = $isbn[$i] === 'X' ? 10 : (int) $isbn[$i];
                $sum += $digit * (10 - $i);
            }
            return $sum % 11 === 0;
        }
        if (preg_match('/^\d{13}$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 13; $i++) {
                $sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }
            return $sum % 10 === 0;
        }
        return false;
    }
}
