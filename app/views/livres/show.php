<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livre - Bibliotheque</title>
</head>
<body>
    <h1>Livre</h1>

    <p><a href="/livres">Retour a la liste</a></p>

    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>

    <h2>Informations</h2>
    <p><strong>Titre :</strong> <?= e($livre['titre'] ?? '') ?></p>
    <p><strong>Auteur :</strong> <?= e($livre['auteur'] ?? '') ?></p>
    <p><strong>ISBN :</strong> <?= e($livre['isbn'] ?? '') ?></p>
    <p><strong>Exemplaires :</strong> <?= e($livre['exemplaires'] ?? '') ?></p>
    <p><strong>Categorie :</strong> <?= e($livre['categorie_nom'] ?? '') ?></p>
    <p><strong>Description :</strong> <?= e($livre['description'] ?? '') ?></p>

    <p>
        <a href="/livres/<?= e($livre['id']) ?>/modifier">Modifier</a>
        <form action="/livres/<?= e($livre['id']) ?>/supprimer" method="POST" style="display: inline;">
            <input type="hidden" name="_csrf_token" value="<?= Csrf::get() ?>">
            <button type="submit" onclick="return confirm('Etes-vous sur de vouloir supprimer ce livre ?')">Supprimer</button>
        </form>
    </p>
</body>
</html>
