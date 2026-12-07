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
        <div class="alert alert-error">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>
    
    <?php if (Flash::has('success')): ?>
        <div class="alert alert-success">
            <?= e(Flash::get('success')) ?>
        </div>
    <?php endif; ?>
    
    <p>Entrez votre adresse email pour recevoir un lien de reinitialisation.</p>
    
    <form method="POST" action="/mot-de-passe-oublie">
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
</body>
</html>
