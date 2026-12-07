<?php
use app\core\Flash;

// Nettoyer la session si l'utilisateur n'est pas connecte
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user'])) {
    $_SESSION = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Bibliotheque</title>
</head>
<body>
    <h1>Connexion</h1>

    <?php if (isset($_GET['logout']) && $_GET['logout'] === '1'): ?>
        <div style="color: green;">
            Vous avez ete deconnecte.
        </div>
    <?php endif; ?>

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
    
    <form method="POST" action="/connexion">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">
        
        <div>
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>
        </div>
        
        <div>
            <label for="password">Mot de passe :</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <button type="submit">Se connecter</button>
    </form>
    
    <p>Pas encore inscrit ? <a href="/inscription">Creer un compte</a></p>
</body>
</html>
