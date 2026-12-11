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

/**
 * AdherentController - adherents (= clients) : liste, fiche, formulaire, suppression.
 * Lecture et creation/modification : bibliothecaire et plus. Suppression : gestionnaire et plus.
 */
class AdherentController extends BaseController
{
    public function index(): void
    {
        $list = new ListQuery('adherents', [
            'nom' => 'a.nom COLLATE NOCASE, a.prenom COLLATE NOCASE',
            'numero_carte' => 'a.numero_carte',
            'date_inscription' => 'a.date_inscription',
            'en_cours' => 'nb_en_cours',
        ], 'nom');

        $where = ['a.deleted_at IS NULL'];
        $params = [];
        if ($list->search() !== '') {
            $where[] = "(a.nom LIKE ? ESCAPE '\\' OR a.prenom LIKE ? ESCAPE '\\' OR a.numero_carte LIKE ? ESCAPE '\\' OR a.email LIKE ? ESCAPE '\\' OR (a.prenom || ' ' || a.nom) LIKE ? ESCAPE '\\')";
            array_push($params, $list->like(), $list->like(), $list->like(), $list->like(), $list->like());
        }
        $statut = $list->choice('statut', ['avec_emprunt', 'sans_emprunt', 'en_retard']);
        $enCoursSql = "SELECT 1 FROM emprunts e WHERE e.adherent_id = a.id AND e.deleted_at IS NULL AND e.statut = 'en_cours'";
        if ($statut === 'avec_emprunt') {
            $where[] = "EXISTS ($enCoursSql)";
        } elseif ($statut === 'sans_emprunt') {
            $where[] = "NOT EXISTS ($enCoursSql)";
        } elseif ($statut === 'en_retard') {
            $where[] = 'EXISTS (SELECT 1 FROM emprunts e WHERE e.adherent_id = a.id AND e.deleted_at IS NULL AND ' . Emprunt::overdueSql('e') . ')';
        }
        $du = $list->date('inscrit_du');
        $au = $list->date('inscrit_au');
        if ($du !== '') {
            $where[] = 'date(a.date_inscription) >= ?';
            $params[] = $du;
        }
        if ($au !== '') {
            $where[] = 'date(a.date_inscription) <= ?';
            $params[] = $au;
        }

        $rows = $list->fetch(
            "SELECT a.*,
                (SELECT COUNT(*) FROM emprunts e WHERE e.adherent_id = a.id AND e.deleted_at IS NULL AND e.statut = 'en_cours') AS nb_en_cours,
                (SELECT COUNT(*) FROM emprunts e WHERE e.adherent_id = a.id AND e.deleted_at IS NULL AND " . Emprunt::overdueSql('e') . ') AS nb_retard',
            'FROM adherents a WHERE ' . implode(' AND ', $where),
            $params
        );

        $this->render('adherents/liste', [
            'title' => 'Adhérents',
            'list' => $list,
            'adherents' => $rows,
            'statut' => $statut,
            'du' => $du,
            'au' => $au,
            'filtered' => $list->isFiltered(['statut', 'inscrit_du', 'inscrit_au']),
        ]);
    }

    public function show($id): void
    {
        $adherent = $this->find($id);
        if (!$adherent) {
            View::notFound('Cet adhérent n\'existe pas ou a été mis à la corbeille.');
            return;
        }
        // Une seule requete pour tous les emprunts (titres regroupes) : pas de N+1
        $emprunts = Db::all(
            "SELECT e.*, u.nom AS user_nom,
                    (SELECT group_concat(l.titre, ' · ') FROM lignes_emprunt le JOIN livres l ON l.id = le.livre_id WHERE le.emprunt_id = e.id) AS livres,
                    (SELECT SUM(le.quantite) FROM lignes_emprunt le WHERE le.emprunt_id = e.id) AS nb_livres
             FROM emprunts e LEFT JOIN users u ON u.id = e.user_id
             WHERE e.adherent_id = ? AND e.deleted_at IS NULL
             ORDER BY e.date_emprunt DESC, e.id DESC",
            [$adherent['id']]
        );
        $enCours = [];
        $passes = [];
        foreach ($emprunts as $emprunt) {
            $emprunt['en_retard'] = Emprunt::isOverdue($emprunt);
            if ($emprunt['statut'] === 'en_cours') {
                $enCours[] = $emprunt;
            } else {
                $passes[] = $emprunt;
            }
        }

        $this->render('adherents/fiche', [
            'title' => $adherent['prenom'] . ' ' . $adherent['nom'],
            'breadcrumb' => [['Adhérents', ListQuery::backUrl('adherents', '/adherents')], [$adherent['prenom'] . ' ' . $adherent['nom'], null]],
            'adherent' => $adherent,
            'enCours' => $enCours,
            'passes' => $passes,
            'historique' => can('gestionnaire') ? AuditLog::forEntity('adherent', (int) $adherent['id']) : [],
            'backUrl' => ListQuery::backUrl('adherents', '/adherents'),
        ]);
    }

    public function create(): void
    {
        $this->render('adherents/form', [
            'title' => 'Nouvel adhérent',
            'breadcrumb' => [['Adhérents', ListQuery::backUrl('adherents', '/adherents')], ['Nouvel adhérent', null]],
            'adherent' => [
                'numero_carte' => $this->nextCardNumber(),
                'date_inscription' => Db::today(),
            ],
            'action' => '/adherents',
            'cancelUrl' => ListQuery::backUrl('adherents', '/adherents'),
        ]);
    }

    public function store(): void
    {
        if (!$this->csrfOk('/adherents/nouveau') || $this->dejaEnvoye()) {
            return;
        }
        $data = $this->input();
        $errors = $this->validate($data, null);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/adherents/nouveau');
            return;
        }
        $now = Db::now();
        $id = Db::insert('adherents', $this->fields($data) + ['created_at' => $now, 'updated_at' => $now]);
        AuditLog::log('creation', 'adherent', $id, ['numero_carte' => $data['numero_carte'], 'nom' => $data['prenom'] . ' ' . $data['nom']]);
        Flash::success('Adhérent « ' . $data['prenom'] . ' ' . $data['nom'] . ' » enregistré.');
        $this->retenirEnvoi('/adherents/' . $id);
        $this->redirect('/adherents/' . $id);
    }

