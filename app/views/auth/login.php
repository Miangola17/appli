<?php
use app\core\Flash;
?>

<div class="page-header">
    <div class="page-header__title">
        <h1>Connexion</h1>
    </div>
</div>

<div class="page-content">
    <div class="card">
        <div class="card__body">
            <?php if (isset($_GET['logout']) && $_GET['logout'] === '1'): ?>
                <div class="flash flash-success" role="status" data-dismissible-flash>
                    <strong class="flash__label">Succès :</strong>
                    <span class="flash__message">Vous avez été déconnecté.</span>
                    <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
                </div>
            <?php endif; ?>

            <?php if (Flash::has('error')): ?>
                <div class="flash flash-error" role="alert" data-dismissible-flash>
                    <strong class="flash__label">Erreur :</strong>
                    <span class="flash__message"><?= e(Flash::get('error')) ?></span>
                    <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
                </div>
            <?php endif; ?>

            <?php if (Flash::has('success')): ?>
                <div class="flash flash-success" role="status" data-dismissible-flash>
                    <strong class="flash__label">Succès :</strong>
                    <span class="flash__message"><?= e(Flash::get('success')) ?></span>
                    <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
                </div>
            <?php endif; ?>

            <form method="POST" action="/connexion" data-disable-on-submit data-loading-text="Connexion...">
                <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">

                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-input" required>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Se connecter</button>
                </div>
            </form>

            <p style="margin-top: 1rem;">Pas encore inscrit ? <a href="/inscription">Créer un compte</a></p>
        </div>
    </div>
</div>
