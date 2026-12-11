<?php

namespace app\models;

use app\core\Auth;
use app\core\Db;

class EmpruntStatutHistory
{
    public static function record(int $empruntId, ?string $ancienStatut, string $nouveauStatut, string $createdAt): void
    {
        $userId = Auth::id();
        if ($userId === null) {
            throw new \LogicException('Un utilisateur connecté est requis pour enregistrer un changement de statut.');
        }

        Db::insert('emprunt_statut_history', [
            'emprunt_id' => $empruntId,
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => $nouveauStatut,
            'user_id' => $userId,
            'created_at' => $createdAt,
        ]);
    }

    public static function forEmprunt(int $empruntId): array
    {
        return Db::all(
            'SELECT h.*, u.nom AS user_nom
             FROM emprunt_statut_history h
             JOIN users u ON u.id = h.user_id
             WHERE h.emprunt_id = ?
             ORDER BY h.created_at DESC, h.id DESC',
            [$empruntId]
        );
    }
}
