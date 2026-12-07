<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal des actions - Bibliotheque</title>
</head>
<body>
    <h1>Journal des actions</h1>

    <p><a href="/emprunts">Retour aux emprunts</a></p>

    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>

    <form method="GET" action="/journal">
        <div>
            <label for="action">Action :</label>
            <select id="action" name="action">
                <option value="">Toutes</option>
                <option value="create" <?= $action === 'create' ? 'selected' : '' ?>>Creation</option>
                <option value="update" <?= $action === 'update' ? 'selected' : '' ?>>Modification</option>
                <option value="delete" <?= $action === 'delete' ? 'selected' : '' ?>>Suppression</option>
                <option value="login" <?= $action === 'login' ? 'selected' : '' ?>>Connexion</option>
                <option value="logout" <?= $action === 'logout' ? 'selected' : '' ?>>Deconnexion</option>
            </select>
        </div>

        <div>
            <label for="entity">Entite :</label>
            <select id="entity" name="entity">
                <option value="">Toutes</option>
                <option value="user" <?= $entity === 'user' ? 'selected' : '' ?>>Utilisateur</option>
                <option value="adherent" <?= $entity === 'adherent' ? 'selected' : '' ?>>Adherent</option>
                <option value="livre" <?= $entity === 'livre' ? 'selected' : '' ?>>Livre</option>
                <option value="categorie" <?= $entity === 'categorie' ? 'selected' : '' ?>>Categorie</option>
                <option value="emprunt" <?= $entity === 'emprunt' ? 'selected' : '' ?>>Emprunt</option>
            </select>
        </div>

        <button type="submit">Filtrer</button>
        <a href="/journal">Reinitialiser</a>
    </form>

    <?php if (empty($logs)): ?>
        <p>Aucune action enregistree.</p>
    <?php else: ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Utilisateur</th>
                    <th>Action</th>
                    <th>Entite</th>
                    <th>ID Entite</th>
                    <th>Details</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= $log['created_at'] ?></td>
                        <td><?= e($log['user_nom'] ?? '-') ?></td>
                        <td><?= e($log['action']) ?></td>
                        <td><?= e($log['entite']) ?></td>
                        <td><?= $log['entite_id'] ?? '-' ?></td>
                        <td>
                            <?php if (!empty($log['details'])): ?>
                                <pre><?= e(json_encode($log['details'], JSON_PRETTY_PRINT)) ?></pre>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= e($log['ip']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <p>
                Page <?= $page ?> sur <?= $totalPages ?> (<?= $total ?> actions)
                <?php if ($page > 1): ?>
                    <a href="/journal?page=<?= $page - 1 ?>&action=<?= e($action) ?>&entity=<?= e($entity) ?>">Precedent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="/journal?page=<?= $page + 1 ?>&action=<?= e($action) ?>&entity=<?= e($entity) ?>">Suivant</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
