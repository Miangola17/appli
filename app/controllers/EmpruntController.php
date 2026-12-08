<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use app\core\Validator;
use app\models\AuditLog;
use app\utils\EmpruntHelper;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\Engine;

/**
 * EmpruntController - Gestion des emprunts
 * 
 * Permet de creer, consulter, retourner et annuler des emprunts.
 * Un bibliothecaire ne peut modifier que ses propres emprunts.
 */
class EmpruntController
{
    private Engine $app;

    private function parseEmpruntId(string $id): ?int
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $validatedId === false ? null : $validatedId;
    }

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Affiche la liste des emprunts (pagination, tri, recherche, filtres)
     */
    public function index(): void
    {
        $page = (int)($this->app->request()->query['page'] ?? 1);
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        // Filtre pour les bibliothecaires : ne voir que leurs propres emprunts
        $userCondition = '';
        if (Auth::hasAnyRole(['utilisateur'])) {
            $userCondition = 'AND e.user_id = ?';
        }

        // Recherche
        $search = $this->app->request()->query['search'] ?? '';
        $searchCondition = '';
        $params = [];

        if (Auth::hasAnyRole(['utilisateur'])) {
            $params[] = Auth::id();
        }

        if ($search) {
            $searchCondition = 'AND (a.nom LIKE ? OR a.prenom LIKE ? OR l.titre LIKE ?)';
            $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
        }

        // Filtres
        $statut = $this->app->request()->query['statut'] ?? '';
        $statutCondition = '';
        if ($statut) {
            $statutCondition = 'AND e.statut = ?';
            $params[] = $statut;
        }

        $enRetard = $this->app->request()->query['en_retard'] ?? '';
        $enRetardCondition = '';
        if ($enRetard === '1') {
            $enRetardCondition = 'AND ' . EmpruntHelper::sqlEnRetard();
        }

        // Compter le total
        $countSql = "SELECT COUNT(DISTINCT e.id) as count FROM emprunts e
                     JOIN adherents a ON e.adherent_id = a.id
                     JOIN lignes_emprunt le ON e.id = le.emprunt_id
                     JOIN livres l ON le.livre_id = l.id
                     WHERE e.deleted_at IS NULL
                     $userCondition $searchCondition $statutCondition $enRetardCondition";

        $stmt = $this->app->db()->prepare($countSql);
        $stmt->execute($params);
        $total = $stmt->fetch()['count'];
        $totalPages = ceil($total / $perPage);

        // Recuperer les emprunts
        $sql = "SELECT e.*, a.nom as adherent_nom, a.prenom as adherent_prenom, a.numero_carte,
                       u.nom as bibliothecaire_nom,
                       group_concat(l.titre || ' (' || le.quantite || ')', ', ') as livres
                FROM emprunts e
                JOIN adherents a ON e.adherent_id = a.id
                JOIN lignes_emprunt le ON e.id = le.emprunt_id
                JOIN livres l ON le.livre_id = l.id
                LEFT JOIN users u ON e.user_id = u.id
                WHERE e.deleted_at IS NULL
                $userCondition $searchCondition $statutCondition $enRetardCondition
                GROUP BY e.id
                ORDER BY e.date_emprunt DESC
                LIMIT ? OFFSET ?";

        $params[] = $perPage;
        $params[] = $offset;

        $stmt = $this->app->db()->prepare($sql);
        $stmt->execute($params);
        $emprunts = $stmt->fetchAll();

        // Marquer les emprunts en retard
        foreach ($emprunts as &$emprunt) {
            $emprunt['en_retard'] = EmpruntHelper::estEnRetard($emprunt);
        }

        $this->app->render('layout', [
            'title' => 'Emprunts',
            'contentView' => 'emprunts/index',
            'contentData' => [
                'emprunts' => $emprunts,
                'page' => $page,
                'totalPages' => $totalPages,
                'total' => $total,
                'search' => $search,
                'statut' => $statut,
                'en_retard' => $enRetard,
                'csrf_token' => Csrf::get()
            ],
            'flashMessages' => Flash::get()
        ]);
    }

    /**
     * Affiche les details d'un emprunt
     */
    public function show(string $id): void
    {
        $id = $this->parseEmpruntId($id);
        if ($id === null) {
            Flash::error('Emprunt introuvable.');
            $this->app->redirect('/emprunts');
            return;
        }

        // Filtre pour les bibliothecaires : ne voir que leurs propres emprunts
        $userCondition = '';
        $params = [$id];
        if (Auth::hasAnyRole(['utilisateur'])) {
            $userCondition = 'AND e.user_id = ?';
            $params[] = Auth::id();
        }

        $stmt = $this->app->db()->prepare(
            "SELECT e.*, a.nom as adherent_nom, a.prenom as adherent_prenom, a.numero_carte,
                    a.email as adherent_email, a.telephone as adherent_telephone,
                    u.nom as bibliothecaire_nom
             FROM emprunts e
             JOIN adherents a ON e.adherent_id = a.id
             LEFT JOIN users u ON e.user_id = u.id
             WHERE e.id = ? AND e.deleted_at IS NULL $userCondition"
        );
        $stmt->execute($params);
        $emprunt = $stmt->fetch();

        if (!$emprunt) {
            Flash::error('Emprunt introuvable.');
            $this->app->redirect('/emprunts');
            return;
        }

        // Recuperer les lignes d'emprunt
        $stmt = $this->app->db()->prepare(
            "SELECT le.*, l.titre, l.auteur, l.isbn
             FROM lignes_emprunt le
             JOIN livres l ON le.livre_id = l.id
             WHERE le.emprunt_id = ?"
        );
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();

        $emprunt['en_retard'] = EmpruntHelper::estEnRetard($emprunt);
        $emprunt['jours_retard'] = EmpruntHelper::joursRetard($emprunt);

        $this->app->render('layout', [
            'title' => 'Emprunt #' . $emprunt['id'],
            'contentView' => 'emprunts/show',
            'contentData' => [
                'emprunt' => $emprunt,
                'lignes' => $lignes
            ],
            'flashMessages' => Flash::get()
        ]);
    }

    /**
     * Affiche le formulaire de nouvel emprunt
     */
    public function create(): void
    {
        // Recuperer les adherents actifs
        $stmt = $this->app->db()->prepare(
            "SELECT id, numero_carte, nom, prenom, email
             FROM adherents
             WHERE deleted_at IS NULL
             ORDER BY nom, prenom"
        );
        $stmt->execute();
        $adherents = $stmt->fetchAll();

        // Recuperer les livres disponibles
        $stmt = $this->app->db()->prepare(
            "SELECT id, isbn, titre, auteur, categorie_id, nb_disponibles
             FROM livres
             WHERE deleted_at IS NULL AND nb_disponibles > 0
             ORDER BY titre"
        );
        $stmt->execute();
        $livres = $stmt->fetchAll();

        $this->app->render('layout', [
            'title' => 'Nouvel emprunt',
            'contentView' => 'emprunts/create',
            'contentData' => [
                'adherents' => $adherents,
                'livres' => $livres,
                'csrf_token' => Csrf::get()
            ],
            'flashMessages' => Flash::get()
        ]);
    }

    /**
     * Traite la creation d'un emprunt
     */
    public function store(): void
    {
        Csrf::check();

        $adherentId = (int)($this->app->request()->data['adherent_id'] ?? 0);
        $livresIds = $this->app->request()->data['livres'] ?? [];
        $quantites = $this->app->request()->data['quantites'] ?? [];

        // Validation
        $data = ['adherent_id' => $adherentId];
        $validator = new Validator($data);
        $validator->required('adherent_id');

        if ($validator->fails()) {
            Flash::error('Veuillez selectionner un adherent.');
            $this->app->redirect('/emprunts/nouveau');
            return;
        }

        // Verifier que des livres ont ete selectionnes
        if (empty($livresIds)) {
            Flash::error('Veuillez selectionner au moins un livre.');
            $this->app->redirect('/emprunts/nouveau');
            return;
        }

        // Verifier l'adherent
        $stmt = $this->app->db()->prepare(
            'SELECT id FROM adherents WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$adherentId]);
        $adherent = $stmt->fetch();

        if (!$adherent) {
            Flash::error('Adherent introuvable.');
            $this->app->redirect('/emprunts/nouveau');
            return;
        }

        // Commencer la transaction
        $this->app->db()->beginTransaction();

        try {
            // Creer l'emprunt
            $dateEmprunt = date('Y-m-d');
            $dateRetourPrevue = date('Y-m-d', strtotime('+14 days'));

            $stmt = $this->app->db()->prepare(
                'INSERT INTO emprunts (adherent_id, user_id, date_emprunt, date_retour_prevue, statut, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $adherentId,
                Auth::id(),
                $dateEmprunt,
                $dateRetourPrevue,
                'en_cours',
                date('Y-m-d H:i:s'),
                date('Y-m-d H:i:s')
            ]);

            $empruntId = $this->app->db()->lastInsertId();

            // Creer les lignes d'emprunt
            foreach ($livresIds as $index => $livreId) {
                $quantite = (int)($quantites[$index] ?? 1);

                // Verifier la disponibilite
                $stmt = $this->app->db()->prepare(
                    'SELECT nb_disponibles FROM livres WHERE id = ?'
                );
                $stmt->execute([$livreId]);
                $livre = $stmt->fetch();

                if (!$livre || $livre['nb_disponibles'] < $quantite) {
                    throw new \Exception('Stock insuffisant pour un des livres.');
                }

                // Inserer la ligne
                $stmt = $this->app->db()->prepare(
                    'INSERT INTO lignes_emprunt (emprunt_id, livre_id, quantite, rendu) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$empruntId, $livreId, $quantite, 0]);

                // Mettre a jour le stock
                $stmt = $this->app->db()->prepare(
                    'UPDATE livres SET nb_disponibles = nb_disponibles - ? WHERE id = ?'
                );
                $stmt->execute([$quantite, $livreId]);
            }

            // Logger l'action
            AuditLog::log('create', 'emprunt', $empruntId, [
                'adherent_id' => $adherentId,
                'livres' => count($livresIds)
            ]);

            $this->app->db()->commit();

            Flash::success('L\'emprunt a ete cree avec succes.');
            $this->app->redirect('/emprunts/' . $empruntId);

        } catch (\Exception $e) {
            $this->app->db()->rollBack();
            Flash::error('Erreur lors de la creation de l\'emprunt: ' . $e->getMessage());
            $this->app->redirect('/emprunts/nouveau');
        }
    }

    /**
     * Retourne un emprunt
     */
    public function return(string $id): void
    {
        Csrf::check();

        $id = $this->parseEmpruntId($id);
        if ($id === null) {
            Flash::error('Emprunt introuvable ou deja retourne.');
            $this->app->redirect('/emprunts');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT * FROM emprunts WHERE id = ? AND statut = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id, 'en_cours']);
        $emprunt = $stmt->fetch();

        if (!$emprunt) {
            Flash::error('Emprunt introuvable ou deja retourne.');
            $this->app->redirect('/emprunts');
            return;
        }

        // Verifier que l'utilisateur peut modifier cet emprunt
        if (Auth::hasAnyRole(['utilisateur']) && $emprunt['user_id'] !== Auth::id()) {
            Flash::error('Vous ne pouvez pas retourner un emprunt enregistre par un autre bibliothecaire.');
            $this->app->redirect('/emprunts');
            return;
        }

        // Commencer la transaction
        $this->app->db()->beginTransaction();

        try {
            // Marquer toutes les lignes comme rendues
            $stmt = $this->app->db()->prepare(
                'UPDATE lignes_emprunt SET rendu = 1 WHERE emprunt_id = ?'
            );
            $stmt->execute([$id]);

            // Restituer le stock
            $stmt = $this->app->db()->prepare(
                'SELECT livre_id, quantite FROM lignes_emprunt WHERE emprunt_id = ?'
            );
            $stmt->execute([$id]);
            $lignes = $stmt->fetchAll();

            foreach ($lignes as $ligne) {
                $stmt = $this->app->db()->prepare(
                    'UPDATE livres SET nb_disponibles = nb_disponibles + ? WHERE id = ?'
                );
                $stmt->execute([$ligne['quantite'], $ligne['livre_id']]);
            }

            // Mettre a jour l'emprunt
            $stmt = $this->app->db()->prepare(
                'UPDATE emprunts SET statut = ?, date_retour_effective = ?, updated_at = ? WHERE id = ?'
            );
            $stmt->execute(['rendu', date('Y-m-d'), date('Y-m-d H:i:s'), $id]);

            // Logger l'action
            AuditLog::log('update', 'emprunt', $id, ['action' => 'return']);

            $this->app->db()->commit();

            Flash::success('L\'emprunt a ete retourne avec succes.');
            $this->app->redirect('/emprunts');

        } catch (\Exception $e) {
            $this->app->db()->rollBack();
            Flash::error('Erreur lors du retour de l\'emprunt: ' . $e->getMessage());
            $this->app->redirect('/emprunts');
        }
    }

    /**
     * Annule un emprunt (suppression logique)
     */
    public function cancel(string $id): void
    {
        Csrf::check();

        $id = $this->parseEmpruntId($id);
        if ($id === null) {
            Flash::error('Emprunt introuvable ou deja annule.');
            $this->app->redirect('/emprunts');
            return;
        }

        $stmt = $this->app->db()->prepare(
            'SELECT * FROM emprunts WHERE id = ? AND statut = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id, 'en_cours']);
        $emprunt = $stmt->fetch();

        if (!$emprunt) {
            Flash::error('Emprunt introuvable ou deja annule.');
            $this->app->redirect('/emprunts');
            return;
        }

        // Verifier que l'utilisateur peut modifier cet emprunt
        if (Auth::hasAnyRole(['utilisateur']) && $emprunt['user_id'] !== Auth::id()) {
            Flash::error('Vous ne pouvez pas annuler un emprunt enregistre par un autre bibliothecaire.');
            $this->app->redirect('/emprunts');
            return;
        }

        // Commencer la transaction
        $this->app->db()->beginTransaction();

        try {
            // Restituer le stock
            $stmt = $this->app->db()->prepare(
                'SELECT livre_id, quantite FROM lignes_emprunt WHERE emprunt_id = ?'
            );
            $stmt->execute([$id]);
            $lignes = $stmt->fetchAll();

            foreach ($lignes as $ligne) {
                $stmt = $this->app->db()->prepare(
                    'UPDATE livres SET nb_disponibles = nb_disponibles + ? WHERE id = ?'
                );
                $stmt->execute([$ligne['quantite'], $ligne['livre_id']]);
            }

            // Marquer l'emprunt comme annule (suppression logique)
            $stmt = $this->app->db()->prepare(
                'UPDATE emprunts SET statut = ?, deleted_at = ?, updated_at = ? WHERE id = ?'
            );
            $stmt->execute(['annule', date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $id]);

            // Logger l'action
            AuditLog::log('delete', 'emprunt', $id, ['action' => 'cancel']);

            $this->app->db()->commit();

            Flash::success('L\'emprunt a ete annule avec succes.');
            $this->app->redirect('/emprunts');

        } catch (\Exception $e) {
            $this->app->db()->rollBack();
            Flash::error('Erreur lors de l\'annulation de l\'emprunt: ' . $e->getMessage());
            $this->app->redirect('/emprunts');
        }
    }
}
