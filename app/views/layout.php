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
        elseif ($userRole === $requiredRole || $userRole === 'administrateur') {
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
	<title><?= e($title) ?> - Gestion de bibliotheque</title>
</head>
<body>
	<h1>Bibliotheque</h1>

	<nav>
		<ul>
			<?php foreach($menuItems as $item) {
				$isActive = strpos($currentUrl, $item['url']) === 0;
			?>
				<li><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></li>
			<?php } ?>
		</ul>
	</nav>

	<?php if($flashMessages) { ?>
		<?php foreach($flashMessages as $flash) {
			$type = in_array($flash['type'], [ 'success', 'error', 'warning', 'info' ], true)
				? $flash['type']
				: 'info';
			$color = $type === 'success' ? 'green' : ($type === 'error' ? 'red' : 'blue');
		?>
			<div style="color: <?= $color ?>;">
				<?= e($flash['message']) ?>
			</div>
		<?php } ?>
	<?php } ?>

	<main>
		<?php $app->render($contentView, $contentData ?? []); ?>
	</main>

	<footer>
		<p>&copy; <?= date('Y') ?> Bibliotheque</p>
	</footer>
</body>
</html>
