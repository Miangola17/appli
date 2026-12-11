<?php /** @var string $token */ ?>
<div class="auth">
    <div class="auth__card card">
        <h1><?= tr('Nouveau mot de passe') ?></h1>
        <form method="post" action="/reinitialisation-mot-de-passe" class="form" data-submit-once novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="field">
                <label for="password">Nouveau mot de passe</label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required<?= field_attrs('password') ?>>
                <p class="field__help">8 caractères minimum.</p>
                <?= field_message('password') ?>
            </div>
            <div class="field">
                <label for="password_confirm">Confirmer</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required<?= field_attrs('password_confirm') ?>>
                <?= field_message('password_confirm') ?>
            </div>
            <button type="submit" class="btn btn--primary btn--block" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Enregistrer le mot de passe') ?></button>
        </form>
    </div>
</div>
