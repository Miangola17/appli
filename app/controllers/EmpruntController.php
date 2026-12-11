<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Db;
use app\core\Flash;
use app\core\Form;
use app\core\ListQuery;
use app\core\Validator;
use app\core\View;
use app\models\AuditLog;
use app\models\Emprunt;
use app\models\EmpruntStatutHistory;

/**
 * EmpruntController - emprunts (= commandes) et lignes d'emprunt (= lignes de commande).
 *
 * - Le bibliothecaire ne voit et ne gere que les emprunts qu'il a enregistres.
 * - Le gestionnaire et l'administrateur voient et gerent tous les emprunts.
 * - La mise a la corbeille d'un emprunt termine est reservee au gestionnaire.
 */
class EmpruntController extends BaseController
{
    private const MAX_LIGNES = 10;

    public function index(): void
    {
        $list = new ListQuery('emprunts', [
            'date' => 'e.date_emprunt, e.id',
            'retour' => 'e.date_retour_prevue',
            'adherent' => 'a.nom COLLATE NOCASE, a.prenom COLLATE NOCASE',
            'statut' => 'e.statut',
            'numero' => 'e.id',
        ], 'date', 'desc');

        [$ownSql, $params] = Emprunt::ownershipSql('e');
        $where = ['e.deleted_at IS NULL' . $ownSql];

        if ($list->search() !== '') {
            $where[] = "(a.nom LIKE ? ESCAPE '\\' OR a.prenom LIKE ? ESCAPE '\\' OR a.numero_carte LIKE ? ESCAPE '\\' OR (a.prenom || ' ' || a.nom) LIKE ? ESCAPE '\\'
                        OR EXISTS (SELECT 1 FROM lignes_emprunt le JOIN livres l ON l.id = le.livre_id WHERE le.emprunt_id = e.id AND (l.titre LIKE ? ESCAPE '\\' OR l.auteur LIKE ? ESCAPE '\\')))";
            array_push($params, ...array_fill(0, 6, $list->like()));
        }
        $statut = $list->choice('statut', ['en_cours', 'en_retard', 'rendu', 'annule']);
        if ($statut === 'en_retard') {
            $where[] = Emprunt::overdueSql('e');
        } elseif ($statut !== '') {
            $where[] = 'e.statut = ?';
            $params[] = $statut;
        }
        $du = $list->date('du');
        $au = $list->date('au');
        if ($du !== '') {
            $where[] = 'e.date_emprunt >= ?';
            $params[] = $du;
        }
        if ($au !== '') {
            $where[] = 'e.date_emprunt <= ?';
            $params[] = $au;
        }
        $adherentId = $list->int('adherent');
        if ($adherentId) {
            $where[] = 'e.adherent_id = ?';
            $params[] = $adherentId;
        }

        $rows = $list->fetch(
            "SELECT e.*, a.nom AS adherent_nom, a.prenom AS adherent_prenom, a.numero_carte, u.nom AS user_nom,
                    (SELECT group_concat(l.titre, ' · ') FROM lignes_emprunt le JOIN livres l ON l.id = le.livre_id WHERE le.emprunt_id = e.id) AS livres,
                    (SELECT SUM(le.quantite) FROM lignes_emprunt le WHERE le.emprunt_id = e.id) AS nb_livres",
            'FROM emprunts e JOIN adherents a ON a.id = e.adherent_id LEFT JOIN users u ON u.id = e.user_id WHERE ' . implode(' AND ', $where),
            $params
        );
        foreach ($rows as &$row) {
            $row['en_retard'] = Emprunt::isOverdue($row);
        }
        unset($row);

