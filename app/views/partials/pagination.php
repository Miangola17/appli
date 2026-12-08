<?php

/**
 * Partial de pagination
 * 
 * Variables attendues :
 * - int $currentPage : page actuelle (1-based)
 * - int $totalPages : nombre total de pages
 * - string $baseUrl : URL de base (sans paramètre page)
 * - array $queryParams : paramètres GET supplémentaires à conserver (optionnel)
 */

$currentPage = $currentPage ?? 1;
$totalPages = $totalPages ?? 1;
$baseUrl = $baseUrl ?? $_SERVER['REQUEST_URI'] ?? '/';
$queryParams = $queryParams ?? $_GET ?? [];

// Construire l'URL avec les paramètres
function buildPageUrl(string $baseUrl, int $page, array $queryParams): string {
    $params = $queryParams;
    $params['page'] = $page;
    
    // Supprimer les paramètres vides
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    
    if (empty($params)) {
        return $baseUrl;
    }
    
    return $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . http_build_query($params);
}

if ($totalPages <= 1) {
    return;
}
?>

<nav aria-label="Pagination">
    <ul>
        <!-- Lien première page -->
        <?php if ($currentPage > 1): ?>
            <li>
                <a href="<?= e(buildPageUrl($baseUrl, 1, $queryParams)) ?>" aria-label="Première page">
                    &laquo;&laquo;
                </a>
            </li>
        <?php else: ?>
            <li>
                <span aria-hidden="true">&laquo;&laquo;</span>
            </li>
        <?php endif; ?>

        <!-- Lien page précédente -->
        <?php if ($currentPage > 1): ?>
            <li>
                <a href="<?= e(buildPageUrl($baseUrl, $currentPage - 1, $queryParams)) ?>" aria-label="Page précédente">
                    &laquo;
                </a>
            </li>
        <?php else: ?>
            <li>
                <span aria-hidden="true">&laquo;</span>
            </li>
        <?php endif; ?>

        <!-- Pages autour de la page actuelle -->
        <?php
        $start = max(1, $currentPage - 2);
        $end = min($totalPages, $currentPage + 2);

        if ($start > 1): ?>
            <li>
                <a href="<?= e(buildPageUrl($baseUrl, 1, $queryParams)) ?>">1</a>
            </li>
            <?php if ($start > 2): ?>
                <li>
                    <span>&hellip;</span>
                </li>
            <?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start; $i <= $end; $i++): ?>
            <?php if ($i === $currentPage): ?>
                <li>
                    <span aria-current="page"><?= e($i) ?></span>
                </li>
            <?php else: ?>
                <li>
                    <a href="<?= e(buildPageUrl($baseUrl, $i, $queryParams)) ?>"><?= e($i) ?></a>
                </li>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages - 1): ?>
                <li>
                    <span>&hellip;</span>
                </li>
            <?php endif; ?>
            <li>
                <a href="<?= e(buildPageUrl($baseUrl, $totalPages, $queryParams)) ?>"><?= e($totalPages) ?></a>
            </li>
        <?php endif; ?>

        <!-- Lien page suivante -->
        <?php if ($currentPage < $totalPages): ?>
            <li>
                <a href="<?= e(buildPageUrl($baseUrl, $currentPage + 1, $queryParams)) ?>" aria-label="Page suivante">
                    &raquo;
                </a>
            </li>
        <?php else: ?>
            <li>
                <span aria-hidden="true">&raquo;</span>
            </li>
        <?php endif; ?>

        <!-- Lien dernière page -->
        <?php if ($currentPage < $totalPages): ?>
            <li>
                <a href="<?= e(buildPageUrl($baseUrl, $totalPages, $queryParams)) ?>" aria-label="Dernière page">
                    &raquo;&raquo;
                </a>
            </li>
        <?php else: ?>
            <li>
                <span aria-hidden="true">&raquo;&raquo;</span>
            </li>
        <?php endif; ?>
    </ul>

    <p>Page <?= e($currentPage) ?> sur <?= e($totalPages) ?></p>
</nav>
