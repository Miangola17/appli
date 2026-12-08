<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/app.css">
    <title>Mot de passe oublie - Bibliotheque</title>
</head>
<body>
    <h1>Mot de passe oublie</h1>
    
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
    
    <p>Entrez votre adresse email pour recevoir un lien de reinitialisation.</p>
    
    <form method="POST" action="/mot-de-passe-oublie" data-disable-on-submit data-loading-text="Envoi...">
        <?= Csrf::field() ?>
        
        <div class="form-group">
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required>
            <?php if (isset($errors['email'])): ?>
                <div class="error"><?= e($errors['email']) ?></div>
            <?php endif; ?>
        </div>
        
        <button type="submit">Envoyer le lien</button>
    </form>
    
    <p><a href="/connexion">Retour a la connexion</a></p>
<script src="/js/form-submit.js" defer nonce="<?= e((string)Flight::app()->get('csp_nonce')) ?>"></script>
</body>
</html>
