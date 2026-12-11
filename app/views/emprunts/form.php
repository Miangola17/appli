<?php
/**
 * Nouvel emprunt : un adherent + une ou plusieurs lignes (livre, quantite).
 *
 * @var array $adherents
 * @var array $livres
 * @var array $defaults
 * @var int $defaultDays
 * @var int $maxDays
 * @var int $maxLignes
 * @var string $cancelUrl
 */
$oldLivres = old('livre_id', $defaults['livres']);
$oldQuantites = old('quantite', []);
$lignes = [];
foreach ((array) $oldLivres as $i => $livreId) {
    if ($livreId !== '' && $livreId !== null) {
        $lignes[] = ['livre_id' => (string) $livreId, 'quantite' => (string) ($oldQuantites[$i] ?? 1)];
    }
}
if (!$lignes) {
    $lignes[] = ['livre_id' => '', 'quantite' => '1'];
}
$adherentId = (string) old('adherent_id', $defaults['adherent_id'] ?? '');
?>
<div class="page-head"><div><h1><?= tr('Nouvel emprunt') ?></h1><p class="page-head__sub">Choisissez l'adhérent puis ajoutez les livres empruntés.</p></div></div>

<?php if (!$livres): ?>
    <div class="flash flash--warning"><span class="flash__icon" aria-hidden="true">!</span><p><strong>Attention :</strong> aucun livre n'a d'exemplaire disponible actuellement.</p></div>
<?php endif; ?>

<form method="post" action="/emprunts" class="card form form--narrow" data-submit-once novalidate>
    <?= csrf_field() ?>
    <?= envoi_field() ?>
    <fieldset>
        <legend>1. Adhérent</legend>
        <div class="field">
            <label for="adherent_id">Adhérent <span class="req">*</span></label>
            <select id="adherent_id" name="adherent_id" required<?= field_attrs('adherent_id') ?>>
                <option value="">— Choisir un adhérent —</option>
                <?php foreach ($adherents as $a): ?>
                    <option value="<?= (int) $a['id'] ?>"<?= $adherentId === (string) $a['id'] ? ' selected' : '' ?>><?= e($a['nom'] . ' ' . $a['prenom'] . ' — ' . $a['numero_carte']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_message('adherent_id') ?>
            <p class="field__help">Nouvel inscrit ? <a href="/adherents/nouveau">Créer la fiche adhérent</a> puis revenez ici.</p>
        </div>
    </fieldset>

    <fieldset>
        <legend>2. Livres</legend>
        <?= field_message('lignes') ?>
        <div class="lines" data-lines data-max="<?= (int) $maxLignes ?>">
            <?php foreach ($lignes as $i => $ligne): ?>
                <div class="line" data-line>
                    <div class="field field--grow">
                        <label for="livre-<?= $i ?>">Livre</label>
                        <select id="livre-<?= $i ?>" name="livre_id[]">
                            <option value="">— Choisir un livre disponible —</option>
                            <?php foreach ($livres as $l): ?>
                                <option value="<?= (int) $l['id'] ?>"<?= $ligne['livre_id'] === (string) $l['id'] ? ' selected' : '' ?>><?= e($l['titre'] . ' — ' . $l['auteur'] . ' (' . $l['nb_disponibles'] . ' dispo.)') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field field--qty">
                        <label for="quantite-<?= $i ?>">Qté</label>
                        <input type="number" id="quantite-<?= $i ?>" name="quantite[]" value="<?= e($ligne['quantite']) ?>" min="1" max="5" step="1" inputmode="numeric">
                    </div>
                    <button type="button" class="btn btn--ghost btn--icon" data-remove-line aria-label="<?= e(tr('Retirer ce livre')) ?>">✕</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn--secondary btn--small" data-add-line>＋ <?= tr('Ajouter un autre livre') ?></button>
        <noscript><p class="field__help">Sans JavaScript, enregistrez un livre puis créez un second emprunt.</p></noscript>
    </fieldset>

    <fieldset>
        <legend>3. Dates</legend>
        <div class="form__grid">
            <div class="field">
                <label for="date_emprunt">Date d'emprunt <span class="req">*</span></label>
                <input type="date" id="date_emprunt" name="date_emprunt" value="<?= e(old('date_emprunt', $defaults['date_emprunt'])) ?>" max="<?= date('Y-m-d') ?>" required<?= field_attrs('date_emprunt') ?>>
                <?= field_message('date_emprunt') ?>
            </div>
            <div class="field">
                <label for="date_retour_prevue">Retour prévu <span class="req">*</span></label>
                <input type="date" id="date_retour_prevue" name="date_retour_prevue" value="<?= e(old('date_retour_prevue', $defaults['date_retour_prevue'])) ?>" required aria-describedby="retour-help"<?= field_attrs('date_retour_prevue') ?>>
                <p class="field__help" id="retour-help">Par défaut <?= (int) $defaultDays ?> jours après l'emprunt (maximum <?= (int) $maxDays ?> jours).</p>
                <?= field_message('date_retour_prevue') ?>
            </div>
        </div>
    </fieldset>

    <div class="form__actions">
        <a class="btn btn--ghost" href="<?= e($cancelUrl) ?>"><?= tr('Annuler') ?></a>
        <button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Enregistrer l\'emprunt') ?></button>
    </div>
</form>
