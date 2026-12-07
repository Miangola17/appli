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
        $countSql = "SELECT COUNT(*) as count FROM emprunts e
                     JOIN adherents a ON e.adherent_id = a.id
                     JOIN lignes_emprunt le ON e.id = le.emprunt_id
                     JOIN livres l ON le.livre_id = l.id
                     WHERE e.deleted_at IS NULL
                     $userCondition $searchCondition $statutCondition $enRetardCondition";

        $total = $this->app->db()->fetchOne($countSql, $params)['count'];
        $totalPages = ceil($total / $perPage);

        // Recuperer les emprunts
        $sql = "SELECT e.*, a.nom as adherent_nom, a.prenom as adherent_prenom, a.numero_carte,
                       u.nom as bibliothecaire_nom,
                       GROUP_CONCAT(l.titre, ' (', le.quantite, ')') as livres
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

        $emprunts = $this->app->db()->fetchAll($sql, $params);

        // Marquer les emprunts en retard
        foreach ($emprunts as &$emprunt) {
            $emprunt['en_retard'] = EmpruntHelper::estEnRetard($emprunt);
        }

        $this->app->render('emprunts/index', [
            'emprunts' => $emprunts,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'search' => $search,
            'statut' => $statut,
            'en_retard' => $enRetard
        ]);
    }

    /**
     * Affiche les details d'un emprunt
     */
    public function show(int $id): void
    {
        // Filtre pour les bibliothecaires : ne voir que leurs propres emprunts
        $userCondition = '';
        $params = [$id];
        if (Auth::hasAnyRole(['utilisateur'])) {
            $userCondition = 'AND e.user_id = ?';
            $params[] = Auth::id();
        }

        $emprunt = $this->app->db()->fetchOne(
            "SELECT e.*, a.nom as adherent_nom, a.prenom as adherent_prenom, a.numero_carte,
                    a.email as adherent_email, a.telephone as adherent_telephone,
                    u.nom as bibliothecaire_nom
             FROM emprunts e
             JOIN adherents a ON e.adherent_id = a.id
             LEFT JOIN users u ON e.user_id = u.id
             WHERE e.id = ? AND e.deleted_at IS NULL $userCondition",
            $params
        );

        if (!$emprunt) {
            Flash::error('Emprunt introuvable.');
            $this->app->redirect('/emprunts');
            return;
        }

        // Recuperer les lignes d'emprunt
        $lignes = $this->app->db()->fetchAll(
            "SELECT le.*, l.titre, l.auteur, l.isbn
             FROM lignes_emprunt le
             JOIN livres l ON le.livre_id = l.id
             WHERE le.emprunt_id = ?",
            [$id]
        );

        $emprunt['en_retard'] = EmpruntHelper::estEnRetard($emprunt);
        $emprunt['jours_retard'] = EmpruntHelper::joursRetard($emprunt);

        $this->app->render('emprunts/show', [
            'emprunt' => $emprunt,
            'lignes' => $lignes
        ]);
    }

    /**
     * Affiche le formulaire de nouvel emprunt
     */
    public function create(): void
    {
        // Recuperer les adherents actifs
        $adherents = $this->app->db()->fetchAll(
            "SELECT id, numero_carte, nom, prenom, email
             FROM adherents
             WHERE deleted_at IS NULL
             ORDER BY nom, prenom"
        );

        // Recuperer les livres disponibles
        $livres = $this->app->db()->fetchAll(
            "SELECT id, isbn, titre, auteur, categorie_id, nb_disponibles
             FROM livres
             WHERE deleted_at IS NULL AND nb_disponibles > 0
             ORDER BY titre"
        );

        $this->app->render('emprunts/create', [
            'adherents' => $adherents,
            'livres' => $livres,
            'csrf_token' => Csrf::get()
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
        $validator = new Validator();
        $validator->required('adherent_id', $adherentId);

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
        $adherent = $this->app->db()->fetchOne(
            'SELECT id FROM adherents WHERE id = ? AND deleted_at IS NULL',
            [$adherentId]
        );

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

            $this->app->db()->insert('emprunts', [
                'adherent_id' => $adherentId,
                'user_id' => Auth::id(),
                'date_emprunt' => $dateEmprunt,
                'date_retour_prevue' => $dateRetourPrevue,
                'statut' => 'en_cours',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            $empruntId = $this->app->db()->lastInsertId();

            // Creer les lignes d'emprunt
            foreach ($livresIds as $index => $livreId) {
                $quantite = (int)($quantites[$index] ?? 1);
                
                // Verifier la disponibilite
                $livre = $this->app->db()->fetchOne(
                    'SELECT nb_disponibles FROM livres WHERE id = ?',
                    [$livreId]
                );

                if (!$livre || $livre['nb_disponibles'] < $quantite) {
                    throw new \Exception('Stock insuffisant pour un des livres.');
                }

                // Inserer la ligne
                $this->app->db()->insert('lignes_emprunt', [
                    'emprunt_id' => $empruntId,
                    'livre_id' => $livreId,
                    'quantite' => $quantite,
                    'rendu' => 0
                ]);

                // Mettre a jour le stock
                $this->app->db()->execute(
                    'UPDATE livres SET nb_disponibles = nb_disponibles - ? WHERE id = ?',
                    [$quantite, $livreId]
                );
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
    public function return(int $id): void
    {
        Csrf::check();

        $emprunt = $this->app->db()->fetchOne(
            'SELECT * FROM emprunts WHERE id = ? AND statut = ? AND deleted_at IS NULL',
            [$id, 'en_cours']
        );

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
            $this->app->db()->execute(
                'UPDATE lignes_emprunt SET rendu = 1 WHERE emprunt_id = ?',
                [$id]
            );

            // Restituer le stock
            $lignes = $this->app->db()->fetchAll(
                'SELECT livre_id, quantite FROM lignes_emprunt WHERE emprunt_id = ?',
                [$id]
            );

            foreach ($lignes as $ligne) {
                $this->app->db()->execute(
                    'UPDATE livres SET nb_disponibles = nb_disponibles + ? WHERE id = ?',
                    [$ligne['quantite'], $ligne['livre_id']]
                );
            }

            // Mettre a jour l'emprunt
            $this->app->db()->execute(
                'UPDATE emprunts SET statut = ?, date_retour_effective = ?, updated_at = ? WHERE id = ?',
                ['rendu', date('Y-m-d'), date('Y-m-d H:i:s'), $id]
            );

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
    public function cancel(int $id): void
    {
        Csrf::check();

        $emprunt = $this->app->db()->fetchOne(
            'SELECT * FROM emprunts WHERE id = ? AND statut = ? AND deleted_at IS NULL',
            [$id, 'en_cours']
        );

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
            $lignes = $this->app->db()->fetchAll(
                'SELECT livre_id, quantite FROM lignes_emprunt WHERE emprunt_id = ?',
                [$id]
            );

            foreach ($lignes as $ligne) {
                $this->app->db()->execute(
                    'UPDATE livres SET nb_disponibles = nb_disponibles + ? WHERE id = ?',
                    [$ligne['quantite'], $ligne['livre_id']]
                );
            }

            // Marquer l'emprunt comme annule (suppression logique)
            $this->app->db()->execute(
                'UPDATE emprunts SET statut = ?, deleted_at = ?, updated_at = ? WHERE id = ?',
                ['annule', date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $id]
            );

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
