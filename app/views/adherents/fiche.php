<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adherent - Bibliotheque</title>
</head>
<body>
    <h1>Adherent</h1>

    <p><a href="/adherents">Retour a la liste</a></p>

    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>

    <h2>Informations</h2>
    <p><strong>Nom :</strong> <?= e($adherent['nom'] ?? '') ?></p>
    <p><strong>Prenom :</strong> <?= e($adherent['prenom'] ?? '') ?></p>
    <p><strong>Email :</strong> <?= e($adherent['email'] ?? '') ?></p>
    <p><strong>Telephone :</strong> <?= e($adherent['telephone'] ?? '') ?></p>
    <p><strong>Adresse :</strong> <?= e($adherent['adresse'] ?? '') ?></p>

    <p>
        <a href="/adherents/<?= e($adherent['id']) ?>/modifier">Modifier</a>
        <form action="/adherents/<?= e($adherent['id']) ?>/supprimer" method="POST" style="display: inline;">
            <input type="hidden" name="_csrf_token" value="<?= Csrf::get() ?>">
            <button type="submit" onclick="return confirm('Etes-vous sur de vouloir supprimer cet adherent ?')">Supprimer</button>
        </form>
    </p>
</body>
</html>
