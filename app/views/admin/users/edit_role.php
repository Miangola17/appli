<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/app.css">
    <title>Modifier le rôle - Administration</title>
</head>
<body>
    <h1>Modifier le rôle de <?= e($user['nom']) ?></h1>
    
    <?php if (Flash::has('error')): ?>
        <div class="flash flash-error" role="alert" data-dismissible-flash>
            <strong>Erreur :</strong> <?= e(Flash::get('error')) ?>
            <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
        </div>
    <?php endif; ?>
    
    <p>Email: <?= e($user['email']) ?></p>
    <p>Rôle actuel: <?= e($user['role']) ?></p>
    
    <form method="POST" action="/admin/utilisateurs/<?= $user['id'] ?>/role" data-disable-on-submit>
        <?= Csrf::field() ?>
        
        <div class="form-group">
            <label for="role">Nouveau rôle :</label>
            <select id="role" name="role" required>
                <option value="utilisateur" <?= $user['role'] === 'utilisateur' ? 'selected' : '' ?>>Utilisateur</option>
                <option value="gestionnaire" <?= $user['role'] === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                <option value="administrateur" <?= $user['role'] === 'administrateur' ? 'selected' : '' ?>>Administrateur</option>
            </select>
        </div>
        
        <button type="submit">Enregistrer</button>
        <a href="/admin/utilisateurs">Annuler</a>
    </form>
<script src="/js/form-submit.js" defer nonce="<?= e((string)Flight::app()->get('csp_nonce')) ?>"></script>
</body>
</html>
