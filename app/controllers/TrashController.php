<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Csrf;
use app\core\Flash;
use flight\Engine;

/**
 * TrashController - Gestion de la corbeille
 */
class TrashController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Affiche la liste des elements supprimes (corbeille)
     */
    public function index(): void
    {
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $this->app->redirect('/connexion');
            return;
        }

        $type = $this->app->request()->query['type'] ?? 'all';
        $page = (int)($this->app->request()->query['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $items = [];
        $total = 0;

        // Recuperer les elements supprimes selon le type
        if ($type === 'all' || $type === 'adherents') {
            $stmt = $this->app->db()->prepare(
                'SELECT id, numero_carte, nom, prenom, deleted_at, "adherent" as type FROM adherents WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT ? OFFSET ?'
            );
            $stmt->execute([$perPage, $offset]);
            $adherents = $stmt->fetchAll();
            foreach ($adherents as &$item) {
                $item['display_name'] = $item['numero_carte'] . ' - ' . $item['nom'] . ' ' . $item['prenom'];
            }
            $items = array_merge($items, $adherents);

            $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM adherents WHERE deleted_at IS NOT NULL');
            $stmt->execute();
            $total += $stmt->fetch()[0];
        }

        if ($type === 'all' || $type === 'livres') {
            $stmt = $this->app->db()->prepare(
                'SELECT id, isbn, titre, deleted_at, "livre" as type FROM livres WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT ? OFFSET ?'
            );
            $stmt->execute([$perPage, $offset]);
            $livres = $stmt->fetchAll();
            foreach ($livres as &$item) {
                $item['display_name'] = $item['isbn'] . ' - ' . $item['titre'];
            }
            $items = array_merge($items, $livres);

            $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM livres WHERE deleted_at IS NOT NULL');
            $stmt->execute();
            $total += $stmt->fetch()[0];
        }

        if ($type === 'all' || $type === 'categories') {
            $stmt = $this->app->db()->prepare(
                'SELECT id, nom, deleted_at, "categorie" as type FROM categories WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT ? OFFSET ?'
            );
            $stmt->execute([$perPage, $offset]);
            $categories = $stmt->fetchAll();
            foreach ($categories as &$item) {
                $item['display_name'] = $item['nom'];
            }
            $items = array_merge($items, $categories);

            $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM categories WHERE deleted_at IS NOT NULL');
            $stmt->execute();
            $total += $stmt->fetch()[0];
        }

        if ($type === 'all' || $type === 'emprunts') {
            $stmt = $this->app->db()->prepare(
                'SELECT id, adherent_id, deleted_at, "emprunt" as type FROM emprunts WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT ? OFFSET ?'
            );
            $stmt->execute([$perPage, $offset]);
            $emprunts = $stmt->fetchAll();
            foreach ($emprunts as &$item) {
                $item['display_name'] = 'Emprunt #' . $item['id'];
            }
            $items = array_merge($items, $emprunts);

            $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM emprunts WHERE deleted_at IS NOT NULL');
            $stmt->execute();
            $total += $stmt->fetch()[0];
        }

        // Trier par date de suppression
        usort($items, fn($a, $b) => strtotime($b['deleted_at']) - strtotime($a['deleted_at']));

        $totalPages = ceil($total / $perPage);

        $this->app->render('trash/index', [
            'items' => $items,
            'type' => $type,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrf_token' => Csrf::get()
        ]);
    }

    /**
     * Restaure un element supprime
     */
    public function restore(): void
    {
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $this->app->redirect('/connexion');
            return;
        }

        Csrf::check();

        $type = $this->app->request()->data['type'] ?? '';
        $id = (int)($this->app->request()->data['id'] ?? 0);

        if (!$type || !$id) {
            Flash::error('Parametres invalides.');
            $this->app->redirect('/corbeille');
            return;
        }

        try {
            switch ($type) {
                case 'adherent':
                    $stmt = $this->app->db()->prepare('UPDATE adherents SET deleted_at = NULL WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('L\'adherent a ete restaure.');
                    break;
                case 'livre':
                    $stmt = $this->app->db()->prepare('UPDATE livres SET deleted_at = NULL WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('Le livre a ete restaure.');
                    break;
                case 'categorie':
                    $stmt = $this->app->db()->prepare('UPDATE categories SET deleted_at = NULL WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('La categorie a ete restauree.');
                    break;
                case 'emprunt':
                    $stmt = $this->app->db()->prepare('UPDATE emprunts SET deleted_at = NULL WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('L\'emprunt a ete restaure.');
                    break;
                default:
                    Flash::error('Type d\'element invalide.');
            }
        } catch (\Exception $e) {
            Flash::error('Erreur lors de la restauration : ' . $e->getMessage());
        }

        $this->app->redirect('/corbeille');
    }

    /**
     * Supprime definitivement un element
     */
    public function delete(): void
    {
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $this->app->redirect('/connexion');
            return;
        }

        // Seuls gestionnaire et admin peuvent supprimer definitivement
        if (!Auth::hasAnyRole(['gestionnaire', 'administrateur'])) {
            Flash::error('Vous n\'avez pas les droits pour supprimer definitivement des elements.');
            $this->app->redirect('/corbeille');
            return;
        }

        Csrf::check();

        $type = $this->app->request()->data['type'] ?? '';
        $id = (int)($this->app->request()->data['id'] ?? 0);

        if (!$type || !$id) {
            Flash::error('Parametres invalides.');
            $this->app->redirect('/corbeille');
            return;
        }

        try {
            switch ($type) {
                case 'adherent':
                    // Verifier s'il y a des emprunts lies
                    $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM emprunts WHERE adherent_id = ? AND deleted_at IS NULL');
                    $stmt->execute([$id]);
                    $count = $stmt->fetch()[0];
                    if ($count > 0) {
                        Flash::error('Impossible de supprimer : cet adherent a des emprunts en cours.');
                        $this->app->redirect('/corbeille');
                        return;
                    }
                    $stmt = $this->app->db()->prepare('DELETE FROM adherents WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('L\'adherent a ete supprime definitivement.');
                    break;
                case 'livre':
                    // Verifier s'il y a des lignes d'emprunt liees
                    $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM lignes_emprunt WHERE livre_id = ?');
                    $stmt->execute([$id]);
                    $count = $stmt->fetch()[0];
                    if ($count > 0) {
                        Flash::error('Impossible de supprimer : ce livre est present dans des emprunts.');
                        $this->app->redirect('/corbeille');
                        return;
                    }
                    $stmt = $this->app->db()->prepare('DELETE FROM livres WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('Le livre a ete supprime definitivement.');
                    break;
                case 'categorie':
                    // Verifier s'il y a des livres lies
                    $stmt = $this->app->db()->prepare('SELECT COUNT(*) FROM livres WHERE categorie_id = ? AND deleted_at IS NULL');
                    $stmt->execute([$id]);
                    $count = $stmt->fetch()[0];
                    if ($count > 0) {
                        Flash::error('Impossible de supprimer : cette categorie contient des livres.');
                        $this->app->redirect('/corbeille');
                        return;
                    }
                    $stmt = $this->app->db()->prepare('DELETE FROM categories WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('La categorie a ete supprimee definitivement.');
                    break;
                case 'emprunt':
                    // Supprimer les lignes d'emprunt d'abord
                    $stmt = $this->app->db()->prepare('DELETE FROM lignes_emprunt WHERE emprunt_id = ?');
                    $stmt->execute([$id]);
                    // Puis supprimer l'emprunt
                    $stmt = $this->app->db()->prepare('DELETE FROM emprunts WHERE id = ?');
                    $stmt->execute([$id]);
                    Flash::success('L\'emprunt a ete supprime definitivement.');
                    break;
                default:
                    Flash::error('Type d\'element invalide.');
            }
        } catch (\Exception $e) {
            Flash::error('Erreur lors de la suppression : ' . $e->getMessage());
        }

        $this->app->redirect('/corbeille');
    }
}
