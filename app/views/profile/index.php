<?php
/**
 * Page unique "Profil et parametres" : informations, mot de passe, preferences.
 *
 * @var array $user
 * @var array $prefs
 * @var array $perPageChoices
 */
?>
<div class="page-head">
    <div>
        <h1><?= tr('Profil et paramètres') ?></h1>
        <p class="page-head__sub">Rôle : <strong><?= e(role_label($user['role'])) ?></strong> · compte créé le <?= date_fr($user['created_at']) ?>. Le rôle ne peut être modifié que par un administrateur.</p>
    </div>
</div>

<nav class="tabs" aria-label="<?= e(tr('Sections du profil')) ?>">
    <a class="tabs__item" href="#informations"><?= tr('Informations') ?></a>
    <a class="tabs__item" href="#mot-de-passe"><?= tr('Mot de passe') ?></a>
    <a class="tabs__item" href="#preferences"><?= tr('Préférences') ?></a>
</nav>

<div class="stack">
    <?php if ((int) $user['email_verifie'] !== 1 || $user['pending_email'] !== null): ?>
    <form method="post" action="/verification-email/renvoyer" class="card" data-submit-once>
        <?= csrf_field() ?>
        <h2 class="card__title"><?= tr($user['pending_email'] !== null ? 'Changement d’adresse en attente' : 'Adresse e-mail non vérifiée') ?></h2>
        <?php if ($user['pending_email'] !== null): ?>
            <p>Votre adresse actuelle <strong><?= e($user['email']) ?></strong> reste celle de connexion. Pour la remplacer par <strong><?= e($user['pending_email']) ?></strong>, cliquez sur le lien envoyé à cette nouvelle adresse. Le lien est valable 24 heures.</p>
        <?php else: ?>
            <p>Cliquez sur le lien envoyé à <strong><?= e($user['email']) ?></strong>. Il est valable 24 heures. En attendant, vous pouvez consulter, mais pas enregistrer ni modifier.</p>
        <?php endif; ?>
        <button type="submit" class="btn btn--secondary" data-loading-text="<?= e(tr('Envoi…')) ?>"><?= tr('Renvoyer le lien') ?></button>
    </form>
    <?php endif; ?>
    <form method="post" action="/profil/informations" class="card form" id="informations" data-submit-once novalidate>
        <h2 class="card__title"><?= tr('Informations personnelles') ?></h2>
        <?= csrf_field() ?>
        <div class="form__grid">
            <div class="field">
                <label for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" value="<?= e(old('nom', $user['nom'])) ?>" maxlength="100" required autocomplete="name"<?= field_attrs('nom') ?>>
                <?= field_message('nom') ?>
            </div>
            <div class="field">
                <label for="email">Adresse e-mail
                    <?php if ((int) $user['email_verifie'] === 1): ?><span class="badge badge--success">✓ vérifiée</span><?php else: ?><span class="badge badge--warning">! non vérifiée</span><?php endif; ?>
                </label>
                <input type="email" id="email" name="email" value="<?= e(old('email', $user['email'])) ?>" maxlength="190" required autocomplete="email"<?= field_attrs('email') ?>>
                <?php if ($user['pending_email'] !== null): ?><p class="field__help">Adresse demandée en attente : <?= e($user['pending_email']) ?>. L’adresse ci-dessus reste active jusqu’à sa vérification.</p><?php endif; ?>
                <?= field_message('email') ?>
            </div>
            <div class="field field--full">
                <label for="current_password_info">Mot de passe actuel <span class="muted">(uniquement si vous changez d'adresse e-mail)</span></label>
                <input type="password" id="current_password_info" name="current_password_info" autocomplete="current-password"<?= field_attrs('current_password_info') ?>>
                <?= field_message('current_password_info') ?>
            </div>
        </div>
        <div class="form__actions"><button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Enregistrer les informations') ?></button></div>
    </form>

    <form method="post" action="/profil/mot-de-passe" class="card form" id="mot-de-passe" data-submit-once novalidate>
        <h2 class="card__title"><?= tr('Changer de mot de passe') ?></h2>
        <?= csrf_field() ?>
        <div class="form__grid">
            <div class="field field--full">
                <label for="current_password">Mot de passe actuel</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password"<?= field_attrs('current_password') ?>>
                <?= field_message('current_password') ?>
            </div>
            <div class="field">
                <label for="new_password">Nouveau mot de passe</label>
                <input type="password" id="new_password" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password"<?= field_attrs('new_password') ?>>
                <p class="field__help">8 caractères minimum.</p>
                <?= field_message('new_password') ?>
            </div>
            <div class="field">
                <label for="new_password_confirm">Confirmer le nouveau mot de passe</label>
                <input type="password" id="new_password_confirm" name="new_password_confirm" required autocomplete="new-password"<?= field_attrs('new_password_confirm') ?>>
                <?= field_message('new_password_confirm') ?>
            </div>
        </div>
        <div class="form__actions"><button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Changer le mot de passe') ?></button></div>
    </form>

    <form method="post" action="/profil/preferences" class="card form" id="preferences" data-submit-once novalidate>
        <h2 class="card__title"><?= tr('Préférences d\'affichage et notifications') ?></h2>
        <?= csrf_field() ?>
        <div class="form__grid">
            <div class="field">
                <label for="per_page">Lignes par page dans les listes</label>
                <select id="per_page" name="per_page">
                    <?php foreach ($perPageChoices as $n): ?>
                        <option value="<?= $n ?>"<?= (int) $prefs['per_page'] === $n ? ' selected' : '' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="theme">Thème</label>
                <select id="theme" name="theme">
                    <?php foreach (['clair' => 'Clair', 'sombre' => 'Sombre', 'systeme' => 'Comme le système'] as $k => $label): ?>
                        <option value="<?= $k ?>"<?= $prefs['theme'] === $k ? ' selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="language"><?= tr('Langue') ?></label>
                <select id="language" name="language">
                    <option value="fr"<?= $prefs['language'] === 'fr' ? ' selected' : '' ?>>Français</option>
                    <option value="en"<?= $prefs['language'] === 'en' ? ' selected' : '' ?>>English</option>
                </select>
            </div>
            <div class="field field--full">
                <label class="checkbox"><input type="checkbox" name="alerte_retards" value="1"<?= $prefs['alerte_retards'] ? ' checked' : '' ?>> M'alerter des emprunts en retard à chaque connexion</label>
            </div>
        </div>
        <div class="form__actions"><button type="submit" class="btn btn--primary" data-loading-text="<?= e(tr('Enregistrement…')) ?>"><?= tr('Enregistrer les préférences') ?></button></div>
    </form>
</div>
