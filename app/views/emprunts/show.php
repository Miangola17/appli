<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emprunt - Bibliotheque</title>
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

    <h2>Informations</h2>
    <p><strong>Adherent :</strong> <?= e($emprunt['adherent_nom']) ?> <?= e($emprunt['adherent_prenom']) ?></p>
    <p><strong>Livre :</strong> <?= e($emprunt['livre_titre']) ?></p>
    <p><strong>Date d'emprunt :</strong> <?= $emprunt['date_emprunt'] ?></p>
    <p><strong>Retour prevu :</strong> <?= $emprunt['date_retour_prevue'] ?></p>
    <?php if ($emprunt['date_retour']): ?>
        <p><strong>Date de retour :</strong> <?= $emprunt['date_retour'] ?></p>
    <?php endif; ?>
    <p><strong>Statut :</strong> <?= $emprunt['date_retour'] ? 'Rendu' : 'En cours' ?></p>

    <?php if (!$emprunt['date_retour']): ?>
        <p>
            <form action="/emprunts/<?= $emprunt['id'] ?>/retour" method="POST" style="display: inline;">
                <input type="hidden" name="_csrf_token" value="<?= Csrf::get() ?>">
                <button type="submit">Retourner</button>
            </form>
            <form action="/emprunts/<?= $emprunt['id'] ?>/annuler" method="POST" style="display: inline;">
                <input type="hidden" name="_csrf_token" value="<?= Csrf::get() ?>">
                <button type="submit" onclick="return confirm('Etes-vous sur de vouloir annuler cet emprunt ?')">Annuler</button>
            </form>
        </p>
    <?php endif; ?>
</body>
</html>
