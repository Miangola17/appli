<div class="page-header">
    <div class="page-header__title">
        <h1>Adhérents</h1>
    </div>
    <div class="page-header__actions">
        <a href="/adherents/nouveau" class="btn btn-primary">Nouvel adhérent</a>
    </div>
</div>

<div class="page-content">
    <?php if (!empty($inscritDepuis) && !empty($inscritAvant)): ?>
        <p class="flash flash-info">
            Adhérents inscrits du <?= e($inscritDepuis) ?> au <?= e((new DateTimeImmutable($inscritAvant))->modify('-1 day')->format('Y-m-d')) ?>.
        </p>
    <?php endif; ?>

    <!-- Filtres et recherche -->
    <div class="filters">
        <form action="/adherents" method="GET" class="filters-form">
            <?php if (!empty($inscritDepuis) && !empty($inscritAvant)): ?>
                <input type="hidden" name="inscrit_depuis" value="<?= e($inscritDepuis) ?>">
                <input type="hidden" name="inscrit_avant" value="<?= e($inscritAvant) ?>">
            <?php endif; ?>
            <div class="filters-form__group">
                <label for="search" class="filters-form__label">Recherche</label>
                <input type="text" id="search" name="search" class="filters-form__input" placeholder="Nom, numéro de carte..." value="<?= e($_GET['search'] ?? '') ?>">
            </div>
            <div class="filters-form__group">
                <label for="avec_emprunt" class="filters-form__label">Emprunts en cours</label>
                <select id="avec_emprunt" name="avec_emprunt" class="filters-form__select">
                    <option value="">Tous</option>
                    <option value="1" <?= (isset($_GET['avec_emprunt']) && $_GET['avec_emprunt'] === '1') ? 'selected' : '' ?>>Avec emprunts en cours</option>
                    <option value="0" <?= (isset($_GET['avec_emprunt']) && $_GET['avec_emprunt'] === '0') ? 'selected' : '' ?>>Sans emprunts</option>
                </select>
            </div>
            <div class="filters-form__actions">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="/adherents" class="btn btn-secondary">Réinitialiser</a>
            </div>
        </form>
    </div>

    <!-- Tableau avec pagination et tri -->
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th><a href="?sort=nom&order=<?= (($_GET['sort'] ?? '') === 'nom' && ($_GET['order'] ?? 'asc') === 'asc') ? 'desc' : 'asc' ?>">Nom <?= (($_GET['sort'] ?? '') === 'nom') ? (($_GET['order'] ?? 'asc') === 'asc' ? '↑' : '↓') : '' ?></a></th>
                    <th><a href="?sort=numero_carte&order=<?= (($_GET['sort'] ?? '') === 'numero_carte' && ($_GET['order'] ?? 'asc') === 'asc') ? 'desc' : 'asc' ?>">Numéro de carte <?= (($_GET['sort'] ?? '') === 'numero_carte') ? (($_GET['order'] ?? 'asc') === 'asc' ? '↑' : '↓') : '' ?></a></th>
                    <th>Email</th>
                    <th>Téléphone</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($adherents ?? [])): ?>
                    <tr>
                        <td colspan="6" class="table-empty">Aucun adhérent trouvé</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($adherents as $adherent): ?>
                        <tr>
                            <td><?= e($adherent['nom'] ?? '') ?> <?= e($adherent['prenom'] ?? '') ?></td>
                            <td><?= e($adherent['numero_carte'] ?? '') ?></td>
                            <td><?= e($adherent['email'] ?? '') ?></td>
                            <td><?= e($adherent['telephone'] ?? '') ?></td>
                            <td>Actif</td>
                            <td>
                                <a href="/adherents/<?= e($adherent['id']) ?>" class="btn btn-sm btn-secondary">Voir</a>
                                <a href="/adherents/<?= e($adherent['id']) ?>/modifier" class="btn btn-sm btn-primary">Modifier</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- TODO: Ajouter pagination -->
</div>
