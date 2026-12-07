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

    <p>
        <a href="/emprunts/nouveau">Nouvel emprunt</a> |
        <a href="/profil">Profil</a> |
        <a href="/deconnexion">Deconnexion</a>
    </p>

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
    
    <!-- Recherche et filtres -->
    <form method="GET" action="/emprunts">
        <div>
            <label for="search">Recherche :</label>
            <input type="text" id="search" name="search" value="<?= e($search) ?>" placeholder="Adherent ou titre">
        </div>
        
        <div>
            <label for="statut">Statut :</label>
            <select id="statut" name="statut">
                <option value="">Tous</option>
                <option value="en_cours" <?= $statut === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="rendu" <?= $statut === 'rendu' ? 'selected' : '' ?>>Rendu</option>
                <option value="annule" <?= $statut === 'annule' ? 'selected' : '' ?>>Annule</option>
            </select>
        </div>
        
        <div>
            <label>
                <input type="checkbox" name="en_retard" value="1" <?= $en_retard === '1' ? 'checked' : '' ?>>
                En retard uniquement
            </label>
        </div>
        
        <button type="submit">Filtrer</button>
        <a href="/emprunts">Reinitialiser</a>
    </form>
    
    <!-- Liste des emprunts -->
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Adherent</th>
                <th>Livres</th>
                <th>Date emprunt</th>
                <th>Retour prevu</th>
                <th>Statut</th>
                <th>Bibliothecaire</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($emprunts as $emprunt): ?>
                <tr style="<?= $emprunt['en_retard'] ? 'background-color: #ffcccc;' : '' ?>">
                    <td><?= $emprunt['id'] ?></td>
                    <td><?= e($emprunt['adherent_nom']) ?> <?= e($emprunt['adherent_prenom']) ?></td>
                    <td><?= e($emprunt['livres']) ?></td>
                    <td><?= $emprunt['date_emprunt'] ?></td>
                    <td><?= $emprunt['date_retour_prevue'] ?></td>
                    <td>
                        <?= $emprunt['statut'] === 'en_cours' ? 'En cours' : ($emprunt['statut'] === 'rendu' ? 'Rendu' : 'Annule') ?>
                        <?php if ($emprunt['en_retard']): ?> (En retard)<?php endif; ?>
                    </td>
                    <td><?= e($emprunt['bibliothecaire_nom'] ?? '-') ?></td>
                    <td>
                        <a href="/emprunts/<?= $emprunt['id'] ?>">Voir</a>
                        <?php if ($emprunt['statut'] === 'en_cours'): ?>
                            <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/retour" style="display:inline;">
                                <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
                                <button type="submit">Retour</button>
                            </form>
                            <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/annuler" style="display:inline;">
                                <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
                                <button type="submit">Annuler</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <p>
            Page <?= $page ?> sur <?= $totalPages ?> (<?= $total ?> emprunts)
            <?php if ($page > 1): ?>
                <a href="/emprunts?page=<?= $page - 1 ?>&search=<?= e($search) ?>&statut=<?= e($statut) ?>&en_retard=<?= e($en_retard) ?>">Precedent</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a href="/emprunts?page=<?= $page + 1 ?>&search=<?= e($search) ?>&statut=<?= e($statut) ?>&en_retard=<?= e($en_retard) ?>">Suivant</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</body>
</html>
