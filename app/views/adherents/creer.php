<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvel adherent - Bibliotheque</title>
</head>
<body>
    <h1>Nouvel adherent</h1>

    <p><a href="/adherents">Retour a la liste</a></p>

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

    <form action="/adherents" method="POST">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <div>
            <label for="nom">Nom :</label>
            <input type="text" id="nom" name="nom" required>
        </div>

        <div>
            <label for="prenom">Prenom :</label>
            <input type="text" id="prenom" name="prenom" required>
        </div>

        <div>
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div>
            <label for="telephone">Telephone :</label>
            <input type="tel" id="telephone" name="telephone" required>
        </div>

        <div>
            <label for="adresse">Adresse :</label>
            <textarea id="adresse" name="adresse"></textarea>
        </div>

        <button type="submit">Creer</button>
        <a href="/adherents">Annuler</a>
    </form>
</body>
</html>
