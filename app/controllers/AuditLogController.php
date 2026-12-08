<?php

namespace app\controllers;

use app\core\Db;
use app\core\ListQuery;
use app\models\AuditLog;

/**
 * AuditLogController - journal des actions (administrateur), en lecture seule.
 */
class AuditLogController extends BaseController
{
    public function index(): void
    {
        $list = new ListQuery('journal', [
            'date' => 'a.created_at, a.id',
            'utilisateur' => 'u.nom COLLATE NOCASE',
            'action' => 'a.action',
        ], 'date', 'desc');

        $where = ['1 = 1'];
        $params = [];
        $entite = $list->choice('entite', AuditLog::ENTITIES);
        if ($entite !== '') {
            $where[] = 'a.entite = ?';
            $params[] = $entite;
        }
        $actions = array_column(Db::all('SELECT DISTINCT action FROM audit_logs ORDER BY action'), 'action');
        $action = $list->choice('action', $actions);
        if ($action !== '') {
            $where[] = 'a.action = ?';
            $params[] = $action;
        }
        $userId = $list->int('utilisateur');
        if ($userId) {
            $where[] = 'a.user_id = ?';
            $params[] = $userId;
        }
        $du = $list->date('du');
        $au = $list->date('au');
        if ($du !== '') {
            $where[] = 'date(a.created_at) >= ?';
            $params[] = $du;
        }
        if ($au !== '') {
            $where[] = 'date(a.created_at) <= ?';
            $params[] = $au;
        }
        $entiteId = $list->int('element');
        if ($entiteId) {
            $where[] = 'a.entite_id = ?';
            $params[] = $entiteId;
        }

        $logs = $list->fetch(
            'SELECT a.*, u.nom AS user_nom',
            'FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE ' . implode(' AND ', $where),
            $params
        );
        $this->render('audit/index', [
            'title' => 'Journal des actions',
            'list' => $list,
            'logs' => array_map([AuditLog::class, 'decode'], $logs),
            'actions' => $actions,
            'users' => Db::all('SELECT id, nom FROM users ORDER BY nom COLLATE NOCASE'),
            'entite' => $entite,
            'action' => $action,
            'userId' => $userId,
            'du' => $du,
            'au' => $au,
            'filtered' => $list->isFiltered(['entite', 'action', 'utilisateur', 'du', 'au', 'element']),
        ]);
    }
}
