<?php
$queryParams = $queryParams ?? [];
$sortUrl = static function (string $column) use ($queryParams, $sort, $direction): string {
    $params = $queryParams;
    $params['sort'] = $column;
    $params['direction'] = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    unset($params['page']);
    return '/livres?' . http_build_query(array_filter($params, static fn($value) => $value !== null && $value !== ''));
};
$pageUrl = static function (int $page) use ($queryParams): string {
    $params = array_filter($queryParams, static fn($value) => $value !== null && $value !== '');
    $params['page'] = $page;
    return '/livres?' . http_build_query($params);
};
?>

<div class="page-header">
    <div class="page-header__title">
        <h1>Livres</h1>
    </div>
    <div class="page-header__actions">
        <a href="/livres/nouveau" class="btn btn-primary">Nouveau livre</a>
    </div>
</div>

<div class="page-content">
    <div class="filters">
        <form action="/livres" method="GET" class="filters-form">
            <div class="filters-form__group">
                <label for="search" class="filters-form__label">Recherche</label>
                <input type="search" id="search" name="search" class="filters-form__input" value="<?= e($search) ?>" placeholder="Titre, auteur ou ISBN">
            </div>
            <div class="filters-form__group">
                <label for="categorie_id" class="filters-form__label">Catégorie</label>
                <select id="categorie_id" name="categorie_id" class="filters-form__select">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['id']) ?>" <?= (string)$categorieId === (string)$category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filters-form__group">
                <label for="disponible" class="filters-form__label">Disponibilité</label>
                <select id="disponible" name="disponible" class="filters-form__select">
                    <option value="">Tous</option>
                    <option value="1" <?= $disponible === '1' ? 'selected' : '' ?>>Disponibles</option>
                    <option value="0" <?= $disponible === '0' ? 'selected' : '' ?>>Indisponibles</option>
                </select>
            </div>
            <div class="filters-form__actions">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="/livres" class="btn btn-secondary">Réinitialiser</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th><a href="<?= e($sortUrl('titre')) ?>">Titre<?= $sort === 'titre' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th><a href="<?= e($sortUrl('auteur')) ?>">Auteur<?= $sort === 'auteur' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th><a href="<?= e($sortUrl('isbn')) ?>">ISBN<?= $sort === 'isbn' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th><a href="<?= e($sortUrl('categorie')) ?>">Catégorie<?= $sort === 'categorie' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th>Disponibles</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($livres)): ?>
                    <tr><td colspan="6" class="table-empty">Aucun livre trouvé.</td></tr>
                <?php else: ?>
                    <?php foreach ($livres as $livre): ?>
                        <tr>
                            <td><?= e($livre['titre']) ?></td>
                            <td><?= e($livre['auteur']) ?></td>
                            <td><?= e($livre['isbn']) ?></td>
                            <td><?= e($livre['categorie_nom'] ?? 'Sans catégorie') ?></td>
                            <td><?= e($livre['nb_disponibles']) ?> / <?= e($livre['nb_exemplaires']) ?></td>
                            <td>
                                <a href="/livres/<?= e($livre['id']) ?>" class="btn btn-sm btn-secondary">Voir</a>
                                <a href="/livres/<?= e($livre['id']) ?>/modifier" class="btn btn-sm btn-primary">Modifier</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a class="btn btn-secondary" href="<?= e($pageUrl($page - 1)) ?>">Précédent</a>
            <?php endif; ?>
            <span>Page <?= e($page) ?> sur <?= e($totalPages) ?> (<?= e($total) ?> livres)</span>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-secondary" href="<?= e($pageUrl($page + 1)) ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
