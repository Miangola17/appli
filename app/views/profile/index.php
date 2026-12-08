<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/app.css">
    <title>Profil et parametres - Bibliotheque</title>
</head>
<body>
    <h1>Profil et parametres</h1>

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

    <form method="POST" action="/profil" data-disable-on-submit>
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

        <h2>Informations personnelles</h2>
        <div>
            <label for="nom">Nom :</label>
            <input type="text" id="nom" name="nom" value="<?= e($user['nom']) ?>" required>
        </div>

        <div>
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" value="<?= e($user['email']) ?>" required>
        </div>

        <h2>Changement de mot de passe</h2>
        <div>
            <label for="current_password">Mot de passe actuel :</label>
            <input type="password" id="current_password" name="current_password">
        </div>

        <div>
            <label for="new_password">Nouveau mot de passe :</label>
            <input type="password" id="new_password" name="new_password" minlength="8">
        </div>

        <div>
            <label for="password_confirm">Confirmer le nouveau mot de passe :</label>
            <input type="password" id="password_confirm" name="password_confirm">
        </div>

        <p><em>Le mot de passe actuel est requis pour changer l'email ou le mot de passe.</em></p>

        <h2>Preferences</h2>
        <div>
            <label for="lignes_par_page">Lignes par page :</label>
            <select id="lignes_par_page" name="lignes_par_page">
                <option value="5" <?= ($preferences['lignes_par_page'] ?? 10) === 5 ? 'selected' : '' ?>>5</option>
                <option value="10" <?= ($preferences['lignes_par_page'] ?? 10) === 10 ? 'selected' : '' ?>>10</option>
                <option value="20" <?= ($preferences['lignes_par_page'] ?? 10) === 20 ? 'selected' : '' ?>>20</option>
                <option value="50" <?= ($preferences['lignes_par_page'] ?? 10) === 50 ? 'selected' : '' ?>>50</option>
            </select>
        </div>

        <div>
            <label for="theme">Theme :</label>
            <select id="theme" name="theme">
                <option value="light" <?= ($preferences['theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Clair</option>
                <option value="dark" <?= ($preferences['theme'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Sombre</option>
            </select>
        </div>

        <div>
            <label for="langue">Langue :</label>
            <select id="langue" name="langue">
                <option value="fr" <?= ($preferences['langue'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>Francais</option>
                <option value="en" <?= ($preferences['langue'] ?? 'fr') === 'en' ? 'selected' : '' ?>>English</option>
            </select>
        </div>

        <div>
            <label>
                <input type="checkbox" name="notification_retards" value="1" <?= ($preferences['notification_retards'] ?? 0) ? 'checked' : '' ?>>
                Recevoir une alerte des retards a la connexion
            </label>
        </div>

        <button type="submit">Enregistrer les modifications</button>
    </form>
<script src="/js/form-submit.js" defer nonce="<?= e((string)Flight::app()->get('csp_nonce')) ?>"></script>
</body>
</html>
