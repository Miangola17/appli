<?php

use app\controllers\AuditLogController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/** @var Router $router */
/** @var \flight\Engine $app */

$auditLogController = new AuditLogController($app);

// Routes journal des actions (admin uniquement)
$router->group('/journal', function() use ($router, $auditLogController) {
    $router->get('/', [$auditLogController, 'index']);
}, [ AuthMiddleware::class, RoleMiddleware::class . ':administrateur' ]);
