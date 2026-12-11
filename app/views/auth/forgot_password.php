<div class="auth">
    <div class="auth__card card">
        <h1><?= tr('Mot de passe oublié') ?></h1>
        <p class="muted">Saisissez l'adresse de votre compte : nous vous enverrons un lien valable 1 heure pour choisir un nouveau mot de passe.</p>
        <form method="post" action="/mot-de-passe-oublie" class="form" data-submit-once novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required<?= field_attrs('email') ?>>
                <?= field_message('email') ?>
            </div>
            <button type="submit" class="btn btn--primary btn--block" data-loading-text="<?= e(tr('Envoi…')) ?>"><?= tr('Envoyer le lien') ?></button>
        </form>
        <p class="auth__alt"><a href="/connexion">‹ <?= tr('Retour à la connexion') ?></a></p>
    </div>
</div>
