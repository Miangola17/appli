<?php
$formData = $formData ?? [];
$errors = $errors ?? [];
$isEdit = $isEdit ?? false;
$action = $isEdit ? '/livres/' . (int)$bookId : '/livres';
?>

<div class="page-header">
    <div class="page-header__title">
        <h1><?= $isEdit ? 'Modifier un livre' : 'Nouveau livre' ?></h1>
    </div>
    <div class="page-header__actions">
        <a href="<?= $isEdit ? '/livres/' . (int)$bookId : '/livres' ?>" class="btn btn-secondary">Annuler</a>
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
                    <label for="isbn" class="form-label">ISBN <span class="required">*</span></label>
                    <input type="text" id="isbn" name="isbn" class="form-input" maxlength="20" required value="<?= e($formData['isbn'] ?? '') ?>" placeholder="10 ou 13 chiffres">
                </div>

                <div class="form-group">
                    <label for="titre" class="form-label">Titre <span class="required">*</span></label>
                    <input type="text" id="titre" name="titre" class="form-input" maxlength="200" required value="<?= e($formData['titre'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="auteur" class="form-label">Auteur <span class="required">*</span></label>
                    <input type="text" id="auteur" name="auteur" class="form-input" maxlength="200" required value="<?= e($formData['auteur'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="editeur" class="form-label">Éditeur</label>
                    <input type="text" id="editeur" name="editeur" class="form-input" maxlength="150" value="<?= e($formData['editeur'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="annee" class="form-label">Année de publication</label>
                    <input type="number" id="annee" name="annee" class="form-input" min="1" max="<?= (int)date('Y') + 1 ?>" value="<?= e($formData['annee'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="categorie_id" class="form-label">Catégorie</label>
                    <select id="categorie_id" name="categorie_id" class="form-select">
                        <option value="">Sans catégorie</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category['id']) ?>" <?= (string)($formData['categorie_id'] ?? '') === (string)$category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nb_exemplaires" class="form-label">Nombre total d’exemplaires <span class="required">*</span></label>
                    <input type="number" id="nb_exemplaires" name="nb_exemplaires" class="form-input" min="0" max="1000000" required value="<?= e($formData['nb_exemplaires'] ?? '1') ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Créer le livre' ?></button>
                    <a href="/livres" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
