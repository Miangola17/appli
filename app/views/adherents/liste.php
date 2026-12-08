<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adherents - Bibliotheque</title>
</head>
<body>
    <h1>Adherents</h1>

    <p><a href="/adherents/nouveau">Nouvel adherent</a></p>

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

    <form action="/adherents" method="GET">
        <div>
            <label for="search">Recherche :</label>
            <input type="text" id="search" name="search" value="<?= e($search ?? '') ?>">
        </div>
        <button type="submit">Filtrer</button>
        <a href="/adherents">Reinitialiser</a>
    </form>

    <?php if (empty($adherents ?? [])): ?>
        <p>Aucun adherent trouve.</p>
    <?php else: ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Prenom</th>
                    <th>Email</th>
                    <th>Telephone</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($adherents as $adherent): ?>
                    <tr>
                        <td><?= e($adherent['nom'] ?? '') ?></td>
                        <td><?= e($adherent['prenom'] ?? '') ?></td>
                        <td><?= e($adherent['email'] ?? '') ?></td>
                        <td><?= e($adherent['telephone'] ?? '') ?></td>
                        <td>
                            <a href="/adherents/<?= e($adherent['id']) ?>">Voir</a>
                            <a href="/adherents/<?= e($adherent['id']) ?>/modifier">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <p>
                Page <?= $page ?> sur <?= $totalPages ?>
                <?php if ($page > 1): ?>
                    <a href="/adherents?page=<?= $page - 1 ?>&search=<?= e($search ?? '') ?>">Precedent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="/adherents?page=<?= $page + 1 ?>&search=<?= e($search ?? '') ?>">Suivant</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
