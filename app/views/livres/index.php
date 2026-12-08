<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livres - Bibliotheque</title>
</head>
<body>
    <h1>Livres</h1>

    <p><a href="/livres/nouveau">Nouveau livre</a></p>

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

    <form action="/livres" method="GET">
        <div>
            <label for="search">Recherche :</label>
            <input type="text" id="search" name="search" value="<?= e($search ?? '') ?>">
        </div>
        <div>
            <label for="categorie">Categorie :</label>
            <select id="categorie" name="categorie">
                <option value="">Toutes</option>
                <?php foreach ($categories ?? [] as $cat): ?>
                    <option value="<?= e($cat['id']) ?>" <?= ($categorie ?? '') == $cat['id'] ? 'selected' : '' ?>><?= e($cat['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Filtrer</button>
        <a href="/livres">Reinitialiser</a>
    </form>

    <?php if (empty($livres ?? [])): ?>
        <p>Aucun livre trouve.</p>
    <?php else: ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Auteur</th>
                    <th>ISBN</th>
                    <th>Exemplaires</th>
                    <th>Categorie</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($livres as $livre): ?>
                    <tr>
                        <td><?= e($livre['titre'] ?? '') ?></td>
                        <td><?= e($livre['auteur'] ?? '') ?></td>
                        <td><?= e($livre['isbn'] ?? '') ?></td>
                        <td><?= e($livre['exemplaires'] ?? '') ?></td>
                        <td><?= e($livre['categorie_nom'] ?? '') ?></td>
                        <td>
                            <a href="/livres/<?= e($livre['id']) ?>">Voir</a>
                            <a href="/livres/<?= e($livre['id']) ?>/modifier">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <p>
                Page <?= $page ?> sur <?= $totalPages ?>
                <?php if ($page > 1): ?>
                    <a href="/livres?page=<?= $page - 1 ?>&search=<?= e($search ?? '') ?>&categorie=<?= e($categorie ?? '') ?>">Precedent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="/livres?page=<?= $page + 1 ?>&search=<?= e($search ?? '') ?>&categorie=<?= e($categorie ?? '') ?>">Suivant</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
