<?php

namespace app\models;

use flight\Engine;

/**
 * AuditLog - Modele pour le journal des actions
 * 
 * Enregistre les actions effectuees sur les entites de l'application
 */
class AuditLog
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Enregistre une action dans le journal
     * 
     * @param string $action L'action effectuee (create, update, delete, login, logout, etc.)
     * @param string $entity Le type d'entite (user, adherent, livre, emprunt, etc.)
     * @param int|null $entityId L'ID de l'entite concernee
     * @param array $details Details supplementaires sur l'action
     * @return bool
     */
    public static function log(string $action, string $entity, ?int $entityId = null, array $details = []): bool
    {
        $app = \Flight::app();
        $db = $app->db();
        
        $userId = null;
        $user = \app\core\Auth::user();
        if ($user !== null) {
            $userId = $user['id'];
        }
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $detailsJson = !empty($details) ? json_encode($details) : null;

        try {
            $stmt = $db->prepare(
                'INSERT INTO audit_logs (user_id, action, entite, entite_id, details, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $action,
                $entity,
                $entityId,
                $detailsJson,
                $ip,
                date('Y-m-d H:i:s')
            ]);
            
            return true;
        } catch (\Exception $e) {
            // En cas d'erreur, on log l'erreur sans bloquer l'application
            error_log('AuditLog error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Recupere les logs avec pagination et filtres
     * 
     * @param array $filters Filtres (user_id, action, entity, entity_id)
     * @param int $page Numero de page
     * @param int $perPage Nombre d'elements par page
     * @return array
     */
    public function getLogs(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $db = $this->app->db();
        $offset = ($page - 1) * $perPage;
        
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $where[] = 'user_id = ?';
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['action'])) {
            $where[] = 'action = ?';
            $params[] = $filters['action'];
        }
        
        if (!empty($filters['entity'])) {
            $where[] = 'entite = ?';
            $params[] = $filters['entity'];
        }
        
        if (!empty($filters['entity_id'])) {
            $where[] = 'entite_id = ?';
            $params[] = $filters['entity_id'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Compter le total
        $total = $db->fetchColumn("SELECT COUNT(*) FROM audit_logs WHERE $whereClause", $params);
        
        // Recuperer les logs
        $logs = $db->fetchAll(
            "SELECT * FROM audit_logs WHERE $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
        );
        
        // Parser les details JSON
        foreach ($logs as &$log) {
            if (!empty($log['details'])) {
                $log['details'] = json_decode($log['details'], true);
            }
        }
        
        return [
            'data' => $logs,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage)
        ];
    }

    /**
     * Recupere les logs pour une entite specifique
     * 
     * @param string $entity Le type d'entite
     * @param int $entityId L'ID de l'entite
     * @return array
     */
    public function getForEntity(string $entity, int $entityId): array
    {
        $db = $this->app->db();
        
        $logs = $db->fetchAll(
            "SELECT * FROM audit_logs WHERE entite = ? AND entite_id = ? ORDER BY created_at DESC",
            [$entity, $entityId]
        );
        
        // Parser les details JSON
        foreach ($logs as &$log) {
            if (!empty($log['details'])) {
                $log['details'] = json_decode($log['details'], true);
            }
        }
        
        return $logs;
    }

    /**
     * Recupere les logs pour un utilisateur specifique
     * 
     * @param int $userId L'ID de l'utilisateur
     * @param int $limit Nombre maximum de logs
     * @return array
     */
    public function getForUser(int $userId, int $limit = 50): array
    {
        $db = $this->app->db();
        
        $logs = $db->fetchAll(
            "SELECT * FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
            [$userId, $limit]
        );
        
        // Parser les details JSON
        foreach ($logs as &$log) {
            if (!empty($log['details'])) {
                $log['details'] = json_decode($log['details'], true);
            }
        }
        
        return $logs;
    }
}
