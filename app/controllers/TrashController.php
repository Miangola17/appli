<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Db;
use app\core\Flash;
use app\core\ListQuery;
use app\models\AuditLog;
use app\models\Categorie;
use app\models\Livre;

/**
 * TrashController - corbeille : elements supprimes logiquement (deleted_at rempli).
 *
 * - Restaurer : gestionnaire et administrateur.
 * - Supprimer definitivement : administrateur uniquement, et seulement si aucune
 *   donnee ne depend de l'element (pas d'orphelins, pas de cascade surprise).
 */
class TrashController extends BaseController
{
    /** type => [table, libelle SQL, url de la fiche] */
    private const TYPES = [
        'adherent' => ['adherents', "numero_carte || ' — ' || prenom || ' ' || nom", '/adherents/'],
        'livre' => ['livres', "titre || ' — ' || auteur", '/livres/'],
        'categorie' => ['categories', 'nom', '/categories/'],
        'emprunt' => ['emprunts', "'Emprunt n° ' || id || ' du ' || strftime('%d/%m/%Y', date_emprunt)", '/emprunts/'],
    ];

    public function index(): void
    {
        $list = new ListQuery('corbeille', [
            'date' => 'deleted_at',
            'type' => 'type, libelle',
            'libelle' => 'libelle COLLATE NOCASE',
        ], 'date', 'desc');

        $type = $list->choice('type', array_keys(self::TYPES));
        $parts = [];
        foreach (self::TYPES as $key => [$table, $label]) {
            if ($type === '' || $type === $key) {
                $parts[] = "SELECT '$key' AS type, id, $label AS libelle, deleted_at FROM $table WHERE deleted_at IS NOT NULL";
            }
        }
        $union = implode(' UNION ALL ', $parts);
        $params = [];
        $where = '';
        if ($list->search() !== '') {
            $where = " WHERE libelle LIKE ? ESCAPE '\\'";
            $params[] = $list->like();
        }
        $items = $list->fetch('SELECT *', "FROM ($union) AS corbeille$where", $params);

        $this->render('trash/index', [
            'title' => 'Corbeille',
            'list' => $list,
            'items' => $items,
            'type' => $type,
            'filtered' => $list->isFiltered(['type']),
        ]);
    }

    public function restore(): void
    {
        if (!$this->csrfOk('/corbeille')) {
            return;
        }
        [$type, $item] = $this->item();
        if (!$item) {
            return;
        }
        // Un livre ne revient pas dans une categorie supprimee
        if ($type === 'livre' && $item['categorie_id']) {
            $categorie = Db::one('SELECT deleted_at FROM categories WHERE id = ?', [$item['categorie_id']]);
            if ($categorie && $categorie['deleted_at']) {
                Flash::error('Restaurez d\'abord la catégorie de ce livre.');
                $this->redirect($this->safeReferer('/corbeille'));
                return;
            }
        }
        if ($type === 'emprunt' && Db::value('SELECT deleted_at FROM adherents WHERE id = ?', [$item['adherent_id']])) {
            Flash::error('Restaurez d\'abord l\'adhérent de cet emprunt.');
            $this->redirect($this->safeReferer('/corbeille'));
            return;
        }
        Db::exec('UPDATE ' . self::TYPES[$type][0] . ' SET deleted_at = NULL, updated_at = ? WHERE id = ?', [Db::now(), $item['id']]);
        AuditLog::log('restauration', $type, (int) $item['id']);
        Flash::success(entity_label($type) . ' restauré(e) : il/elle réapparaît dans les listes.');
        $this->redirect($this->safeReferer('/corbeille'));
    }

    public function destroy(): void
    {
        if (!$this->allow('administrateur', 'La suppression définitive est réservée à l\'administrateur.') || !$this->csrfOk('/corbeille')) {
            return;
        }
        [$type, $item] = $this->item();
        if (!$item) {
            return;
        }
        $blocking = match ($type) {
            'adherent' => (int) Db::value('SELECT COUNT(*) FROM emprunts WHERE adherent_id = ?', [$item['id']]) > 0
                ? 'cet adhérent figure dans des emprunts (historique à conserver).' : null,
            'livre' => (int) Db::value('SELECT COUNT(*) FROM lignes_emprunt WHERE livre_id = ?', [$item['id']]) > 0
                ? 'ce livre figure dans des emprunts (historique à conserver).' : null,
            'categorie' => (int) Db::value('SELECT COUNT(*) FROM livres WHERE categorie_id = ?', [$item['id']]) > 0
                ? 'des livres (même dans la corbeille) appartiennent encore à cette catégorie.' : null,
            default => null,
        };
        if ($blocking) {
            Flash::error('Suppression définitive impossible : ' . $blocking);
            $this->redirect($this->safeReferer('/corbeille'));
            return;
        }
        Db::transaction(function () use ($type, $item) {
            if ($type === 'emprunt') {
                // Les lignes font partie de l'emprunt (composition) : elles partent avec lui
                Db::exec('DELETE FROM lignes_emprunt WHERE emprunt_id = ?', [$item['id']]);
            }
            Db::exec('DELETE FROM ' . self::TYPES[$type][0] . ' WHERE id = ?', [$item['id']]);
        });
        AuditLog::log('suppression_definitive', $type, (int) $item['id']);
        Flash::success(entity_label($type) . ' supprimé(e) définitivement.');
        $this->redirect($this->safeReferer('/corbeille'));
    }

    /** Lit type + id du formulaire ; retourne [type, ligne] ou [type, null] apres un message */
    private function item(): array
    {
        $type = $_POST['type'] ?? '';
        $id = $this->id($_POST['id'] ?? '');
        if (!is_string($type) || !isset(self::TYPES[$type]) || !$id) {
            Flash::error('Élément invalide.');
            $this->redirect('/corbeille');
            return [$type, null];
        }
        $item = Db::one('SELECT * FROM ' . self::TYPES[$type][0] . ' WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
        if (!$item) {
            Flash::error('Cet élément n\'est plus dans la corbeille.');
            $this->redirect('/corbeille');
        }
        return [$type, $item];
    }
}
