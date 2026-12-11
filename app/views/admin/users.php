<?php
/**
 * @var \app\core\ListQuery $list
 * @var array $users
 * @var string $role
 * @var string $etat
 * @var bool $filtered
 */
use app\core\Auth;

$me = Auth::id();
?>
<div class="page-head">
    <div>
        <h1><?= tr('Comptes du personnel') ?></h1>
        <p class="page-head__sub">Attribuez les rôles et désactivez les comptes qui ne doivent plus se connecter.</p>
    </div>
</div>

<form method="get" action="/admin/utilisateurs" class="filters" role="search" data-filters>
    <div class="field field--grow">
        <label for="q">Rechercher</label>
        <input type="search" id="q" name="q" value="<?= e($list->search()) ?>" placeholder="Nom ou e-mail" data-autosubmit-delay>
    </div>
    <div class="field">
        <label for="role">Rôle</label>
        <select id="role" name="role" data-autosubmit>
            <option value="">Tous</option>
            <?php foreach (Auth::ROLE_LABELS as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $role === $k ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="etat">État</label>
        <select id="etat" name="etat" data-autosubmit>
            <option value="">Tous</option>
            <option value="actif"<?= $etat === 'actif' ? ' selected' : '' ?>>Actifs</option>
            <option value="inactif"<?= $etat === 'inactif' ? ' selected' : '' ?>>Désactivés</option>
        </select>
    </div>
    <div class="filters__actions">
        <button type="submit" class="btn btn--secondary"><?= tr('Filtrer') ?></button>
        <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e($list->resetUrl()) ?>"><?= tr('Réinitialiser') ?></a><?php endif; ?>
    </div>
</form>

<?php if (!$users): ?>
    <?php Flight::view()->render('partials/empty', ['filtered' => $filtered, 'resetUrl' => $list->resetUrl(), 'emptyText' => 'Aucun compte.']); ?>
<?php else: ?>
    <div class="card card--flush">
        <div class="table-wrap"><table class="table">
            <thead><tr>
                <th scope="col"><?= sort_link($list, 'nom', 'Nom') ?></th>
                <th scope="col"><?= sort_link($list, 'email', 'E-mail') ?></th>
                <th scope="col"><?= sort_link($list, 'role', 'Rôle') ?></th>
                <th scope="col">État</th>
                <th scope="col" class="num">Emprunts</th>
                <th scope="col"><?= sort_link($list, 'creation', 'Créé le') ?></th>
                <th scope="col">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $u): $self = (int) $u['id'] === $me; ?>
                <tr>
                    <td><?= e($u['nom']) ?><?= $self ? ' <span class="badge badge--info">vous</span>' : '' ?></td>
                    <td><?= e($u['email']) ?><?= (int) $u['email_verifie'] ? '' : ' <span class="muted small">(non vérifiée)</span>' ?></td>
                    <td>
                        <?php if ($self): ?>
                            <?= e(role_label($u['role'])) ?>
                        <?php else: ?>
                            <form method="post" action="/admin/utilisateurs/<?= (int) $u['id'] ?>/role" class="inline-form" data-confirm-change="Changer le rôle de <?= e($u['nom']) ?> ?">
                                <?= csrf_field() ?>
                                <label class="sr-only" for="role-<?= (int) $u['id'] ?>">Rôle de <?= e($u['nom']) ?></label>
                                <select id="role-<?= (int) $u['id'] ?>" name="role" data-autosubmit>
                                    <?php foreach (Auth::ROLE_LABELS as $k => $label): ?>
                                        <option value="<?= e($k) ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button class="btn btn--small" type="submit"><?= tr('OK') ?></button></noscript>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $u['actif'] ? '<span class="badge badge--success">✓ Actif</span>' : '<span class="badge badge--muted">✕ Désactivé</span>' ?></td>
                    <td class="num"><?= (int) $u['nb_emprunts'] ?></td>
                    <td><?= date_fr($u['created_at']) ?></td>
                    <td>
                        <?php if (!$self): ?>
                            <form method="post" action="/admin/utilisateurs/<?= (int) $u['id'] ?>/activation" data-confirm="<?= (int) $u['actif'] ? 'Désactiver le compte de ' . e($u['nom']) . ' ? Cette personne ne pourra plus se connecter.' : 'Réactiver le compte de ' . e($u['nom']) . ' ?' ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--small <?= (int) $u['actif'] ? 'btn--danger-ghost' : 'btn--secondary' ?>"><?= tr((int) $u['actif'] ? 'Désactiver' : 'Réactiver') ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <?php Flight::view()->render('partials/pagination', ['list' => $list]); ?>
<?php endif; ?>
