<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvel emprunt - Bibliotheque</title>
</head>
<body>
    <h1>Nouvel emprunt</h1>

    <p><a href="/emprunts">Retour a la liste</a></p>

    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/emprunts">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <h2>Adherent</h2>
        <div>
            <label for="adherent_id">Adherent :</label>
            <select id="adherent_id" name="adherent_id" required>
                <option value="">Selectionner un adherent</option>
                <?php foreach ($adherents ?? [] as $adherent): ?>
                    <option value="<?= $adherent['id'] ?>">
                        <?= e($adherent['nom']) ?> <?= e($adherent['prenom']) ?> - <?= e($adherent['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <h2>Livre</h2>
        <div>
            <label for="livre_id">Livre :</label>
            <select id="livre_id" name="livre_id" required>
                <option value="">Selectionner un livre</option>
                <?php foreach ($livres ?? [] as $livre): ?>
                    <option value="<?= $livre['id'] ?>">
                        <?= e($livre['titre']) ?> - <?= e($livre['auteur']) ?> (Exemplaires: <?= $livre['exemplaires'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="date_retour_prevue">Date de retour prevue :</label>
            <input type="date" id="date_retour_prevue" name="date_retour_prevue" required>
        </div>

        <button type="submit">Creer l'emprunt</button>
        <a href="/emprunts">Annuler</a>
    </form>
</body>
</html>
