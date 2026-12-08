<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le livre - Bibliotheque</title>
</head>
<body>
    <h1>Modifier le livre</h1>

    <p><a href="/livres/<?= e($livre['id']) ?>">Retour</a></p>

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

    <form action="/livres/<?= e($livre['id']) ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <div>
            <label for="titre">Titre :</label>
            <input type="text" id="titre" name="titre" value="<?= e($livre['titre'] ?? '') ?>" required>
        </div>

        <div>
            <label for="auteur">Auteur :</label>
            <input type="text" id="auteur" name="auteur" value="<?= e($livre['auteur'] ?? '') ?>" required>
        </div>

        <div>
            <label for="isbn">ISBN :</label>
            <input type="text" id="isbn" name="isbn" value="<?= e($livre['isbn'] ?? '') ?>" required>
        </div>

        <div>
            <label for="categorie_id">Categorie :</label>
            <select id="categorie_id" name="categorie_id">
                <option value="">Aucune</option>
                <?php foreach ($categories ?? [] as $cat): ?>
                    <option value="<?= e($cat['id']) ?>" <?= ($livre['categorie_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= e($cat['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="exemplaires">Exemplaires :</label>
            <input type="number" id="exemplaires" name="exemplaires" value="<?= e($livre['exemplaires'] ?? '') ?>" required min="0">
        </div>

        <div>
            <label for="description">Description :</label>
            <textarea id="description" name="description"><?= e($livre['description'] ?? '') ?></textarea>
        </div>

        <button type="submit">Enregistrer</button>
        <a href="/livres/<?= e($livre['id']) ?>">Annuler</a>
    </form>
</body>
</html>
