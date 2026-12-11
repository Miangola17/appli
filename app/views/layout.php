<?php
/**
 * Layout commun : menu selon le role, messages flash, fil d'Ariane, contenu.
 *
 * @var string $title
 * @var string $contentView
 * @var array $contentData
 * @var array $flashMessages
 * @var array $breadcrumb liste de [libelle, url|null]
 */

use app\core\Auth;

$user = Auth::user();
$appName = Flight::get('app.config')['app']['name'] ?? 'Bibliothèque';
$currentPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
$theme = $user['prefs']['theme'] ?? 'clair';
$language = $user['prefs']['language'] ?? 'fr';

// Menu filtre selon le role + element actif (le prefixe le plus long gagne)
$sections = [];
$activeUrl = null;
if ($user) {
    foreach (require __DIR__ . '/../config/menu.php' as $section) {
        $items = array_values(array_filter($section['items'], fn ($i) => Auth::atLeast($i['role'])));
        if ($items) {
            $sections[] = ['section' => $section['section'], 'items' => $items];
        }
        foreach ($items as $item) {
            $match = !empty($item['exact'])
                ? $currentPath === $item['url']
                : ($currentPath === $item['url'] || str_starts_with($currentPath, $item['url'] . '/'));
            if ($match && ($activeUrl === null || strlen($item['url']) > strlen($activeUrl))) {
                $activeUrl = $item['url'];
            }
        }
    }
}
$flashIcons = ['success' => '✓', 'error' => '✕', 'warning' => '!', 'info' => 'i'];
$flashLabels = ['success' => 'Succès', 'error' => 'Erreur', 'warning' => 'Attention', 'info' => 'Information'];
?>
<!DOCTYPE html>
<html lang="<?= e($language) ?>" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ? tr($title) . ' · ' . tr($appName) : tr($appName)) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css?v=3">
    <script src="/assets/js/app.js?v=3" defer></script>
</head>
<body class="<?= $user ? 'is-auth' : 'is-guest' ?>">
<a class="skip-link" href="#contenu"><?= tr('Aller au contenu') ?></a>

<?php if ($user): ?>
<div class="app">
    <aside class="sidebar" id="menu" aria-label="Menu principal">
        <a class="brand" href="<?= e(Auth::homeUrl()) ?>">
            <span class="brand__mark" aria-hidden="true">B</span>
            <span class="brand__text"><strong><?= e(tr($appName)) ?></strong><small><?= tr('Espace du personnel') ?></small></span>
        </a>
        <nav class="nav">
            <?php foreach ($sections as $section): ?>
                <p class="nav__section"><?= e(tr($section['section'])) ?></p>
                <ul>
                    <?php foreach ($section['items'] as $item): $active = $item['url'] === $activeUrl; ?>
                        <li>
                            <a class="nav__link<?= $active ? ' is-active' : '' ?>" href="<?= e($item['url']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                                <span class="nav__icon" aria-hidden="true"><?= e($item['icon']) ?></span><?= e(tr($item['label'])) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar__user">
            <a class="user-chip<?= $currentPath === '/profil' ? ' is-active' : '' ?>" href="/profil" title="<?= e(tr('Profil et paramètres')) ?>">
                <span class="user-chip__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['nom'], 0, 1))) ?></span>
                <span class="user-chip__text"><strong><?= e($user['nom']) ?></strong><small><?= e(tr(role_label($user['role']))) ?></small></span>
            </a>
            <form method="post" action="/deconnexion">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--block"><?= tr('Se déconnecter') ?></button>
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" class="topbar__menu btn btn--ghost" data-toggle-menu aria-controls="menu" aria-expanded="false">☰ <?= tr('Menu') ?></button>
            <?php if ($breadcrumb): ?>
                <nav class="breadcrumb" aria-label="<?= e(tr('Fil d\'Ariane')) ?>">
                    <ol>
                        <li><a href="<?= e(Auth::homeUrl()) ?>"><?= tr('Accueil') ?></a></li>
                        <?php foreach ($breadcrumb as [$label, $url]): ?>
                            <li><?php if ($url): ?><a href="<?= e($url) ?>"><?= e(tr($label)) ?></a><?php else: ?><span aria-current="page"><?= e(tr($label)) ?></span><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>
        </header>
<?php else: ?>
<div class="guest">
    <header class="guest__header">
        <a class="brand brand--dark" href="/">
            <span class="brand__mark" aria-hidden="true">B</span>
            <span class="brand__text"><strong><?= e(tr($appName)) ?></strong><small><?= tr('Espace du personnel') ?></small></span>
        </a>
        <nav class="guest__nav" aria-label="<?= e(tr('Menu visiteur')) ?>">
            <a href="/connexion" class="btn btn--ghost<?= $currentPath === '/connexion' ? ' is-active' : '' ?>"><?= tr('Connexion') ?></a>
            <a href="/inscription" class="btn btn--primary"><?= tr('Créer un compte') ?></a>
        </nav>
    </header>
    <div class="main">
<?php endif; ?>

        <?php if ($flashMessages): ?>
            <div class="flashes" aria-live="polite">
                <?php foreach ($flashMessages as $flash):
                    $type = isset($flashIcons[$flash['type']]) ? $flash['type'] : 'info'; ?>
                    <div class="flash flash--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>" data-flash>
                        <span class="flash__icon" aria-hidden="true"><?= $flashIcons[$type] ?></span>
                        <p><strong><?= e(tr($flashLabels[$type])) ?> :</strong> <?= e(tr($flash['message'])) ?></p>
                        <button type="button" class="flash__close" data-close-flash aria-label="<?= e(tr('Fermer le message')) ?>">×</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <main id="contenu" class="content" tabindex="-1">
            <?php Flight::view()->render($contentView, $contentData); ?>
        </main>

        <footer class="footer">
            <p><?= e(tr($appName)) ?> · <?= tr('Application de gestion') ?> · <?= date('Y') ?></p>
        </footer>
    </div>
</div>
</body>
</html>
