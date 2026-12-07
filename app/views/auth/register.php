<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Bibliotheque</title>
</head>
<body>
    <h1>Inscription</h1>
    
    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="/inscription">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">
        
        <div>
            <label for="nom">Nom :</label>
            <input type="text" id="nom" name="nom" required>
        </div>
        
        <div>
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>
        </div>
        
        <div>
            <label for="password">Mot de passe :</label>
            <input type="password" id="password" name="password" required minlength="8">
            <small>Minimum 8 caracteres</small>
        </div>
        
        <div>
            <label for="password_confirm">Confirmation du mot de passe :</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
        
        <button type="submit">S'inscrire</button>
    </form>
    
    <p>Deja inscrit ? <a href="/connexion">Connectez-vous</a></p>
</body>
</html>
