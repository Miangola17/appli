<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'adherent - Bibliotheque</title>
</head>
<body>
    <h1>Modifier l'adherent</h1>

    <p><a href="/adherents/<?= e($adherent['id']) ?>">Retour</a></p>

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

    <form action="/adherents/<?= e($adherent['id']) ?>" method="POST">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <div>
            <label for="nom">Nom :</label>
            <input type="text" id="nom" name="nom" value="<?= e($adherent['nom'] ?? '') ?>" required>
        </div>

        <div>
            <label for="prenom">Prenom :</label>
            <input type="text" id="prenom" name="prenom" value="<?= e($adherent['prenom'] ?? '') ?>" required>
        </div>

        <div>
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" value="<?= e($adherent['email'] ?? '') ?>" required>
        </div>

        <div>
            <label for="telephone">Telephone :</label>
            <input type="tel" id="telephone" name="telephone" value="<?= e($adherent['telephone'] ?? '') ?>" required>
        </div>

        <div>
            <label for="adresse">Adresse :</label>
            <textarea id="adresse" name="adresse"><?= e($adherent['adresse'] ?? '') ?></textarea>
        </div>

        <button type="submit">Enregistrer</button>
        <a href="/adherents/<?= e($adherent['id']) ?>">Annuler</a>
    </form>
</body>
</html>
