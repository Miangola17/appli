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
    $menuItems = require $menuConfigFile;
}

$flashMessages = $flashMessages ?? [];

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
						<?php foreach($menuItems as $item) { ?>
							<li><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></li>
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
				?>
					<div class="flash flash-<?= e($type) ?>" role="status">
						<?= e($flash['message']) ?>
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
</body>
</html>
