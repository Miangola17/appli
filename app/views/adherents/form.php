<?php
/**
 * Formulaire commun creation / modification.
 *
 * @var array $adherent
 * @var string $action
 * @var string $cancelUrl
 * @var string $title
 */
$v = fn (string $k) => old($k, $adherent[$k] ?? '');
?>
<div class="page-head"><div><h1><?= e(tr($title)) ?></h1><p class="page-head__sub">Les champs marqués <span class="req">*</span> sont obligatoires.</p></div></div>

<form method="post" action="<?= e($action) ?>" class="card form form--narrow" data-submit-once novalidate>
    <?= csrf_field() ?>
    <?= envoi_field() ?>
    <fieldset>
        <legend>Identité</legend>
        <div class="form__grid">
            <div class="field">
                <label for="nom">Nom <span class="req">*</span></label>
                <input type="text" id="nom" name="nom" value="<?= e($v('nom')) ?>" maxlength="100" required autocomplete="family-name"<?= field_attrs('nom') ?>>
                <?= field_message('nom') ?>
            </div>
            <div class="field">
                <label for="prenom">Prénom <span class="req">*</span></label>
                <input type="text" id="prenom" name="prenom" value="<?= e($v('prenom')) ?>" maxlength="100" required autocomplete="given-name"<?= field_attrs('prenom') ?>>
                <?= field_message('prenom') ?>
            </div>
            <div class="field">
                <label for="numero_carte">N° de carte <span class="req">*</span></label>
                <input type="text" id="numero_carte" name="numero_carte" value="<?= e($v('numero_carte')) ?>" maxlength="20" required pattern="[A-Z0-9\-]{3,20}" class="mono" aria-describedby="carte-help"<?= field_attrs('numero_carte') ?>>
                <p class="field__help" id="carte-help">Proposé automatiquement. Majuscules, chiffres et tirets.</p>
                <?= field_message('numero_carte') ?>
            </div>
            <div class="field">
                <label for="date_inscription">Date d'inscription <span class="req">*</span></label>
                <input type="date" id="date_inscription" name="date_inscription" value="<?= e($v('date_inscription') ? substr($v('date_inscription'), 0, 10) : '') ?>" max="<?= date('Y-m-d') ?>" required<?= field_attrs('date_inscription') ?>>
                <?= field_message('date_inscription') ?>
            </div>
        </div>
    </fieldset>
    <fieldset>
        <legend>Coordonnées</legend>
        <div class="form__grid">
            <div class="field">
                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" value="<?= e($v('telephone')) ?>" maxlength="20" autocomplete="tel" inputmode="tel"<?= field_attrs('telephone') ?>>
                <?= field_message('telephone') ?>
            </div>
            <div class="field">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="<?= e($v('email')) ?>" maxlength="190" autocomplete="email"<?= field_attrs('email') ?>>
                <?= field_message('email') ?>
            </div>
            <div class="field field--full">
                <label for="adresse">Adresse</label>
                <textarea id="adresse" name="adresse" rows="2" maxlength="255" autocomplete="street-address"<?= field_attrs('adresse') ?>><?= e($v('adresse')) ?></textarea>
                <?= field_message('adresse') ?>
            </div>
        </div>
    </fieldset>
    <div class="form__actions">
        <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>"><?= tr('Annuler') ?></a>
        <button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Enregistrer') ?></button>
    </div>
</form>
