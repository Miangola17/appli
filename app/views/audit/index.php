<?php
/**
 * @var \app\core\ListQuery $list
 * @var array $logs
 * @var array $actions
 * @var array $users
 * @var string $entite
 * @var string $action
 * @var int|null $userId
 * @var string $du
 * @var string $au
 * @var bool $filtered
 */
use app\models\AuditLog;

$urls = ['adherent' => '/adherents/', 'livre' => '/livres/', 'categorie' => '/categories/', 'emprunt' => '/emprunts/'];
?>
<div class="page-head">
    <div>
        <h1><?= tr('Journal des actions') ?></h1>
        <p class="page-head__sub">Qui a fait quoi, et quand. Lecture seule.</p>
    </div>
</div>

<form method="get" action="/journal" class="filters" data-filters>
    <div class="field">
        <label for="entite">Élément</label>
        <select id="entite" name="entite" data-autosubmit>
            <option value="">Tous</option>
            <?php foreach (AuditLog::ENTITIES as $k): ?>
                <option value="<?= e($k) ?>"<?= $entite === $k ? ' selected' : '' ?>><?= e(entity_label($k)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="action">Action</label>
        <select id="action" name="action" data-autosubmit>
            <option value="">Toutes</option>
            <?php foreach ($actions as $a): ?>
                <option value="<?= e($a) ?>"<?= $action === $a ? ' selected' : '' ?>><?= e(action_label($a)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="utilisateur">Utilisateur</label>
        <select id="utilisateur" name="utilisateur" data-autosubmit>
            <option value="">Tous</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['id'] ?>"<?= $userId === (int) $u['id'] ? ' selected' : '' ?>><?= e($u['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field"><label for="du">Du</label><input type="date" id="du" name="du" value="<?= e($du) ?>"></div>
    <div class="field"><label for="au">Au</label><input type="date" id="au" name="au" value="<?= e($au) ?>"></div>
    <div class="filters__actions">
        <button type="submit" class="btn btn--secondary"><?= tr('Filtrer') ?></button>
        <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e($list->resetUrl()) ?>"><?= tr('Réinitialiser') ?></a><?php endif; ?>
    </div>
</form>

<?php if (!$logs): ?>
    <?php Flight::view()->render('partials/empty', ['filtered' => $filtered, 'resetUrl' => $list->resetUrl(), 'emptyText' => 'Le journal est vide.']); ?>
<?php else: ?>
    <div class="card card--flush">
        <div class="table-wrap"><table class="table">
            <thead><tr>
                <th scope="col"><?= sort_link($list, 'date', 'Date') ?></th>
                <th scope="col"><?= sort_link($list, 'utilisateur', 'Utilisateur') ?></th>
                <th scope="col"><?= sort_link($list, 'action', 'Action') ?></th>
                <th scope="col">Élément</th>
                <th scope="col">Détails</th>
                <th scope="col">IP</th>
            </tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td class="nowrap"><?= date_fr($log['created_at'], true) ?></td>
                    <td><?= e($log['user_nom'] ?? '—') ?></td>
                    <td><?= e(action_label($log['action'])) ?></td>
                    <td class="nowrap">
                        <?= e(entity_label($log['entite'])) ?>
                        <?php if ($log['entite_id']): ?>
                            <?php if (isset($urls[$log['entite']])): ?><a href="<?= e($urls[$log['entite']] . (int) $log['entite_id']) ?>">n° <?= (int) $log['entite_id'] ?></a><?php else: ?>n° <?= (int) $log['entite_id'] ?><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="muted small"><?= e(AuditLog::describe($log['details_array'])) ?></td>
                    <td class="mono small muted"><?= e($log['ip'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php Flight::view()->render('partials/pagination', ['list' => $list]); ?>
<?php endif; ?>
