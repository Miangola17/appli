<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/app.css">
    <title>Reinitialisation du mot de passe - Bibliotheque</title>
</head>
<body>
    <h1>Reinitialisation du mot de passe</h1>
    
    <?php if (Flash::has('error')): ?>
        <div class="flash flash-error" role="alert" data-dismissible-flash>
            <strong>Erreur :</strong> <?= e(Flash::get('error')) ?>
            <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
        </div>
    <?php endif; ?>
    
    <?php if (Flash::has('success')): ?>
        <div class="flash flash-success" role="status" data-dismissible-flash>
            <strong>Succès :</strong> <?= e(Flash::get('success')) ?>
            <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="/reinitialisation-mot-de-passe" data-disable-on-submit data-loading-text="Réinitialisation...">
        <?= Csrf::field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        
        <div class="form-group">
            <label for="password">Nouveau mot de passe :</label>
            <input type="password" id="password" name="password" required minlength="8">
            <?php if (isset($errors['password'])): ?>
                <div class="error"><?= e($errors['password']) ?></div>
            <?php endif; ?>
            <small>Minimum 8 caracteres</small>
        </div>
        
        <div class="form-group">
            <label for="password_confirm">Confirmation du mot de passe :</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
            <?php if (isset($errors['password'])): ?>
                <div class="error"><?= e($errors['password']) ?></div>
            <?php endif; ?>
        </div>
        
        <button type="submit">Reinitialiser le mot de passe</button>
    </form>
    
    <p><a href="/connexion">Retour a la connexion</a></p>
<script src="/js/form-submit.js" defer nonce="<?= e((string)Flight::app()->get('csp_nonce')) ?>"></script>
</body>
</html>
