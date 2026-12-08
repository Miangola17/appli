<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorie - Bibliotheque</title>
</head>
<body>
    <h1>Categorie</h1>

    <p><a href="/categories">Retour a la liste</a></p>

    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>

    <h2>Informations</h2>
    <p><strong>Nom :</strong> <?= e($categorie['nom'] ?? '') ?></p>
    <p><strong>Description :</strong> <?= e($categorie['description'] ?? '') ?></p>

    <h2>Livres dans cette categorie</h2>
    <?php if (empty($livres ?? [])): ?>
        <p>Aucun livre dans cette categorie.</p>
    <?php else: ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Auteur</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($livres as $livre): ?>
                    <tr>
                        <td><?= e($livre['titre'] ?? '') ?></td>
                        <td><?= e($livre['auteur'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p>
        <a href="/categories/<?= e($categorie['id']) ?>/modifier">Modifier</a>
        <form action="/categories/<?= e($categorie['id']) ?>/supprimer" method="POST" style="display: inline;">
            <input type="hidden" name="_csrf_token" value="<?= Csrf::get() ?>">
            <button type="submit" onclick="return confirm('Etes-vous sur de vouloir supprimer cette categorie ?')">Supprimer</button>
        </form>
    </p>
</body>
</html>
