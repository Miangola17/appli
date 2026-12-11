<?php

namespace app\controllers;

use app\core\Db;
use app\models\Emprunt;
use app\models\Livre;

/**
 * DashboardController - tableau de bord du gestionnaire.
 *
 * 5 indicateurs maximum, tous calcules par des requetes agregees (COUNT, SUM, GROUP BY)
 * avec les memes regles que les listes (deleted_at IS NULL, regle unique "en retard").
 * Chaque indicateur renvoie vers la liste filtree correspondante.
 */
class DashboardController extends BaseController
{
    private const PERIODES = [
        '7j' => ['7 derniers jours', '-6 days'],
        '30j' => ['30 derniers jours', '-29 days'],
        '90j' => ['3 derniers mois', '-89 days'],
        '12m' => ['12 derniers mois', '-1 year +1 day'],
    ];

    public function index(): void
    {
        $periode = $_GET['periode'] ?? '30j';
        if (!is_string($periode) || !isset(self::PERIODES[$periode])) {
            $periode = '30j';
        }
        $au = Db::today();
        $du = date('Y-m-d', strtotime(self::PERIODES[$periode][1]));
        $overdue = Emprunt::overdueSql('e');

        // Etat actuel (independant de la periode)
        $etat = Db::one(
            "SELECT
                COUNT(CASE WHEN e.statut = 'en_cours' THEN 1 END) AS en_cours,
                COUNT(CASE WHEN $overdue THEN 1 END) AS en_retard
             FROM emprunts e WHERE e.deleted_at IS NULL"
        );
        $stock = Db::one(
            'SELECT COALESCE(SUM(nb_exemplaires), 0) AS exemplaires, COALESCE(SUM(nb_disponibles), 0) AS disponibles,
                    COUNT(CASE WHEN nb_disponibles = 0 THEN 1 END) AS titres_indisponibles,
                    COUNT(CASE WHEN nb_disponibles > 0 AND nb_disponibles <= ? THEN 1 END) AS titres_stock_bas
             FROM livres WHERE deleted_at IS NULL',
            [Livre::SEUIL_STOCK_BAS]
        );
        // Activite sur la periode choisie
        $empruntsPeriode = (int) Db::value(
            'SELECT COUNT(*) FROM emprunts e WHERE e.deleted_at IS NULL AND e.date_emprunt BETWEEN ? AND ?',
            [$du, $au]
        );
        $nouveauxAdherents = (int) Db::value(
            'SELECT COUNT(*) FROM adherents WHERE deleted_at IS NULL AND date(date_inscription) BETWEEN ? AND ?',
            [$du, $au]
        );

        // Graphique 1 : evolution => barres verticales par mois (ou par jour pour 7/30 jours)
        $parJour = in_array($periode, ['7j', '30j'], true);
        $format = $parJour ? '%Y-%m-%d' : '%Y-%m';
        $rows = Db::all(
            "SELECT strftime('$format', e.date_emprunt) AS cle, COUNT(*) AS total
             FROM emprunts e WHERE e.deleted_at IS NULL AND e.date_emprunt BETWEEN ? AND ?
             GROUP BY cle ORDER BY cle",
            [$du, $au]
        );
        $evolution = $this->fillSeries(array_column($rows, 'total', 'cle'), $du, $au, $parJour);

        // Graphique 2 : comparaison entre categories => barres horizontales
        $parCategorie = Db::all(
            "SELECT COALESCE(c.nom, 'Sans catégorie') AS label, COALESCE(c.id, 0) AS id, SUM(le.quantite) AS total
             FROM lignes_emprunt le
             JOIN emprunts e ON e.id = le.emprunt_id
             JOIN livres l ON l.id = le.livre_id
             LEFT JOIN categories c ON c.id = l.categorie_id
             WHERE e.deleted_at IS NULL AND e.statut != 'annule' AND e.date_emprunt BETWEEN ? AND ?
             GROUP BY c.id ORDER BY total DESC LIMIT 8",
            [$du, $au]
        );

        // Alertes
        $retards = Db::all(
            "SELECT e.id, e.date_retour_prevue, a.id AS adherent_id, a.nom, a.prenom, a.telephone,
                    CAST(julianday(?) - julianday(e.date_retour_prevue) AS INTEGER) AS jours
             FROM emprunts e JOIN adherents a ON a.id = e.adherent_id
             WHERE e.deleted_at IS NULL AND $overdue
             ORDER BY e.date_retour_prevue LIMIT 5",
            [$au]
        );

        $this->render('dashboard/index', [
            'title' => 'Tableau de bord',
            'periode' => $periode,
            'periodes' => array_map(fn ($p) => $p[0], self::PERIODES),
            'du' => $du,
            'au' => $au,
            'calculeLe' => date('d/m/Y à H:i'),
            'etat' => $etat,
            'stock' => $stock,
            'seuilStockBas' => Livre::SEUIL_STOCK_BAS,
            'empruntsPeriode' => $empruntsPeriode,
            'nouveauxAdherents' => $nouveauxAdherents,
            'evolution' => $evolution,
            'parJour' => $parJour,
            'parCategorie' => $parCategorie,
            'retards' => $retards,
        ]);
    }

    /** Complete la serie avec des zeros pour les jours/mois sans emprunt */
    private function fillSeries(array $values, string $du, string $au, bool $parJour): array
    {
        $series = [];
        $current = new \DateTime($parJour ? $du : substr($du, 0, 7) . '-01');
        $end = new \DateTime($au);
        $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        while ($current <= $end) {
            $key = $current->format($parJour ? 'Y-m-d' : 'Y-m');
            $label = $parJour ? $current->format('d/m') : $mois[(int) $current->format('n') - 1] . ' ' . $current->format('y');
            $series[] = ['cle' => $key, 'label' => $label, 'total' => (int) ($values[$key] ?? 0)];
            $current->modify($parJour ? '+1 day' : '+1 month');
        }
        return $series;
    }
}