        $this->render('emprunts/liste', [
            'title' => Auth::atLeast('gestionnaire') ? 'Emprunts' : 'Mes emprunts enregistrés',
            'list' => $list,
            'emprunts' => $rows,
            'statut' => $statut,
            'du' => $du,
            'au' => $au,
            'adherentId' => $adherentId,
            'filtered' => $list->isFiltered(['statut', 'du', 'au', 'adherent']),
        ]);
    }

    public function show($id): void
    {
        $id = $this->id($id);
        $emprunt = $id ? Emprunt::find($id) : null;
        if (!$emprunt) {
            // Meme reponse si l'emprunt n'existe pas ou appartient a un autre bibliothecaire
            View::notFound('Cet emprunt n\'existe pas, a été supprimé, ou a été enregistré par un autre bibliothécaire.');
            return;
        }
        $emprunt['jours_retard'] = Emprunt::daysLate($emprunt);
        $lignes = Emprunt::lignes($id);
        $nbRendues = count(array_filter($lignes, fn ($l) => (int) $l['rendu'] === 1));

        $this->render('emprunts/fiche', [
            'title' => 'Emprunt n° ' . $id,
            'breadcrumb' => [['Emprunts', ListQuery::backUrl('emprunts', '/emprunts')], ['Emprunt n° ' . $id, null]],
            'emprunt' => $emprunt,
            'lignes' => $lignes,
            'nbRendues' => $nbRendues,
            'canManage' => Emprunt::canManage($emprunt),
            'historique' => AuditLog::forEntity('emprunt', $id),
            'historiqueStatuts' => EmpruntStatutHistory::forEmprunt($id),
            'backUrl' => ListQuery::backUrl('emprunts', '/emprunts'),
        ]);
    }

    public function create(): void
    {
        $config = $this->app->get('app.config')['loans'];
        $adherentId = $this->id($_GET['adherent'] ?? '');
        $livreId = $this->id($_GET['livre'] ?? '');
        $this->render('emprunts/form', [
            'title' => 'Nouvel emprunt',
            'breadcrumb' => [['Emprunts', ListQuery::backUrl('emprunts', '/emprunts')], ['Nouvel emprunt', null]],
            'adherents' => Db::all('SELECT id, numero_carte, nom, prenom FROM adherents WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE, prenom COLLATE NOCASE'),
            'livres' => Db::all('SELECT l.id, l.titre, l.auteur, l.nb_disponibles FROM livres l WHERE l.deleted_at IS NULL AND l.nb_disponibles > 0 ORDER BY l.titre COLLATE NOCASE'),
            'defaults' => [
                'adherent_id' => $adherentId,
                'livres' => $livreId ? [$livreId] : [],
                'date_emprunt' => Db::today(),
                'date_retour_prevue' => date('Y-m-d', strtotime('+' . $config['default_days'] . ' days')),
            ],
            'defaultDays' => $config['default_days'],
            'maxDays' => $config['max_days'],
            'maxLignes' => self::MAX_LIGNES,
            'cancelUrl' => ListQuery::backUrl('emprunts', '/emprunts'),
        ]);
    }

    public function store(): void
    {
        if (!$this->csrfOk('/emprunts/nouveau') || $this->dejaEnvoye()) {
            return;
        }
        $data = $this->input();
        $maxDays = (int) $this->app->get('app.config')['loans']['max_days'];

        $v = (new Validator($data))
            ->required('adherent_id', 'Adhérent')
            ->custom('adherent_id', fn ($id) => (bool) Db::value('SELECT 1 FROM adherents WHERE id = ? AND deleted_at IS NULL', [$id]), 'Choisissez un adhérent de la liste.')
            ->required('date_emprunt', 'Date d\'emprunt')->date('date_emprunt', 'Date d\'emprunt')
            ->custom('date_emprunt', fn ($d) => $d <= Db::today() && $d >= date('Y-m-d', strtotime('-7 days')), 'La date d\'emprunt doit être comprise entre il y a 7 jours et aujourd\'hui.')
            ->required('date_retour_prevue', 'Retour prévu')->date('date_retour_prevue', 'Retour prévu');

        if (!$v->error('date_emprunt') && !$v->error('date_retour_prevue')) {
            $debut = $data['date_emprunt'];
            $fin = $data['date_retour_prevue'];
            if ($fin <= $debut) {
                $v->addError('date_retour_prevue', 'Le retour prévu doit être après la date d\'emprunt.');
            } elseif ($fin > date('Y-m-d', strtotime("$debut +$maxDays days"))) {
                $v->addError('date_retour_prevue', "La durée d'un emprunt ne peut pas dépasser $maxDays jours.");
            }
        }

        // Lignes : livre_id[] et quantite[] ; un meme livre choisi deux fois est regroupe
        $lignes = [];
        $livreIds = is_array($data['livre_id'] ?? null) ? $data['livre_id'] : [];
        $quantites = is_array($data['quantite'] ?? null) ? $data['quantite'] : [];
        foreach ($livreIds as $i => $livreId) {
            if (!ctype_digit((string) $livreId) || (int) $livreId === 0) {
                continue;
            }
            $q = (string) ($quantites[$i] ?? '1');
            if (!ctype_digit($q) || (int) $q < 1 || (int) $q > 5) {
                $v->addError('lignes', 'La quantité de chaque livre doit être comprise entre 1 et 5.');
                continue;
            }
            $lignes[(int) $livreId] = ($lignes[(int) $livreId] ?? 0) + (int) $q;
        }
        if (!$lignes) {
            $v->addError('lignes', 'Ajoutez au moins un livre à l\'emprunt.');
        } elseif (count($lignes) > self::MAX_LIGNES) {
            $v->addError('lignes', 'Un emprunt contient au maximum ' . self::MAX_LIGNES . ' livres différents.');
        } else {
            $ids = array_keys($lignes);
            $stock = Db::all('SELECT id, titre, nb_disponibles FROM livres WHERE deleted_at IS NULL AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
            $stock = array_column($stock, null, 'id');
            foreach ($lignes as $livreId => $q) {
                if (!isset($stock[$livreId])) {
                    $v->addError('lignes', 'Un des livres choisis n\'existe plus dans le catalogue.');
                } elseif ((int) $stock[$livreId]['nb_disponibles'] < $q) {
                    $v->addError('lignes', sprintf('« %s » : %d exemplaire(s) disponible(s) seulement.', $stock[$livreId]['titre'], $stock[$livreId]['nb_disponibles']));
                }
            }
        }

        if ($v->fails()) {
            Form::fail($data, $v->errors());
            $this->redirect('/emprunts/nouveau');
            return;
        }

        try {
            $id = Emprunt::create((int) $data['adherent_id'], $data['date_emprunt'], $data['date_retour_prevue'], $lignes);
        } catch (\DomainException $e) {
            Form::fail($data, ['lignes' => $e->getMessage()]);
            $this->redirect('/emprunts/nouveau');
            return;
        }
        AuditLog::log('creation', 'emprunt', $id, [
            'adherent_id' => (int) $data['adherent_id'],
            'livres' => array_sum($lignes),
            'retour_prevu' => $data['date_retour_prevue'],
        ]);
        Flash::success(sprintf('Emprunt n° %d enregistré : %d livre(s), retour prévu le %s.', $id, array_sum($lignes), date('d/m/Y', strtotime($data['date_retour_prevue']))));
        $this->retenirEnvoi('/emprunts/' . $id);
        $this->redirect('/emprunts/' . $id);
    }

    /** Retour de tout ou partie des livres d'un emprunt */
    public function returnBooks($id): void
    {
        $emprunt = $this->managed($id);
        if (!$emprunt || !$this->csrfOk('/emprunts/' . $emprunt['id'])) {
            return;
        }
        if ($emprunt['statut'] !== 'en_cours') {
            Flash::error('Cet emprunt n\'est plus en cours : aucun retour à enregistrer.');
            $this->redirect('/emprunts/' . $emprunt['id']);
            return;
        }
        $ids = array_map('intval', array_filter((array) ($_POST['lignes'] ?? []), fn ($x) => ctype_digit((string) $x)));
        if (!$ids) {
            Flash::error('Cochez au moins un livre rendu.');
            $this->redirect('/emprunts/' . $emprunt['id']);
            return;
        }
        $count = Emprunt::returnLines((int) $emprunt['id'], $ids);
        $after = Emprunt::find((int) $emprunt['id']);
        AuditLog::log('retour', 'emprunt', (int) $emprunt['id'], ['livres_rendus' => $count, 'statut' => $after['statut'] ?? '']);
        Flash::success($after && $after['statut'] === 'rendu'
            ? 'Retour enregistré : tous les livres sont rendus, l\'emprunt est clôturé.'
            : "Retour enregistré pour $count livre(s). D'autres livres restent à rendre.");
        $this->redirect('/emprunts/' . $emprunt['id']);
    }

    public function cancel($id): void
    {
        $emprunt = $this->managed($id);
        if (!$emprunt || !$this->csrfOk('/emprunts/' . $emprunt['id'])) {
            return;
        }
        $rendues = (int) Db::value('SELECT COUNT(*) FROM lignes_emprunt WHERE emprunt_id = ? AND rendu = 1', [$emprunt['id']]);
        if ($emprunt['statut'] !== 'en_cours' || $rendues > 0) {
            Flash::error('Seul un emprunt en cours dont aucun livre n\'a été rendu peut être annulé.');
            $this->redirect('/emprunts/' . $emprunt['id']);
            return;
        }
        Emprunt::cancel((int) $emprunt['id']);
        AuditLog::log('annulation', 'emprunt', (int) $emprunt['id']);
        Flash::success('Emprunt n° ' . $emprunt['id'] . ' annulé : les exemplaires sont de nouveau disponibles.');
        $this->redirect('/emprunts/' . $emprunt['id']);
    }

    /** Mise a la corbeille (gestionnaire) : uniquement un emprunt termine (rendu ou annule) */
    public function delete($id): void
    {
        if (!$this->allow('gestionnaire', 'Seul un gestionnaire peut supprimer un emprunt.')) {
            return;
        }
        $emprunt = $this->managed($id);
        if (!$emprunt || !$this->csrfOk('/emprunts/' . $emprunt['id'])) {
            return;
        }
        if ($emprunt['statut'] === 'en_cours') {
            Flash::error('Un emprunt en cours ne peut pas être supprimé : enregistrez le retour ou annulez-le d\'abord.');
            $this->redirect('/emprunts/' . $emprunt['id']);
            return;
        }
        Db::update('emprunts', ['deleted_at' => Db::now(), 'updated_at' => Db::now()], 'id = ?', [$emprunt['id']]);
        AuditLog::log('suppression', 'emprunt', (int) $emprunt['id']);
        Flash::success('Emprunt n° ' . $emprunt['id'] . ' placé dans la corbeille.');
        $this->redirect(ListQuery::backUrl('emprunts', '/emprunts'));
    }

    /** Emprunt que l'utilisateur courant a le droit de modifier, sinon page 404/403 */
    private function managed($id): ?array
    {
        $id = $this->id($id);
        $emprunt = $id ? Emprunt::find($id) : null;
        if (!$emprunt) {
            View::notFound('Cet emprunt n\'existe pas, a été supprimé, ou a été enregistré par un autre bibliothécaire.');
            return null;
        }
        if (!Emprunt::canManage($emprunt)) {
            View::forbidden('Seul le bibliothécaire qui a enregistré cet emprunt, ou un gestionnaire, peut le modifier.');
            return null;
        }
        return $emprunt;
    }
}
