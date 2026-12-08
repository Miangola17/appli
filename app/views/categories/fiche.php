<div class="page-header">
    <div class="page-header__title">
        <h1><?= e($category['nom']) ?></h1>
    </div>
    <div class="page-header__actions">
        <a href="/categories" class="btn btn-secondary">Retour</a>
        <a href="/categories/<?= e($category['id']) ?>/modifier" class="btn btn-primary">Modifier</a>
        <form action="/categories/<?= e($category['id']) ?>/supprimer" method="POST" class="form-inline" data-disable-on-submit data-loading-text="Suppression..." onsubmit="return confirm('Supprimer cette catégorie ?')">
            <input type="hidden" name="_csrf_token" value="<?= e($csrf_token) ?>">
            <button type="submit" class="btn btn-danger">Supprimer</button>
        </form>
    </div>
</div>

<div class="page-content">
    <div class="card">
        <div class="card__body">
            <h2>Informations</h2>
            <p><?= nl2br(e($category['description'] ?? 'Aucune description.')) ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card__body">
            <h2>Livres de la catégorie</h2>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Auteur</th>
                            <th>ISBN</th>
                            <th>Exemplaires disponibles</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($livres)): ?>
                            <tr><td colspan="5" class="table-empty">Aucun livre actif dans cette catégorie.</td></tr>
                        <?php else: ?>
                            <?php foreach ($livres as $livre): ?>
                                <tr>
                                    <td><?= e($livre['titre']) ?></td>
                                    <td><?= e($livre['auteur']) ?></td>
                                    <td><?= e($livre['isbn']) ?></td>
                                    <td><?= e($livre['nb_disponibles']) ?> / <?= e($livre['nb_exemplaires']) ?></td>
                                    <td><a href="/livres/<?= e($livre['id']) ?>" class="btn btn-sm btn-secondary">Voir</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
