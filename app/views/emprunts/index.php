<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emprunts - Bibliotheque</title>
</head>
<body>
    <h1>Emprunts</h1>

    <p><a href="/emprunts/nouveau">Nouvel emprunt</a> | <a href="/profil">Profil</a> | <a href="/deconnexion">Deconnexion</a></p>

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

    <form method="GET" action="/emprunts">
        <div>
            <label for="search">Recherche :</label>
            <input type="text" id="search" name="search" value="<?= e($search ?? '') ?>">
        </div>
        <div>
            <label for="status">Statut :</label>
            <select id="status" name="status">
                <option value="">Tous</option>
                <option value="en_cours" <?= ($status ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="termine" <?= ($status ?? '') === 'termine' ? 'selected' : '' ?>>Termine</option>
            </select>
        </div>
        <div>
            <label>
                <input type="checkbox" name="overdue" value="1" <?= ($overdue ?? '') === '1' ? 'checked' : '' ?>>
                En retard uniquement
            </label>
        </div>
        <button type="submit">Filtrer</button>
        <a href="/emprunts">Reinitialiser</a>
    </form>

    <?php if (empty($emprunts ?? [])): ?>
        <p>Aucun emprunt trouve.</p>
    <?php else: ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <thead>
                <tr>
                    <th>Adherent</th>
                    <th>Livre</th>
                    <th>Date emprunt</th>
                    <th>Retour prevu</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($emprunts as $emprunt): ?>
                    <tr>
                        <td><?= e($emprunt['adherent_nom'] ?? '') ?> <?= e($emprunt['adherent_prenom'] ?? '') ?></td>
                        <td><?= e($emprunt['livre_titre'] ?? '') ?></td>
                        <td><?= e($emprunt['date_emprunt'] ?? '') ?></td>
                        <td><?= e($emprunt['date_retour_prevue'] ?? '') ?></td>
                        <td><?= $emprunt['date_retour'] ? 'Rendu' : 'En cours' ?></td>
                        <td>
                            <a href="/emprunts/<?= e($emprunt['id']) ?>">Voir</a>
                            <?php if (!$emprunt['date_retour']): ?>
                                <form action="/emprunts/<?= e($emprunt['id']) ?>/retour" method="POST" style="display: inline;">
                                    <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">
                                    <button type="submit">Retour</button>
                                </form>
                                <form action="/emprunts/<?= e($emprunt['id']) ?>/annuler" method="POST" style="display: inline;">
                                    <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">
                                    <button type="submit">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <p>
                Page <?= $page ?> sur <?= $totalPages ?>
                <?php if ($page > 1): ?>
                    <a href="/emprunts?page=<?= $page - 1 ?>&search=<?= e($search ?? '') ?>&status=<?= e($status ?? '') ?>&overdue=<?= e($overdue ?? '') ?>">Precedent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="/emprunts?page=<?= $page + 1 ?>&search=<?= e($search ?? '') ?>&status=<?= e($status ?? '') ?>&overdue=<?= e($overdue ?? '') ?>">Suivant</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
