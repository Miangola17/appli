<?php

/**
 * Partial pour l'en-tête de colonne triable
 * 
 * Variables attendues :
 * - string $column : nom de la colonne dans la base de données
 * - string $label : label affiché dans l'en-tête
 * - string $currentSort : colonne actuellement triée (optionnel)
 * - string $currentDirection : direction actuelle ('asc' ou 'desc', optionnel)
 * - array $queryParams : paramètres GET supplémentaires à conserver (optionnel)
 */

$column = $column ?? '';
$label = $label ?? '';
$currentSort = $currentSort ?? $_GET['sort'] ?? null;
$currentDirection = $currentDirection ?? $_GET['direction'] ?? 'asc';
$queryParams = $queryParams ?? $_GET ?? [];

// Construire l'URL de tri
function buildSortUrl(string $column, ?string $currentSort, string $currentDirection, array $queryParams): string {
    $params = $queryParams;
    
    // Si on clique sur la même colonne, on inverse la direction
    if ($currentSort === $column) {
        $params['direction'] = $currentDirection === 'asc' ? 'desc' : 'asc';
    } else {
        $params['sort'] = $column;
        $params['direction'] = 'asc';
    }
    
    // Supprimer les paramètres vides
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    
    $baseUrl = $_SERVER['REQUEST_URI'] ?? '/';
    // Nettoyer l'URL des paramètres de tri existants
    $baseUrl = preg_replace('/[?&](sort|direction)=[^&]*/', '', $baseUrl);
    $baseUrl = str_replace(['?&', '&&'], ['?', '&'], $baseUrl);
    
    if (empty($params)) {
        return $baseUrl;
    }
    
    return $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . http_build_query($params);
}

$isSorted = $currentSort === $column;
$sortIcon = '';
if ($isSorted) {
    $sortIcon = $currentDirection === 'asc' 
        ? '<span class="sortable-header__icon sortable-header__icon--asc" aria-hidden="true">&#9650;</span>'
        : '<span class="sortable-header__icon sortable-header__icon--desc" aria-hidden="true">&#9660;</span>';
}
?>

<th class="sortable-header">
    <a href="<?= e(buildSortUrl($column, $currentSort, $currentDirection, $queryParams)) ?>" 
       class="sortable-header__link <?= $isSorted ? 'sortable-header__link--active' : '' ?>"
       aria-sort="<?= $isSorted ? ($currentDirection === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
        <?= e($label) ?>
        <?= $sortIcon ?>
    </a>
</th>
