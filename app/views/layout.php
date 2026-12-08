<?php

/** @var \flight\Engine $app */
/** @var string $title */
/** @var string $contentView */
/** @var array<string, mixed> $contentData */
/** @var array<int, array{label: string, url: string, role?: string}> $menuItems */
/** @var array<int, array{type: string, message: string}> $flashMessages */

// Si $app n'est pas passé en paramètre, utiliser Flight::app()
if (!isset($app)) {
    $app = Flight::app();
}

$title = $title ?? 'Gestion de bibliothèque';

// Charger le menu depuis la configuration
$menuConfigFile = __DIR__ . '/../config/menu.php';
$menuItems = [];
if (file_exists($menuConfigFile)) {
    $allMenuItems = require $menuConfigFile;

    // Récupérer le rôle de l'utilisateur connecté
    $userRole = null;
    if (class_exists('app\core\Auth')) {
        $user = \app\core\Auth::user();
        if ($user !== null) {
            $userRole = $user['role'] ?? null;
        }
    }

    // Filtrer le menu selon le rôle
    foreach ($allMenuItems as $item) {
        $requiredRole = $item['role'] ?? null;

        // Si aucun rôle requis: visible par tous
        if ($requiredRole === null) {
            $menuItems[] = $item;
        }
        // Si rôle 'visiteur': visible seulement si non connecté
        elseif ($requiredRole === 'visiteur' && $userRole === null) {
            $menuItems[] = $item;
        }
        // Si rôle spécifique: visible si l'utilisateur a ce rôle OU si admin
        elseif ($requiredRole !== 'visiteur' && ($userRole === $requiredRole || $userRole === 'administrateur')) {
            $menuItems[] = $item;
        }
    }
}

$flashMessages = $flashMessages ?? [];

// Récupérer l'URL courante pour mettre en évidence l'élément actif du menu
$currentUrl = $_SERVER['REQUEST_URI'] ?? '/';

// Utiliser le helper global e() s'il existe, sinon définir une fonction locale
if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($title) ?> - Gestion de bibliothèque</title>
	<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
	<div class="site-layout">
		<header class="site-header">
			<div class="site-header__inner">
				<a class="brand" href="/">
					<span class="brand__mark" aria-hidden="true">B</span>
					<span class="brand__text">
						<strong>Bibliothèque</strong>
						<span>Espace de gestion</span>
					</span>
				</a>
				<nav aria-label="Menu principal">
					<ul class="main-menu">
						<?php foreach($menuItems as $item) {
							$isActive = strpos($currentUrl, $item['url']) === 0;
						?>
							<li><a href="<?= e($item['url']) ?>" class="<?= $isActive ? 'active' : '' ?>"><?= e($item['label']) ?></a></li>
						<?php } ?>
					</ul>
				</nav>
			</div>
		</header>

		<?php if($flashMessages) { ?>
			<div class="page-container flash-list">
				<?php foreach($flashMessages as $flash) {
					$type = in_array($flash['type'], [ 'success', 'error', 'warning', 'info' ], true)
						? $flash['type']
						: 'info';
					$flashLabels = [
						'success' => 'Succès :',
						'error' => 'Erreur :',
						'warning' => 'Attention :',
						'info' => 'Information :'
					];
				?>
					<div class="flash flash-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>" data-dismissible-flash>
						<strong class="flash__label"><?= e($flashLabels[$type]) ?></strong>
						<span class="flash__message"><?= e($flash['message']) ?></span>
						<button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
					</div>
				<?php } ?>
			</div>
		<?php } ?>

		<main class="page-container page-main">
			<?php $app->render($contentView, $contentData ?? []); ?>
		</main>

		<footer class="site-footer">
			<div class="page-container">
				<p>&copy; <?= date('Y') ?> Bibliothèque</p>
			</div>
		</footer>
	</div>
	<script src="/js/form-submit.js" defer nonce="<?= e((string)$app->get('csp_nonce')) ?>"></script>
</body>
</html>
