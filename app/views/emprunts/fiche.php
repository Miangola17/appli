<?php
/**
 * @var array $emprunt
 * @var array $lignes
 * @var int $nbRendues
 * @var bool $canManage
 * @var array $historique
 * @var array $historiqueStatuts
 * @var string $backUrl
 */
$id = (int) $emprunt['id'];
$enCours = $emprunt['statut'] === 'en_cours';
$aRendre = array_filter($lignes, fn ($l) => (int) $l['rendu'] === 0);
// Totaux en exemplaires (somme des quantites), comme dans la liste des emprunts
$totalLivres = array_sum(array_column($lignes, 'quantite'));
$totalARendre = array_sum(array_column($aRendre, 'quantite'));
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Emprunt n° <?= $id ?></p>
        <h1><?= e($emprunt['adherent_prenom'] . ' ' . $emprunt['adherent_nom']) ?> <?= badge_emprunt($emprunt) ?></h1>
        <?php if ($emprunt['en_retard']): ?>
            <p class="page-head__sub text-danger">⚠ En retard de <?= (int) $emprunt['jours_retard'] ?> jour(s) : retour prévu le <?= date_fr($emprunt['date_retour_prevue']) ?>.</p>
        <?php endif; ?>
    </div>
    <div class="page-head__actions">
        <?php if ($canManage && $enCours && $nbRendues === 0): ?>
            <form method="post" action="/emprunts/<?= $id ?>/annuler" data-confirm="Annuler l'emprunt n° <?= $id ?> ? Les exemplaires redeviendront disponibles.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--secondary"><?= tr('Annuler l\'emprunt') ?></button>
            </form>
        <?php endif; ?>
        <?php if (can('gestionnaire') && !$enCours): ?>
            <form method="post" action="/emprunts/<?= $id ?>/supprimer" data-confirm="Mettre l'emprunt n° <?= $id ?> à la corbeille ?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger-ghost"><?= tr('Supprimer') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--2">
    <section class="card">
        <h2 class="card__title"><?= tr('Adhérent') ?></h2>
        <dl class="details">
            <dt>Nom</dt><dd><?php if (!$emprunt['adherent_supprime']): ?><a href="/adherents/<?= (int) $emprunt['adherent_id'] ?>"><?= e($emprunt['adherent_prenom'] . ' ' . $emprunt['adherent_nom']) ?></a><?php else: ?><?= e($emprunt['adherent_prenom'] . ' ' . $emprunt['adherent_nom']) ?> <span class="badge badge--muted">dans la corbeille</span><?php endif; ?></dd>
            <dt>N° de carte</dt><dd class="mono"><?= e($emprunt['numero_carte']) ?></dd>
            <dt>Téléphone</dt><dd><?= e($emprunt['adherent_telephone'] ?: '—') ?></dd>
        </dl>
    </section>
    <section class="card">
        <h2 class="card__title"><?= tr('Dates') ?></h2>
        <dl class="details">
            <dt>Emprunté le</dt><dd><?= date_fr($emprunt['date_emprunt']) ?></dd>
            <dt>Retour prévu</dt><dd><?= date_fr($emprunt['date_retour_prevue']) ?></dd>
            <dt>Rendu le</dt><dd><?= date_fr($emprunt['date_retour_effective']) ?></dd>
            <dt>Enregistré par</dt><dd><?= e($emprunt['user_nom'] ?? '—') ?></dd>
        </dl>
    </section>
</div>

<section class="card card--flush">
    <div class="card__head">
        <h2 class="card__title"><?= tr('Livres') ?> (<?= $totalLivres ?>)</h2>
        <span class="muted small"><?= $totalLivres - $totalARendre ?> rendu(s) · <?= $totalARendre ?> à rendre</span>
    </div>
    <?php $returnForm = $canManage && $enCours && $aRendre; ?>
    <?php if ($returnForm): ?>
    <form method="post" action="/emprunts/<?= $id ?>/retour" data-submit-once id="form-retour">
        <?= csrf_field() ?>
    <?php endif; ?>
        <div class="table-wrap"><table class="table">
            <thead><tr>
                <?php if ($returnForm): ?><th scope="col" class="check"><input type="checkbox" data-check-all="lignes[]" aria-label="Tout sélectionner" checked></th><?php endif; ?>
                <th scope="col">Titre</th><th scope="col">Auteur</th><th scope="col" class="num">Quantité</th><th scope="col">État</th>
            </tr></thead>
            <tbody>
            <?php foreach ($lignes as $l): $rendu = (int) $l['rendu'] === 1; ?>
                <tr>
                    <?php if ($returnForm): ?>
                        <td class="check"><?php if (!$rendu): ?><input type="checkbox" name="lignes[]" value="<?= (int) $l['id'] ?>" id="ligne-<?= (int) $l['id'] ?>" checked aria-label="Rendu : <?= e($l['titre']) ?>"><?php endif; ?></td>
                    <?php endif; ?>
                    <td><?php if (!$l['livre_supprime']): ?><a href="/livres/<?= (int) $l['livre_id'] ?>"><?= e($l['titre']) ?></a><?php else: ?><?= e($l['titre']) ?><?php endif; ?></td>
                    <td><?= e($l['auteur']) ?></td>
                    <td class="num"><?= (int) $l['quantite'] ?></td>
                    <td><?= $rendu ? '<span class="badge badge--success">✓ Rendu</span>' : ($emprunt['statut'] === 'annule' ? '<span class="badge badge--muted">✕ Annulé</span>' : '<span class="badge badge--info">À rendre</span>') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php if ($returnForm): ?>
        <div class="card__foot">
            <p class="muted small">Cochez les livres rapportés par l'adhérent. Le stock est mis à jour immédiatement.</p>
            <button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>">✓ <?= tr('Enregistrer le retour') ?></button>
        </div>
    </form>
    <?php elseif ($enCours && !$canManage): ?>
        <p class="muted pad small">Seul le bibliothécaire qui a enregistré cet emprunt, ou un gestionnaire, peut enregistrer son retour.</p>
    <?php endif; ?>
</section>

<?php Flight::view()->render('emprunts/status_history', ['historiqueStatuts' => $historiqueStatuts]); ?>
<?php Flight::view()->render('partials/history', ['historique' => $historique]); ?>

<p><a class="btn btn--ghost" href="<?= e($backUrl) ?>">‹ <?= tr('Retour à la liste') ?></a></p>
