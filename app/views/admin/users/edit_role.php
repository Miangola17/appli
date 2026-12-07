<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le rôle - Administration</title>
</head>
<body>
    <h1>Modifier le rôle de <?= e($user['nom']) ?></h1>
    
    <?php if (Flash::has('error')): ?>
        <div class="alert alert-error">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>
    
    <p>Email: <?= e($user['email']) ?></p>
    <p>Rôle actuel: <?= e($user['role']) ?></p>
    
    <form method="POST" action="/admin/utilisateurs/<?= $user['id'] ?>/role">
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
</body>
</html>
