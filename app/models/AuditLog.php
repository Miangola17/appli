<?php

namespace app\models;

use app\core\Auth;
use app\core\Db;

/**
 * AuditLog - journal des actions (qui a fait quoi, sur quoi, quand).
 */
class AuditLog
{
    public const ENTITIES = ['adherent', 'livre', 'categorie', 'emprunt', 'user'];

    /**
     * Enregistre une action. Ne bloque jamais l'action principale en cas d'echec.
     */
    public static function log(string $action, string $entity, ?int $entityId = null, array $details = [], ?int $userId = null): void
    {
        try {
            Db::insert('audit_logs', [
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'entite' => $entity,
                'entite_id' => $entityId,
                'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at' => Db::now(),
            ]);
        } catch (\Throwable $e) {
            error_log('AuditLog : ' . $e->getMessage());
        }
    }

    /** Historique d'un element (affiche en lecture seule sur sa fiche) */
    public static function forEntity(string $entity, int $id, int $limit = 20): array
    {
        $rows = Db::all(
            'SELECT a.*, u.nom AS user_nom FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entite = ? AND a.entite_id = ? ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int) $limit,
            [$entity, $id]
        );
        return array_map([self::class, 'decode'], $rows);
    }

    public static function decode(array $row): array
    {
        $row['details_array'] = $row['details'] ? (json_decode($row['details'], true) ?: []) : [];
        return $row;
    }

    /** Resume lisible des details JSON */
    public static function describe(array $details): string
    {
        $parts = [];
        foreach ($details as $key => $value) {
            if (is_array($value)) {
                $value = implode(', ', array_map(fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v, $value));
            }
            $parts[] = str_replace('_', ' ', (string) $key) . ' : ' . $value;
        }
        return implode(' · ', $parts);
    }
}
