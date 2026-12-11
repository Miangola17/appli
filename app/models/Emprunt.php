<?php

namespace app\models;

use app\core\Auth;
use app\core\Db;

/**
 * Emprunt (= commande) et ses lignes (= lignes de commande).
 *
 * REGLE UNIQUE "EN RETARD", utilisee par la liste des emprunts, les fiches et le
 * tableau de bord : statut = 'en_cours' ET date de retour prevue < aujourd'hui.
 */
class Emprunt
{
    public const STATUTS = ['en_cours' => 'En cours', 'rendu' => 'Rendu', 'annule' => 'Annulé'];

    /** Condition SQL "en retard" (la date du jour est generee par le serveur, jamais par l'utilisateur) */
    public static function overdueSql(string $alias = 'e'): string
    {
        return sprintf("(%s.statut = 'en_cours' AND %s.date_retour_prevue < '%s')", $alias, $alias, Db::today());
    }

    public static function isOverdue(array $emprunt): bool
    {
        return $emprunt['statut'] === 'en_cours' && $emprunt['date_retour_prevue'] < Db::today();
    }

    public static function daysLate(array $emprunt): int
    {
        if (!self::isOverdue($emprunt)) {
            return 0;
        }
        return (int) (new \DateTime($emprunt['date_retour_prevue']))->diff(new \DateTime(Db::today()))->days;
    }

    /**
     * Restriction de propriete : un bibliothecaire ne voit et ne modifie que
     * les emprunts qu'il a enregistres. Retourne [sql, params].
     */
    public static function ownershipSql(string $alias = 'e'): array
    {
        if (Auth::atLeast('gestionnaire')) {
            return ['', []];
        }
        return [" AND $alias.user_id = ?", [Auth::id()]];
    }

    /** Emprunt visible par l'utilisateur courant (null si inexistant, supprime ou appartenant a un autre) */
    public static function find(int $id): ?array
    {
        [$ownSql, $ownParams] = self::ownershipSql('e');
        $emprunt = Db::one(
            "SELECT e.*, a.nom AS adherent_nom, a.prenom AS adherent_prenom, a.numero_carte,
                    a.telephone AS adherent_telephone, a.email AS adherent_email, a.deleted_at AS adherent_supprime,
                    u.nom AS user_nom
             FROM emprunts e
             JOIN adherents a ON a.id = e.adherent_id
             LEFT JOIN users u ON u.id = e.user_id
             WHERE e.id = ? AND e.deleted_at IS NULL $ownSql",
            array_merge([$id], $ownParams)
        );
        if ($emprunt) {
            $emprunt['en_retard'] = self::isOverdue($emprunt);
        }
        return $emprunt;
    }

    public static function lignes(int $empruntId): array
    {
        return Db::all(
            'SELECT le.*, l.titre, l.auteur, l.isbn, l.deleted_at AS livre_supprime
             FROM lignes_emprunt le JOIN livres l ON l.id = le.livre_id
             WHERE le.emprunt_id = ? ORDER BY le.id',
            [$empruntId]
        );
    }

