<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/app.css">
    <title>Corbeille - Bibliotheque</title>
</head>
<body>
    <h1>Corbeille</h1>

    <p><a href="/emprunts">Retour aux emprunts</a></p>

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

    <form method="GET" action="/corbeille">
        <div>
            <label for="type">Filtrer par type :</label>
            <select id="type" name="type">
                <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>Tous</option>
                <option value="adherents" <?= $type === 'adherents' ? 'selected' : '' ?>>Adherents</option>
                <option value="livres" <?= $type === 'livres' ? 'selected' : '' ?>>Livres</option>
                <option value="categories" <?= $type === 'categories' ? 'selected' : '' ?>>Categories</option>
                <option value="emprunts" <?= $type === 'emprunts' ? 'selected' : '' ?>>Emprunts</option>
            </select>
            <button type="submit">Filtrer</button>
            <a href="/corbeille">Reinitialiser</a>
        </div>
    </form>

    <?php if (empty($items)): ?>
        <p>La corbeille est vide.</p>
    <?php else: ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Element</th>
                    <th>Date de suppression</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['type']) ?></td>
                        <td><?= e($item['display_name']) ?></td>
                        <td><?= $item['deleted_at'] ?></td>
                        <td>
                            <form method="POST" action="/corbeille/restaurer" style="display:inline;" data-disable-on-submit data-loading-text="Restauration...">
                                <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">
                                <input type="hidden" name="type" value="<?= e($item['type']) ?>">
                                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                <button type="submit">Restaurer</button>
                            </form>
                            <form method="POST" action="/corbeille/supprimer" style="display:inline;" data-disable-on-submit data-loading-text="Suppression..." onsubmit="return confirm('Etes-vous sur de vouloir supprimer definitivement cet element ? Cette action est irreversible.');">
                                <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">
                                <input type="hidden" name="type" value="<?= e($item['type']) ?>">
                                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                <button type="submit">Supprimer definitivement</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <p>
                Page <?= $page ?> sur <?= $totalPages ?> (<?= $total ?> elements)
                <?php if ($page > 1): ?>
                    <a href="/corbeille?page=<?= $page - 1 ?>&type=<?= e($type) ?>">Precedent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="/corbeille?page=<?= $page + 1 ?>&type=<?= e($type) ?>">Suivant</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
<script src="/js/form-submit.js" defer nonce="<?= e((string)Flight::app()->get('csp_nonce')) ?>"></script>
</body>
</html>
