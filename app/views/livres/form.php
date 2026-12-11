<?php
/**
 * @var array $livre
 * @var array $categories
 * @var string $action
 * @var string $cancelUrl
 * @var string $title
 * @var int $empruntes
 */
$v = fn (string $k) => old($k, $livre[$k] ?? '');
?>
<div class="page-head"><div><h1><?= e(tr($title)) ?></h1><p class="page-head__sub">Les champs marqués <span class="req">*</span> sont obligatoires.</p></div></div>

<?php if (!$categories): ?>
    <div class="flash flash--warning"><span class="flash__icon" aria-hidden="true">!</span><p><strong>Attention :</strong> créez d'abord une catégorie. <a href="/categories/nouveau">Nouvelle catégorie</a></p></div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="card form form--narrow" data-submit-once novalidate>
    <?= csrf_field() ?>
    <?= envoi_field() ?>
    <fieldset>
        <legend>Ouvrage</legend>
        <div class="form__grid">
            <div class="field field--full">
                <label for="titre">Titre <span class="req">*</span></label>
                <input type="text" id="titre" name="titre" value="<?= e($v('titre')) ?>" maxlength="200" required<?= field_attrs('titre') ?>>
                <?= field_message('titre') ?>
            </div>
            <div class="field">
                <label for="auteur">Auteur <span class="req">*</span></label>
                <input type="text" id="auteur" name="auteur" value="<?= e($v('auteur')) ?>" maxlength="150" required<?= field_attrs('auteur') ?>>
                <?= field_message('auteur') ?>
            </div>
            <div class="field">
                <label for="categorie_id">Catégorie <span class="req">*</span></label>
                <select id="categorie_id" name="categorie_id" required<?= field_attrs('categorie_id') ?>>
                    <option value="">— Choisir —</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= (string) $v('categorie_id') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_message('categorie_id') ?>
            </div>
        </div>
    </fieldset>
    <fieldset>
        <legend>Édition</legend>
        <div class="form__grid">
            <div class="field">
                <label for="isbn">ISBN <span class="req">*</span></label>
                <input type="text" id="isbn" name="isbn" value="<?= e($v('isbn')) ?>" maxlength="17" required inputmode="numeric" class="mono" aria-describedby="isbn-help"<?= field_attrs('isbn') ?>>
                <p class="field__help" id="isbn-help">10 ou 13 chiffres, tirets facultatifs (ex : 978-2-07-036822-8).</p>
                <?= field_message('isbn') ?>
            </div>
            <div class="field">
                <label for="editeur">Éditeur</label>
                <input type="text" id="editeur" name="editeur" value="<?= e($v('editeur')) ?>" maxlength="100"<?= field_attrs('editeur') ?>>
                <?= field_message('editeur') ?>
            </div>
            <div class="field">
                <label for="annee">Année de publication</label>
                <input type="number" id="annee" name="annee" value="<?= e($v('annee')) ?>" min="1450" max="<?= date('Y') ?>" step="1" inputmode="numeric"<?= field_attrs('annee') ?>>
                <?= field_message('annee') ?>
            </div>
            <div class="field">
                <label for="nb_exemplaires">Nombre d'exemplaires <span class="req">*</span></label>
                <input type="number" id="nb_exemplaires" name="nb_exemplaires" value="<?= e($v('nb_exemplaires')) ?>" min="<?= (int) $empruntes ?>" max="500" step="1" required inputmode="numeric" aria-describedby="ex-help"<?= field_attrs('nb_exemplaires') ?>>
                <p class="field__help" id="ex-help"><?= $empruntes > 0 ? (int) $empruntes . ' exemplaire(s) actuellement emprunté(s) : minimum ' . (int) $empruntes . '.' : 'Les disponibilités sont recalculées automatiquement.' ?></p>
                <?= field_message('nb_exemplaires') ?>
            </div>
        </div>
    </fieldset>
    <div class="form__actions">
        <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>"><?= tr('Annuler') ?></a>
        <button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Enregistrer') ?></button>
    </div>
</form>
