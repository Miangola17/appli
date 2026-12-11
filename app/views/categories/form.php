<?php
/**
 * @var array $categorie
 * @var string $action
 * @var string $cancelUrl
 * @var string $title
 */
?>
<div class="page-head"><div><h1><?= e(tr($title)) ?></h1><p class="page-head__sub">Les champs marqués <span class="req">*</span> sont obligatoires.</p></div></div>

<form method="post" action="<?= e($action) ?>" class="card form form--narrow" data-submit-once novalidate>
    <?= csrf_field() ?>
    <?= envoi_field() ?>
    <div class="field">
        <label for="nom">Nom <span class="req">*</span></label>
        <input type="text" id="nom" name="nom" value="<?= e(old('nom', $categorie['nom'] ?? '')) ?>" maxlength="80" required<?= field_attrs('nom') ?>>
        <?= field_message('nom') ?>
    </div>
    <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="500"<?= field_attrs('description') ?>><?= e(old('description', $categorie['description'] ?? '')) ?></textarea>
        <?= field_message('description') ?>
    </div>
    <div class="form__actions">
        <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>"><?= tr('Annuler') ?></a>
        <button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Enregistrer') ?></button>
    </div>
</form>
