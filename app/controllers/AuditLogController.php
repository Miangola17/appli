<?php

namespace app\controllers;

use app\core\Auth;
use app\core\Flash;
use flight\Engine;

/**
 * AuditLogController - Journal des actions
 */
class AuditLogController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Affiche le journal des actions (admin uniquement)
     */
    public function index(): void
    {
        if (!Auth::check()) {
            Flash::error('Vous devez etre connecte pour acceder a cette page.');
            $this->app->redirect('/connexion');
            return;
        }

        // Seul l'administrateur peut voir le journal
        if (!Auth::hasRole(['administrateur'])) {
            Flash::error('Acces refuse. Cette page est reservee aux administrateurs.');
            $this->app->redirect('/emprunts');
            return;
        }

        $page = (int)($this->app->request()->query['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $action = $this->app->request()->query['action'] ?? '';
        $entity = $this->app->request()->query['entity'] ?? '';

        // Construire la requete avec filtres
        $where = ['1=1'];
        $params = [];

        if (!empty($action)) {
            $where[] = 'action = ?';
            $params[] = $action;
        }

        if (!empty($entity)) {
            $where[] = 'entite = ?';
            $params[] = $entity;
        }

        $whereClause = implode(' AND ', $where);

        // Compter le total
        $stmt = $this->app->db()->prepare("SELECT COUNT(*) FROM audit_logs WHERE $whereClause");
        $stmt->execute($params);
        $total = $stmt->fetch()[0];
        $totalPages = ceil($total / $perPage);

        // Recuperer les logs
        $stmt = $this->app->db()->prepare(
            "SELECT al.*, u.nom as user_nom 
             FROM audit_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             WHERE $whereClause 
             ORDER BY al.created_at DESC 
             LIMIT ? OFFSET ?"
        );
        $stmt->execute(array_merge($params, [$perPage, $offset]));
        $logs = $stmt->fetchAll();

        // Parser les details JSON
        foreach ($logs as &$log) {
            if (!empty($log['details'])) {
                $log['details'] = json_decode($log['details'], true);
            }
        }

        $this->app->render('audit/index', [
            'logs' => $logs,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'action' => $action,
            'entity' => $entity
        ]);
    }
}
