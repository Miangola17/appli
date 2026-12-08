<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier la categorie - Bibliotheque</title>
</head>
<body>
    <h1>Modifier la categorie</h1>

    <p><a href="/categories/<?= e($categorie['id']) ?>">Retour</a></p>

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

    <form action="/categories/<?= e($categorie['id']) ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <div>
            <label for="nom">Nom :</label>
            <input type="text" id="nom" name="nom" value="<?= e($categorie['nom'] ?? '') ?>" required>
        </div>

        <div>
            <label for="description">Description :</label>
            <textarea id="description" name="description"><?= e($categorie['description'] ?? '') ?></textarea>
        </div>

        <button type="submit">Enregistrer</button>
        <a href="/categories/<?= e($categorie['id']) ?>">Annuler</a>
    </form>
</body>
</html>
