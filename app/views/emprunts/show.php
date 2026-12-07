<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emprunt #<?= $emprunt['id'] ?> - Bibliotheque</title>
</head>
<body>
    <h1>Emprunt #<?= $emprunt['id'] ?></h1>
    
    <p><a href="/emprunts">Retour a la liste</a></p>
    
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
    
    <!-- Informations sur l'emprunt -->
    <h2>Informations</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <tr>
            <th>Adherent</th>
            <td><?= e($emprunt['adherent_nom']) ?> <?= e($emprunt['adherent_prenom']) ?></td>
        </tr>
        <tr>
            <th>Numero de carte</th>
            <td><?= e($emprunt['numero_carte']) ?></td>
        </tr>
        <tr>
            <th>Email</th>
            <td><?= e($emprunt['adherent_email']) ?></td>
        </tr>
        <tr>
            <th>Telephone</th>
            <td><?= e($emprunt['adherent_telephone']) ?></td>
        </tr>
        <tr>
            <th>Date d'emprunt</th>
            <td><?= $emprunt['date_emprunt'] ?></td>
        </tr>
        <tr>
            <th>Retour prevu</th>
            <td><?= $emprunt['date_retour_prevue'] ?></td>
        </tr>
        <?php if ($emprunt['date_retour_effective']): ?>
            <tr>
                <th>Retour effectif</th>
                <td><?= $emprunt['date_retour_effective'] ?></td>
            </tr>
        <?php endif; ?>
        <tr>
            <th>Statut</th>
            <td>
                <?= $emprunt['statut'] === 'en_cours' ? 'En cours' : ($emprunt['statut'] === 'rendu' ? 'Rendu' : 'Annule') ?>
                <?php if ($emprunt['en_retard']): ?> <strong>(En retard - <?= $emprunt['jours_retard'] ?> jours)</strong><?php endif; ?>
            </td>
        </tr>
        <tr>
            <th>Enregistre par</th>
            <td><?= e($emprunt['bibliothecaire_nom'] ?? '-') ?></td>
        </tr>
    </table>
    
    <!-- Livres empruntes -->
    <h2>Livres empruntes</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Titre</th>
                <th>Auteur</th>
                <th>ISBN</th>
                <th>Quantite</th>
                <th>Rendu</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= e($ligne['titre']) ?></td>
                    <td><?= e($ligne['auteur']) ?></td>
                    <td><?= e($ligne['isbn']) ?></td>
                    <td><?= $ligne['quantite'] ?></td>
                    <td><?= $ligne['rendu'] ? 'Oui' : 'Non' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Actions -->
    <?php if ($emprunt['statut'] === 'en_cours'): ?>
        <h2>Actions</h2>
        <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/retour">
            <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
            <button type="submit">Enregistrer le retour</button>
        </form>
        
        <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/annuler">
            <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
            <button type="submit" onclick="return confirm('Etes-vous sur de vouloir annuler cet emprunt ?')">Annuler l'emprunt</button>
        </form>
    <?php endif; ?>
</body>
</html>
