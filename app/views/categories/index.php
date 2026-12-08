<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Bibliotheque</title>
</head>
<body>
    <h1>Categories</h1>

    <p><a href="/categories/nouveau">Nouvelle categorie</a></p>

    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (Flash::has('success')): ?>
        <div style="color: green;">
            <?= e(Flash::get('success')) ?>
        </div>
    <?php endif; ?>

    <form action="/categories" method="GET">
        <div>
            <label for="search">Recherche :</label>
            <input type="text" id="search" name="search" value="<?= e($search ?? '') ?>">
        </div>
        <button type="submit">Filtrer</button>
        <a href="/categories">Reinitialiser</a>
    </form>

    <?php if (empty($categories ?? [])): ?>
        <p>Aucune categorie trouvee.</p>
    <?php else: ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $categorie): ?>
                    <tr>
                        <td><?= e($categorie['nom'] ?? '') ?></td>
                        <td><?= e($categorie['description'] ?? '') ?></td>
                        <td>
                            <a href="/categories/<?= e($categorie['id']) ?>">Voir</a>
                            <a href="/categories/<?= e($categorie['id']) ?>/modifier">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <p>
                Page <?= $page ?> sur <?= $totalPages ?>
                <?php if ($page > 1): ?>
                    <a href="/categories?page=<?= $page - 1 ?>&search=<?= e($search ?? '') ?>">Precedent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="/categories?page=<?= $page + 1 ?>&search=<?= e($search ?? '') ?>">Suivant</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
