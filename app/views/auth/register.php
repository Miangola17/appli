<div class="auth">
    <div class="auth__card card">
        <h1>Créer un compte</h1>
        <p class="muted">Le compte créé a le rôle <strong>Bibliothécaire</strong>. Un administrateur peut ensuite l'élever.</p>
        <form method="post" action="/inscription" class="form" data-submit-once novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" value="<?= e(old('nom')) ?>" autocomplete="name" maxlength="100" required<?= field_attrs('nom') ?>>
                <?= field_message('nom') ?>
            </div>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" maxlength="190" required<?= field_attrs('email') ?>>
                <?= field_message('email') ?>
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required aria-describedby="pwd-help"<?= field_attrs('password') ?>>
                <p class="field__help" id="pwd-help">8 caractères minimum. Une phrase de passe est plus sûre et plus facile à retenir.</p>
                <?= field_message('password') ?>
            </div>
            <div class="field">
                <label for="password_confirm">Confirmer le mot de passe</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required<?= field_attrs('password_confirm') ?>>
                <?= field_message('password_confirm') ?>
            </div>
            <button type="submit" class="btn btn--primary btn--block" data-loading-text="Création du compte…">Créer mon compte</button>
        </form>
        <p class="auth__alt">Déjà inscrit ? <a href="/connexion">Se connecter</a></p>
    </div>
</div>
