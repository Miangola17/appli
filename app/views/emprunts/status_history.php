<?php
/**
 * @var array $historiqueStatuts
 */
use app\models\Emprunt;
?>
<section class="card card--flush">
    <div class="card__head">
        <h2 class="card__title"><?= tr('Historique des statuts') ?></h2>
    </div>
    <?php if (!$historiqueStatuts): ?>
        <p class="muted pad">Aucun changement de statut enregistré depuis l'activation du suivi.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Ancien statut</th>
                        <th scope="col">Nouveau statut</th>
                        <th scope="col">Modifié par</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historiqueStatuts as $changement): ?>
                        <tr>
                            <td><time datetime="<?= e($changement['created_at']) ?>"><?= date_fr($changement['created_at'], true) ?></time></td>
                            <td><?= $changement['ancien_statut'] === null ? 'Création' : e(Emprunt::STATUTS[$changement['ancien_statut']]) ?></td>
                            <td><?= e(Emprunt::STATUTS[$changement['nouveau_statut']]) ?></td>
                            <td><?= e($changement['user_nom']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
