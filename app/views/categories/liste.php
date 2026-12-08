<div class="page-header">
    <div class="page-header__title">
        <h1>Catégories</h1>
    </div>
    <div class="page-header__actions">
        <a href="/categories/nouveau" class="btn btn-primary">Nouvelle catégorie</a>
    </div>
</div>

<div class="page-content">
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th>Livres actifs</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="4" class="table-empty">Aucune catégorie enregistrée.</td></tr>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= e($category['nom']) ?></td>
                            <td><?= e($category['description'] ?? '') ?></td>
                            <td><?= e($category['livres_count']) ?></td>
                            <td>
                                <a href="/categories/<?= e($category['id']) ?>" class="btn btn-sm btn-secondary">Voir</a>
                                <a href="/categories/<?= e($category['id']) ?>/modifier" class="btn btn-sm btn-primary">Modifier</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
