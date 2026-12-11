<?php
/**
 * @var array $adherent
 * @var array $enCours
 * @var array $passes
 * @var array $historique
 * @var string $backUrl
 */
$id = (int) $adherent['id'];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Adhérent · <span class="mono"><?= e($adherent['numero_carte']) ?></span></p>
        <h1><?= e($adherent['prenom']) ?> <?= e($adherent['nom']) ?></h1>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/emprunts/nouveau?adherent=<?= $id ?>">＋ <?= tr('Nouvel emprunt') ?></a>
        <a class="btn btn--secondary" href="/adherents/<?= $id ?>/modifier"><?= tr('Modifier') ?></a>
        <?php if (can('gestionnaire')): ?>
            <form method="post" action="/adherents/<?= $id ?>/supprimer" data-confirm="Mettre <?= e($adherent['prenom'] . ' ' . $adherent['nom']) ?> à la corbeille ? Son historique d'emprunts sera conservé et il pourra être restauré.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--danger-ghost"<?= $enCours ? ' disabled title="Impossible : emprunts en cours"' : '' ?>><?= tr('Supprimer') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid--2">
    <section class="card">
        <h2 class="card__title"><?= tr('Coordonnées') ?></h2>
        <dl class="details">
            <dt>E-mail</dt><dd><?= $adherent['email'] ? '<a href="mailto:' . e($adherent['email']) . '">' . e($adherent['email']) . '</a>' : '—' ?></dd>
            <dt>Téléphone</dt><dd><?= $adherent['telephone'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $adherent['telephone'])) . '">' . e($adherent['telephone']) . '</a>' : '—' ?></dd>
            <dt>Adresse</dt><dd><?= e($adherent['adresse'] ?: '—') ?></dd>
            <dt>Inscrit le</dt><dd><?= date_fr($adherent['date_inscription']) ?></dd>
        </dl>
    </section>
    <section class="card">
        <h2 class="card__title"><?= tr('En bref') ?></h2>
        <div class="mini-stats">
            <div><strong><?= count($enCours) ?></strong><span>emprunt(s) en cours</span></div>
            <div><strong><?= count(array_filter($enCours, fn ($e) => $e['en_retard'])) ?></strong><span>en retard</span></div>
            <div><strong><?= count($passes) ?></strong><span>emprunt(s) passé(s)</span></div>
        </div>
    </section>
</div>

<section class="card card--flush">
    <h2 class="card__title card__title--pad"><?= tr('Emprunts en cours') ?></h2>
    <?php if (!$enCours): ?>
        <p class="muted pad">Aucun emprunt en cours.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th scope="col">N°</th><th scope="col">Livres</th><th scope="col">Emprunté le</th><th scope="col">Retour prévu</th><th scope="col">Statut</th></tr></thead>
            <tbody>
            <?php foreach ($enCours as $e): ?>
                <tr>
                    <td><a class="row-link" href="/emprunts/<?= (int) $e['id'] ?>">n° <?= (int) $e['id'] ?></a></td>
                    <td><?= e($e['livres']) ?></td>
                    <td><?= date_fr($e['date_emprunt']) ?></td>
                    <td><?= date_fr($e['date_retour_prevue']) ?></td>
                    <td><?= badge_emprunt($e) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="card card--flush">
    <h2 class="card__title card__title--pad"><?= tr('Historique des emprunts') ?></h2>
    <?php if (!$passes): ?>
        <p class="muted pad">Aucun emprunt terminé.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th scope="col">N°</th><th scope="col">Livres</th><th scope="col">Emprunté le</th><th scope="col">Rendu le</th><th scope="col">Statut</th></tr></thead>
            <tbody>
            <?php foreach ($passes as $e): ?>
                <tr>
                    <td><a class="row-link" href="/emprunts/<?= (int) $e['id'] ?>">n° <?= (int) $e['id'] ?></a></td>
                    <td><?= e($e['livres']) ?></td>
                    <td><?= date_fr($e['date_emprunt']) ?></td>
                    <td><?= date_fr($e['date_retour_effective']) ?></td>
                    <td><?= badge_emprunt($e) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>

<?php if (can('gestionnaire')) Flight::view()->render('partials/history', ['historique' => $historique]); ?>

<p><a class="btn btn--ghost" href="<?= e($backUrl) ?>">‹ <?= tr('Retour à la liste') ?></a></p>
