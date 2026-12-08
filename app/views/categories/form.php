<?php
$formData = $formData ?? [];
$errors = $errors ?? [];
$isEdit = $isEdit ?? false;
$action = $isEdit ? '/categories/' . (int)$categoryId : '/categories';
?>

<div class="page-header">
    <div class="page-header__title">
        <h1><?= $isEdit ? 'Modifier une catégorie' : 'Nouvelle catégorie' ?></h1>
    </div>
    <div class="page-header__actions">
        <a href="<?= $isEdit ? '/categories/' . (int)$categoryId : '/categories' ?>" class="btn btn-secondary">Annuler</a>
    </div>
</div>

<div class="page-content">
    <?php if (!empty($errors)): ?>
        <div class="flash flash-error" role="alert">
            <strong class="flash__label">Erreur :</strong>
            <div class="flash__message">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card__body">
            <form action="<?= e($action) ?>" method="POST" data-disable-on-submit>
                <input type="hidden" name="_csrf_token" value="<?= e($csrf_token) ?>">

                <div class="form-group">
                    <label for="nom" class="form-label">Nom <span class="required">*</span></label>
                    <input type="text" id="nom" name="nom" class="form-input" maxlength="100" required value="<?= e($formData['nom'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" class="form-textarea" maxlength="1000" rows="4"><?= e($formData['description'] ?? '') ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Créer la catégorie' ?></button>
                    <a href="/categories" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