    /**
     * Cree un emprunt et ses lignes dans une transaction.
     * Le stock est decremente par une mise a jour conditionnelle : si un exemplaire
     * a ete emprunte entre-temps, rien n'est enregistre.
     *
     * @param array<int, int> $lignes livre_id => quantite
     * @return int id du nouvel emprunt
     * @throws \DomainException si un livre n'est plus disponible
     */
    public static function create(int $adherentId, string $dateEmprunt, string $dateRetourPrevue, array $lignes): int
    {
        return Db::transaction(function () use ($adherentId, $dateEmprunt, $dateRetourPrevue, $lignes) {
            $now = Db::now();
            $id = Db::insert('emprunts', [
                'adherent_id' => $adherentId,
                'user_id' => Auth::id(),
                'date_emprunt' => $dateEmprunt,
                'date_retour_prevue' => $dateRetourPrevue,
                'statut' => 'en_cours',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            EmpruntStatutHistory::record($id, null, 'en_cours', $now);
            foreach ($lignes as $livreId => $quantite) {
                $updated = Db::exec(
                    'UPDATE livres SET nb_disponibles = nb_disponibles - ?, updated_at = ?
                     WHERE id = ? AND deleted_at IS NULL AND nb_disponibles >= ?',
                    [$quantite, $now, $livreId, $quantite]
                );
                if ($updated !== 1) {
                    $titre = Db::value('SELECT titre FROM livres WHERE id = ?', [$livreId]) ?? ('#' . $livreId);
                    throw new \DomainException("« $titre » n'a plus assez d'exemplaires disponibles.");
                }
                Db::insert('lignes_emprunt', [
                    'emprunt_id' => $id,
                    'livre_id' => $livreId,
                    'quantite' => $quantite,
                    'rendu' => 0,
                ]);
            }
            return $id;
        });
    }

    /**
     * Enregistre le retour de certaines lignes (ou de toutes). Remet le stock a jour.
     * Quand toutes les lignes sont rendues, l'emprunt passe au statut "rendu".
     *
     * @param int[] $ligneIds
     * @return int nombre de lignes rendues
     */
    public static function returnLines(int $empruntId, array $ligneIds): int
    {
        return Db::transaction(function () use ($empruntId, $ligneIds) {
            $now = Db::now();
            $ancienStatut = Db::value('SELECT statut FROM emprunts WHERE id = ?', [$empruntId]);
            $count = 0;
            foreach (self::lignes($empruntId) as $ligne) {
                if ((int) $ligne['rendu'] === 1 || !in_array((int) $ligne['id'], $ligneIds, true)) {
                    continue;
                }
                Db::exec('UPDATE lignes_emprunt SET rendu = 1 WHERE id = ? AND rendu = 0', [$ligne['id']]);
                Db::exec(
                    'UPDATE livres SET nb_disponibles = MIN(nb_exemplaires, nb_disponibles + ?), updated_at = ? WHERE id = ?',
                    [$ligne['quantite'], $now, $ligne['livre_id']]
                );
                $count++;
            }
            $restant = (int) Db::value('SELECT COUNT(*) FROM lignes_emprunt WHERE emprunt_id = ? AND rendu = 0', [$empruntId]);
            if ($restant === 0) {
                Db::update('emprunts', ['statut' => 'rendu', 'date_retour_effective' => Db::today(), 'updated_at' => $now], 'id = ?', [$empruntId]);
                if ($ancienStatut !== null && $ancienStatut !== 'rendu') {
                    EmpruntStatutHistory::record($empruntId, (string) $ancienStatut, 'rendu', $now);
                }
            } else {
                Db::update('emprunts', ['updated_at' => $now], 'id = ?', [$empruntId]);
            }
            return $count;
        });
    }

    /** Annule un emprunt en cours (aucun livre rendu) et remet tous les exemplaires en stock */
    public static function cancel(int $empruntId): void
    {
        Db::transaction(function () use ($empruntId) {
            $now = Db::now();
            $ancienStatut = Db::value('SELECT statut FROM emprunts WHERE id = ?', [$empruntId]);
            foreach (self::lignes($empruntId) as $ligne) {
                if ((int) $ligne['rendu'] === 0) {
                    Db::exec(
                        'UPDATE livres SET nb_disponibles = MIN(nb_exemplaires, nb_disponibles + ?), updated_at = ? WHERE id = ?',
                        [$ligne['quantite'], $now, $ligne['livre_id']]
                    );
                }
            }
            Db::update('emprunts', ['statut' => 'annule', 'updated_at' => $now], 'id = ?', [$empruntId]);
            if ($ancienStatut !== null && $ancienStatut !== 'annule') {
                EmpruntStatutHistory::record($empruntId, (string) $ancienStatut, 'annule', $now);
            }
        });
    }

    /** Peut-on modifier (retour, annulation) cet emprunt ? Proprietaire ou gestionnaire. */
    public static function canManage(array $emprunt): bool
    {
        return Auth::atLeast('gestionnaire') || (int) $emprunt['user_id'] === Auth::id();
    }
}
