<?php

namespace app\controllers;

use app\core\Csrf;
use app\core\Flash;
use app\models\AuditLog;
use flight\Engine;

class LivreController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $search = is_string($query['search'] ?? null) ? trim($query['search']) : '';
        $categoryId = is_string($query['categorie_id'] ?? null) ? filter_var($query['categorie_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $availability = is_string($query['disponible'] ?? null) ? $query['disponible'] : '';
        $sort = is_string($query['sort'] ?? null) ? $query['sort'] : 'titre';
        $direction = strtolower(is_string($query['direction'] ?? null) ? $query['direction'] : 'asc');
        $pageInput = is_string($query['page'] ?? null) ? filter_var($query['page'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $page = $pageInput === false ? 1 : $pageInput;
        $perPage = 20;

        $sortColumns = [
            'titre' => 'l.titre',
            'auteur' => 'l.auteur',
            'isbn' => 'l.isbn',
            'categorie' => 'c.nom',
            'exemplaires' => 'l.nb_exemplaires',
            'disponibles' => 'l.nb_disponibles'
        ];
        if (!isset($sortColumns[$sort])) {
            $sort = 'titre';
        }
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        $where = ['l.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $where[] = '(l.titre LIKE ? OR l.auteur LIKE ? OR l.isbn LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if ($categoryId !== false) {
            $where[] = 'l.categorie_id = ?';
            $params[] = $categoryId;
        } else {
            $categoryId = null;
        }
        if ($availability === '1') {
            $where[] = 'l.nb_disponibles > 0';
        } elseif ($availability === '0') {
            $where[] = 'l.nb_disponibles = 0';
        } else {
            $availability = '';
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $this->app->db()->prepare(
            "SELECT COUNT(*) FROM livres l WHERE $whereSql"
        );
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->app->db()->prepare(
            "SELECT l.id, l.isbn, l.titre, l.auteur, l.annee, l.nb_exemplaires, l.nb_disponibles,
                    c.nom AS categorie_nom
             FROM livres l
             LEFT JOIN categories c ON c.id = l.categorie_id
             WHERE $whereSql
             ORDER BY {$sortColumns[$sort]} $direction, l.id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->execute(array_merge($params, [$perPage, $offset]));
        $livres = $stmt->fetchAll();

        $stmt = $this->app->db()->prepare(
            'SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE'
        );
        $stmt->execute();

        $this->renderPage('Livres', 'livres/liste', [
            'livres' => $livres,
            'categories' => $stmt->fetchAll(),
            'search' => $search,
            'categorieId' => $categoryId,
            'disponible' => $availability,
            'sort' => $sort,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'queryParams' => [
                'search' => $search,
                'categorie_id' => $categoryId,
                'disponible' => $availability,
                'sort' => $sort,
                'direction' => $direction
            ]
        ]);
    }

    public function create(): void
    {
        $this->renderForm($this->emptyFormData());
    }

    public function store(): void
    {
        if (!$this->checkCsrf('/livres/nouveau')) {
            return;
        }

        $data = $this->formData();
        $errors = $this->validateBook($data);
        if ($errors !== []) {
            $this->renderForm($data, $errors, false, 422);
            return;
        }

        $isbn = $this->normalizeIsbn($data['isbn']);
        $categoryId = $data['categorie_id'] !== '' ? (int)$data['categorie_id'] : null;
        $copies = (int)$data['nb_exemplaires'];
        $year = $data['annee'] !== '' ? (int)$data['annee'] : null;

        try {
            $now = date('Y-m-d H:i:s');
            $stmt = $this->app->db()->prepare(
                'INSERT INTO livres
                    (isbn, titre, auteur, editeur, annee, categorie_id, nb_exemplaires, nb_disponibles, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $isbn,
                $data['titre'],
                $data['auteur'],
                $data['editeur'] !== '' ? $data['editeur'] : null,
                $year,
                $categoryId,
                $copies,
                $copies,
                $now,
                $now
            ]);

            $id = (int)$this->app->db()->lastInsertId();
            AuditLog::log('create', 'livre', $id, ['isbn' => $isbn, 'titre' => $data['titre']]);
            Flash::success('Le livre a été créé.');
            $this->app->redirect('/livres/' . $id);
        } catch (\PDOException $e) {
            error_log('Erreur lors de la création de livre : ' . $e->getMessage());
            $this->renderForm($data, ['general' => 'Impossible de créer le livre. Vérifiez son ISBN et réessayez.'], false, 500);
        }
    }

    public function show(string $id): void
    {
        $bookId = $this->parseId($id);
        if ($bookId === null) {
            $this->renderNotFound();
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT l.*, c.nom AS categorie_nom
             FROM livres l
             LEFT JOIN categories c ON c.id = l.categorie_id
             WHERE l.id = ? AND l.deleted_at IS NULL'
        );
        $stmt->execute([$bookId]);
        $livre = $stmt->fetch();
        if (!$livre) {
            $this->renderNotFound();
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT e.id AS emprunt_id, e.date_emprunt, e.date_retour_prevue,
                    a.nom AS adherent_nom, a.prenom AS adherent_prenom,
                    le.quantite
             FROM lignes_emprunt le
             JOIN emprunts e ON e.id = le.emprunt_id
             JOIN adherents a ON a.id = e.adherent_id
             WHERE le.livre_id = ? AND le.rendu = 0
               AND e.statut = ? AND e.deleted_at IS NULL
             ORDER BY e.date_retour_prevue'
        );
        $stmt->execute([$bookId, 'en_cours']);

        $this->renderPage('Livre : ' . $livre['titre'], 'livres/fiche', [
            'livre' => $livre,
            'empruntsEnCours' => $stmt->fetchAll()
        ]);
    }

    public function edit(string $id): void
    {
        $bookId = $this->parseId($id);
        if ($bookId === null) {
            $this->renderNotFound();
            return;
        }

        $livre = $this->findActiveBook($bookId);
        if (!$livre) {
            $this->renderNotFound();
            return;
        }

        $this->renderForm($livre, [], true, 200, $bookId);
    }

    public function update(string $id): void
    {
        $bookId = $this->parseId($id);
        if ($bookId === null) {
            $this->renderNotFound();
            return;
        }

        if (!$this->checkCsrf('/livres/' . $bookId . '/modifier')) {
            return;
        }

        $livre = $this->findActiveBook($bookId);
        if (!$livre) {
            $this->renderNotFound();
            return;
        }

        $data = $this->formData();
        $errors = $this->validateBook($data, $bookId);
        if ($errors === []) {
            $borrowed = max(0, (int)$livre['nb_exemplaires'] - (int)$livre['nb_disponibles']);
            if ((int)$data['nb_exemplaires'] < $borrowed) {
                $errors['nb_exemplaires'] = 'Le nombre total ne peut pas être inférieur aux exemplaires actuellement empruntés (' . $borrowed . ').';
            }
        }
        if ($errors !== []) {
            $this->renderForm($data, $errors, true, 422, $bookId);
            return;
        }

        $isbn = $this->normalizeIsbn($data['isbn']);
        $categoryId = $data['categorie_id'] !== '' ? (int)$data['categorie_id'] : null;
        $copies = (int)$data['nb_exemplaires'];
        $borrowed = max(0, (int)$livre['nb_exemplaires'] - (int)$livre['nb_disponibles']);
        $available = $copies - $borrowed;
        $year = $data['annee'] !== '' ? (int)$data['annee'] : null;

        try {
            $stmt = $this->app->db()->prepare(
                'UPDATE livres
                 SET isbn = ?, titre = ?, auteur = ?, editeur = ?, annee = ?, categorie_id = ?,
                     nb_exemplaires = ?, nb_disponibles = ?, updated_at = ?
                 WHERE id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([
                $isbn,
                $data['titre'],
                $data['auteur'],
                $data['editeur'] !== '' ? $data['editeur'] : null,
                $year,
                $categoryId,
                $copies,
                $available,
                date('Y-m-d H:i:s'),
                $bookId
            ]);

            AuditLog::log('update', 'livre', $bookId, ['isbn' => $isbn, 'titre' => $data['titre']]);
            Flash::success('Le livre a été modifié.');
            $this->app->redirect('/livres/' . $bookId);
        } catch (\PDOException $e) {
            error_log('Erreur lors de la modification de livre : ' . $e->getMessage());
            $this->renderForm($data, ['general' => 'Impossible de modifier le livre. Vérifiez son ISBN et réessayez.'], true, 500, $bookId);
        }
    }

    public function delete(string $id): void
    {
        $bookId = $this->parseId($id);
        if ($bookId === null) {
            $this->renderNotFound();
            return;
        }

        if (!$this->checkCsrf('/livres/' . $bookId)) {
            return;
        }

        $livre = $this->findActiveBook($bookId);
        if (!$livre) {
            $this->renderNotFound();
            return;
        }

        try {
            $now = date('Y-m-d H:i:s');
            $stmt = $this->app->db()->prepare(
                'UPDATE livres SET deleted_at = ?, updated_at = ?
                 WHERE id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$now, $now, $bookId]);

            AuditLog::log('delete', 'livre', $bookId, ['isbn' => $livre['isbn'], 'titre' => $livre['titre']]);
            Flash::success('Le livre a été supprimé. Son historique d’emprunts est conservé.');
            $this->app->redirect('/livres');
        } catch (\PDOException $e) {
            error_log('Erreur lors de la suppression de livre : ' . $e->getMessage());
            Flash::error('Impossible de supprimer le livre pour le moment.');
            $this->app->redirect('/livres/' . $bookId);
        }
    }

    private function renderForm(array $data, array $errors = [], bool $isEdit = false, int $status = 200, ?int $id = null): void
    {
        if ($status !== 200) {
            $this->app->response()->status($status);
        }

        $stmt = $this->app->db()->prepare(
            'SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE'
        );
        $stmt->execute();

        $this->renderPage($isEdit ? 'Modifier un livre' : 'Nouveau livre', 'livres/form', [
            'formData' => $data,
            'categories' => $stmt->fetchAll(),
            'errors' => $errors,
            'isEdit' => $isEdit,
            'bookId' => $id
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
        $fields = ['isbn', 'titre', 'auteur', 'editeur', 'annee', 'categorie_id', 'nb_exemplaires'];
        $data = [];
        foreach ($fields as $field) {
            $data[$field] = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
        }

        return $data;
    }

    private function emptyFormData(): array
    {
        return [
            'isbn' => '',
            'titre' => '',
            'auteur' => '',
            'editeur' => '',
            'annee' => '',
            'categorie_id' => '',
            'nb_exemplaires' => '1'
        ];
    }

    private function validateBook(array $data, ?int $excludeId = null): array
    {
        $errors = [];
        $isbn = $this->normalizeIsbn($data['isbn']);
        if ($isbn === null) {
            $errors['isbn'] = 'Saisissez un ISBN-10 ou ISBN-13 valide (chiffres, espaces ou tirets).';
        } else {
            $sql = "SELECT id FROM livres WHERE REPLACE(REPLACE(UPPER(isbn), '-', ''), ' ', '') = ?";
            $params = [$isbn];
            if ($excludeId !== null) {
                $sql .= ' AND id != ?';
                $params[] = $excludeId;
            }
            $stmt = $this->app->db()->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetch()) {
                $errors['isbn'] = 'Cet ISBN est déjà utilisé.';
            }
        }

        foreach (['titre' => 'titre', 'auteur' => 'auteur'] as $field => $label) {
            if ($data[$field] === '') {
                $errors[$field] = 'Le ' . $label . ' est obligatoire.';
            } elseif (strlen($data[$field]) > 200) {
                $errors[$field] = 'Ce champ ne doit pas dépasser 200 caractères.';
            }
        }
        if (strlen($data['editeur']) > 150) {
            $errors['editeur'] = 'L’éditeur ne doit pas dépasser 150 caractères.';
        }

        if ($data['annee'] !== '') {
            $year = filter_var($data['annee'], FILTER_VALIDATE_INT);
            if ($year === false || $year < 1 || $year > (int)date('Y') + 1) {
                $errors['annee'] = 'Saisissez une année valide.';
            }
        }

        $copies = filter_var($data['nb_exemplaires'], FILTER_VALIDATE_INT);
        if ($copies === false || $copies < 0 || $copies > 1000000) {
            $errors['nb_exemplaires'] = 'Le nombre d’exemplaires doit être un entier entre 0 et 1 000 000.';
        }

        if ($data['categorie_id'] !== '') {
            $categoryId = filter_var($data['categorie_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($categoryId === false) {
                $errors['categorie_id'] = 'Sélectionnez une catégorie valide.';
            } else {
                $stmt = $this->app->db()->prepare(
                    'SELECT id FROM categories WHERE id = ? AND deleted_at IS NULL'
                );
                $stmt->execute([$categoryId]);
                if (!$stmt->fetch()) {
                    $errors['categorie_id'] = 'La catégorie sélectionnée n’existe plus.';
                }
            }
        }

        return $errors;
    }

    private function normalizeIsbn(string $isbn): ?string
    {
        $normalized = preg_replace('/[\s-]+/', '', strtoupper(trim($isbn)));
        if ($normalized === null) {
            return null;
        }

        if (preg_match('/^\d{13}$/', $normalized) === 1) {
            return $normalized;
        }
        if (preg_match('/^\d{9}[\dX]$/', $normalized) === 1) {
            return $normalized;
        }

        return null;
    }

    private function findActiveBook(int $id): ?array
    {
        $stmt = $this->app->db()->prepare(
            'SELECT * FROM livres WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        $livre = $stmt->fetch();

        return $livre ?: null;
    }

    private function parseId(string $id): ?int
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $validatedId === false ? null : $validatedId;
    }
}
