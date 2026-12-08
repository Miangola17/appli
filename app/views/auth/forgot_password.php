<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublie - Bibliotheque</title>
</head>
<body>
    <h1>Mot de passe oublie</h1>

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

    <p>Entrez votre adresse email pour recevoir un lien de reinitialisation.</p>

    <form method="POST" action="/mot-de-passe-oublie">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <div>
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>
        </div>

        <button type="submit">Envoyer le lien</button>
    </form>

    <p><a href="/connexion">Retour a la connexion</a></p>
</body>
</html>