    public function edit($id): void
    {
        $adherent = $this->find($id);
        if (!$adherent) {
            View::notFound('Cet adhérent n\'existe pas ou a été mis à la corbeille.');
            return;
        }
        $name = $adherent['prenom'] . ' ' . $adherent['nom'];
        $this->render('adherents/form', [
            'title' => 'Modifier ' . $name,
            'breadcrumb' => [['Adhérents', ListQuery::backUrl('adherents', '/adherents')], [$name, '/adherents/' . $adherent['id']], ['Modifier', null]],
            'adherent' => $adherent,
            'action' => '/adherents/' . $adherent['id'],
            'cancelUrl' => '/adherents/' . $adherent['id'],
        ]);
    }

    public function update($id): void
    {
        $adherent = $this->find($id);
        if (!$adherent) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/adherents/' . $adherent['id'] . '/modifier')) {
            return;
        }
        $data = $this->input();
        $errors = $this->validate($data, (int) $adherent['id']);
        if ($errors) {
            Form::fail($data, $errors);
            $this->redirect('/adherents/' . $adherent['id'] . '/modifier');
            return;
        }
        $fields = $this->fields($data);
        $changes = [];
        foreach ($fields as $key => $value) {
            if ((string) $adherent[$key] !== (string) $value) {
                $changes[] = $key;
            }
        }
        Db::update('adherents', $fields + ['updated_at' => Db::now()], 'id = ?', [$adherent['id']]);
        AuditLog::log('modification', 'adherent', (int) $adherent['id'], ['champs' => $changes ?: ['aucun']]);
        Flash::success('Fiche de « ' . $data['prenom'] . ' ' . $data['nom'] . ' » mise à jour.');
        $this->redirect('/adherents/' . $adherent['id']);
    }

    public function delete($id): void
    {
        if (!$this->allow('gestionnaire', 'Seul un gestionnaire peut supprimer un adhérent.')) {
            return;
        }
        $adherent = $this->find($id);
        if (!$adherent) {
            View::notFound();
            return;
        }
        if (!$this->csrfOk('/adherents/' . $adherent['id'])) {
            return;
        }
        $enCours = (int) Db::value("SELECT COUNT(*) FROM emprunts WHERE adherent_id = ? AND statut = 'en_cours' AND deleted_at IS NULL", [$adherent['id']]);
        if ($enCours > 0) {
            Flash::error("Suppression impossible : cet adhérent a $enCours emprunt(s) en cours. Enregistrez d'abord les retours.");
            $this->redirect('/adherents/' . $adherent['id']);
            return;
        }
        Db::update('adherents', ['deleted_at' => Db::now(), 'updated_at' => Db::now()], 'id = ?', [$adherent['id']]);
        AuditLog::log('suppression', 'adherent', (int) $adherent['id'], ['nom' => $adherent['prenom'] . ' ' . $adherent['nom']]);
        Flash::success('« ' . $adherent['prenom'] . ' ' . $adherent['nom'] . ' » a été placé dans la corbeille. Son historique d\'emprunts est conservé.');
        $this->redirect(ListQuery::backUrl('adherents', '/adherents'));
    }

    /* ---------- outils ---------- */

    private function find($id): ?array
    {
        $id = $this->id($id);
        return $id ? Db::one('SELECT * FROM adherents WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
    }

    private function validate(array $data, ?int $currentId): array
    {
        $v = (new Validator($data))
            ->required('numero_carte', 'N° de carte')->regex('numero_carte', '/^[A-Z0-9-]{3,20}$/', 'Le n° de carte contient 3 à 20 caractères : lettres majuscules, chiffres ou tirets (ex : ADH031).')
            ->required('nom', 'Nom')->maxLength('nom', 100, 'Nom')
            ->required('prenom', 'Prénom')->maxLength('prenom', 100, 'Prénom')
            ->email('email', 'E-mail')->maxLength('email', 190, 'E-mail')
            ->regex('telephone', '/^\+?[0-9 .-]{7,20}$/', 'Le téléphone contient 7 à 20 chiffres (espaces, points, tirets et + autorisés).')
            ->maxLength('adresse', 255, 'Adresse')
            ->required('date_inscription', 'Date d\'inscription')->date('date_inscription', 'Date d\'inscription')
            ->custom('date_inscription', fn ($d) => $d <= Db::today(), 'La date d\'inscription ne peut pas être dans le futur.');

        if (!$v->error('numero_carte')) {
            // L'unicite porte aussi sur les adherents de la corbeille (contrainte UNIQUE en base)
            $other = Db::one('SELECT id, deleted_at FROM adherents WHERE numero_carte = ? AND id != ?', [$data['numero_carte'], $currentId ?? 0]);
            if ($other) {
                $v->addError('numero_carte', $other['deleted_at'] ? 'Ce n° de carte appartient à un adhérent de la corbeille : restaurez-le plutôt.' : 'Ce n° de carte est déjà attribué à un autre adhérent.');
            }
        }
        return $v->errors();
    }

    private function fields(array $data): array
    {
        return [
            'numero_carte' => $data['numero_carte'],
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'email' => ($data['email'] ?? '') !== '' ? mb_strtolower($data['email']) : null,
            'telephone' => ($data['telephone'] ?? '') !== '' ? $data['telephone'] : null,
            'adresse' => ($data['adresse'] ?? '') !== '' ? $data['adresse'] : null,
            'date_inscription' => $data['date_inscription'],
        ];
    }

    private function nextCardNumber(): string
    {
        $max = (int) Db::value("SELECT MAX(CAST(substr(numero_carte, 4) AS INTEGER)) FROM adherents WHERE numero_carte LIKE 'ADH%'");
        return sprintf('ADH%03d', $max + 1);
    }
}
