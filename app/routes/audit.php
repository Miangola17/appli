<?php

use app\controllers\AuditLogController;
use app\middlewares\RoleMiddleware;

/**
 * Journal des actions : administrateur uniquement.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */
$audit = new AuditLogController($app);

$router->get('/journal', [$audit, 'index'])->addMiddleware(new RoleMiddleware('administrateur'));
