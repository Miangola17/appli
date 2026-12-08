<?php

namespace app\controllers;

use app\core\Flash;
use app\utils\EmpruntHelper;
use flight\Engine;

class DashboardController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $requestedPeriod = is_string($query['periode'] ?? null)
            ? filter_var($query['periode'], FILTER_VALIDATE_INT)
            : false;
        $periodMonths = in_array($requestedPeriod, [3, 6, 12], true) ? $requestedPeriod : 6;

        $currentMonth = (new \DateTimeImmutable('first day of this month'))->setTime(0, 0);
        $periodStart = $currentMonth->modify('-' . ($periodMonths - 1) . ' months');
        $periodEndExclusive = $currentMonth->modify('+1 month');
        $periodStartValue = $periodStart->format('Y-m-d');
        $periodEndValue = $periodEndExclusive->format('Y-m-d');
        $periodEnd = $periodEndExclusive->modify('-1 day')->format('Y-m-d');
        $calculatedAt = (new \DateTimeImmutable())->format('d/m/Y H:i');

        $db = $this->app->db();
        $loanJoins = 'FROM emprunts e
                      JOIN adherents a ON a.id = e.adherent_id
                      JOIN lignes_emprunt le ON le.emprunt_id = e.id
                      JOIN livres l ON l.id = le.livre_id';

        $stmt = $db->prepare(
            "SELECT COUNT(DISTINCT e.id) $loanJoins
             WHERE e.deleted_at IS NULL AND e.statut = 'en_cours'"
        );
        $stmt->execute();
        $activeLoans = (int)$stmt->fetchColumn();

        $stmt = $db->prepare(
            "SELECT COUNT(DISTINCT e.id) $loanJoins
             WHERE e.deleted_at IS NULL AND " . EmpruntHelper::sqlEnRetard()
        );
        $stmt->execute();
        $overdueLoans = (int)$stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN nb_disponibles > 0 THEN 1 ELSE 0 END), 0) AS disponibles
             FROM livres
             WHERE deleted_at IS NULL'
        );
        $stmt->execute();
        $bookCounts = $stmt->fetch();
        $availableTitles = (int)$bookCounts['disponibles'];
        $totalTitles = (int)$bookCounts['total'];

        $stmt = $db->prepare(
            'SELECT COUNT(*)
             FROM adherents
             WHERE deleted_at IS NULL
               AND date_inscription >= ? AND date_inscription < ?'
        );
        $stmt->execute([$periodStartValue, $periodEndValue]);
        $newAdherents = (int)$stmt->fetchColumn();

        $monthKeys = [];
        $monthLabels = [];
        $monthValuesByKey = [];
        for ($offset = 0; $offset < $periodMonths; $offset++) {
            $month = $periodStart->modify('+' . $offset . ' months');
            $key = $month->format('Y-m');
            $monthKeys[] = $key;
            $monthLabels[] = $month->format('m/Y');
            $monthValuesByKey[$key] = 0;
        }

        $stmt = $db->prepare(
            "SELECT strftime('%Y-%m', e.date_emprunt) AS mois, COUNT(DISTINCT e.id) AS total
             FROM emprunts e
             WHERE e.deleted_at IS NULL AND e.statut != 'annule'
               AND e.date_emprunt >= ? AND e.date_emprunt < ?
             GROUP BY strftime('%Y-%m', e.date_emprunt)
             ORDER BY mois"
        );
        $stmt->execute([$periodStartValue, $periodEndValue]);
        foreach ($stmt->fetchAll() as $row) {
            if (array_key_exists($row['mois'], $monthValuesByKey)) {
                $monthValuesByKey[$row['mois']] = (int)$row['total'];
            }
        }
        $monthValues = array_values($monthValuesByKey);
        $hasMonthlyData = array_sum($monthValues) > 0;

        $stmt = $db->prepare(
            "SELECT COALESCE(c.nom, 'Sans catégorie') AS categorie,
                    SUM(le.quantite) AS exemplaires
             FROM lignes_emprunt le
             JOIN emprunts e ON e.id = le.emprunt_id
             JOIN livres l ON l.id = le.livre_id
             LEFT JOIN categories c ON c.id = l.categorie_id AND c.deleted_at IS NULL
             WHERE e.deleted_at IS NULL AND e.statut != 'annule'
               AND l.deleted_at IS NULL
               AND e.date_emprunt >= ? AND e.date_emprunt < ?
             GROUP BY c.id, c.nom
             ORDER BY exemplaires DESC, categorie COLLATE NOCASE
             LIMIT 10"
        );
        $stmt->execute([$periodStartValue, $periodEndValue]);
        $categoryRows = $stmt->fetchAll();
        $categoryLabels = [];
        $categoryValues = [];
        foreach ($categoryRows as $row) {
            $categoryLabels[] = $row['categorie'];
            $categoryValues[] = (int)$row['exemplaires'];
        }

        $stmt = $db->prepare(
            "SELECT e.id, e.date_retour_prevue, a.nom AS adherent_nom, a.prenom AS adherent_prenom
             $loanJoins
             WHERE e.deleted_at IS NULL AND " . EmpruntHelper::sqlEnRetard() . "
             GROUP BY e.id
             ORDER BY e.date_retour_prevue ASC
             LIMIT 5"
        );
        $stmt->execute();
        $overdueList = $stmt->fetchAll();

        $stmt = $db->prepare(
            'SELECT id, isbn, titre
             FROM livres
             WHERE deleted_at IS NULL AND nb_disponibles = 0
             ORDER BY titre COLLATE NOCASE
             LIMIT 5'
        );
        $stmt->execute();
        $outOfStockBooks = $stmt->fetchAll();

        $this->app->render('layout', [
            'title' => 'Tableau de bord',
            'contentView' => 'dashboard/index',
            'contentData' => [
                'periodMonths' => $periodMonths,
                'periodStart' => $periodStartValue,
                'periodEnd' => $periodEnd,
                'calculatedAt' => $calculatedAt,
                'activeLoans' => $activeLoans,
                'overdueLoans' => $overdueLoans,
                'availableTitles' => $availableTitles,
                'totalTitles' => $totalTitles,
                'newAdherents' => $newAdherents,
                'newAdherentsUrl' => '/adherents?' . http_build_query([
                    'inscrit_depuis' => $periodStartValue,
                    'inscrit_avant' => $periodEndValue
                ]),
                'monthLabels' => $monthLabels,
                'monthValues' => $monthValues,
                'hasMonthlyData' => $hasMonthlyData,
                'categoryLabels' => $categoryLabels,
                'categoryValues' => $categoryValues,
                'overdueList' => $overdueList,
                'outOfStockBooks' => $outOfStockBooks,
                'cspNonce' => (string)$this->app->get('csp_nonce')
            ],
            'flashMessages' => Flash::get()
        ]);
    }
}
