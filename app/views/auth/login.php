<div class="auth">
    <div class="auth__card card">
        <h1><?= tr('Connexion') ?></h1>
        <p class="muted">Accédez à votre espace de travail.</p>
        <form method="post" action="/connexion" class="form" data-submit-once novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus<?= field_attrs('email') ?>>
                <?= field_message('email') ?>
            </div>
            <div class="field">
                <div class="field__row"><label for="password">Mot de passe</label><a class="small" href="/mot-de-passe-oublie">Mot de passe oublié ?</a></div>
                <input type="password" id="password" name="password" autocomplete="current-password" required<?= field_attrs('password') ?>>
                <?= field_message('password') ?>
            </div>
            <button type="submit" class="btn btn--primary btn--block" data-loading-text="<?= e(tr('Connexion…')) ?>"><?= tr('Se connecter') ?></button>
        </form>
        <p class="auth__alt">Pas encore de compte ? <a href="/inscription"><?= tr('Créer un compte') ?></a></p>
    </div>
</div>
