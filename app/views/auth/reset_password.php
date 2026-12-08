<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reinitialisation du mot de passe - Bibliotheque</title>
</head>
<body>
    <h1>Reinitialisation du mot de passe</h1>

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

    <form method="POST" action="/reinitialiser-mot-de-passe/<?= e($token) ?>">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <div>
            <label for="password">Nouveau mot de passe :</label>
            <input type="password" id="password" name="password" required minlength="8">
            <small>Minimum 8 caracteres</small>
        </div>

        <div>
            <label for="password_confirm">Confirmation du mot de passe :</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>

        <button type="submit">Reinitialiser le mot de passe</button>
    </form>

    <p><a href="/connexion">Retour a la connexion</a></p>
</body>
</html>
