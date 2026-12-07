<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs - Administration</title>
</head>
<body>
    <h1>Gestion des utilisateurs</h1>
    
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
    
    <p>Total: <?= $total ?> utilisateurs</p>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Actif</th>
                <th>Verifiée</th>
                <th>Créé le</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= e($user['id']) ?></td>
                    <td><?= e($user['nom']) ?></td>
                    <td><?= e($user['email']) ?></td>
                    <td><?= e($user['role']) ?></td>
                    <td><?= $user['actif'] ? 'Oui' : 'Non' ?></td>
                    <td><?= $user['email_verifie'] ? 'Oui' : 'Non' ?></td>
                    <td><?= e($user['created_at']) ?></td>
                    <td>
                        <?php if ($user['id'] !== $currentUserId): ?>
                            <a href="/admin/utilisateurs/<?= $user['id'] ?>/role">Modifier rôle</a>
                            <a href="/admin/utilisateurs/<?= $user['id'] ?>/toggle-active">
                                <?= $user['actif'] ? 'Désactiver' : 'Activer' ?>
                            </a>
                        <?php else: ?>
                            <em>Compte actuel</em>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="/admin/utilisateurs?page=<?= $page - 1 ?>">Précédent</a>
            <?php endif; ?>
            
            <span>Page <?= $page ?> sur <?= $totalPages ?></span>
            
            <?php if ($page < $totalPages): ?>
                <a href="/admin/utilisateurs?page=<?= $page + 1 ?>">Suivant</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <p><a href="/">Retour à l'accueil</a></p>
</body>
</html>
