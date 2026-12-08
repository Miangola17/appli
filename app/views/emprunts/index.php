<?php
use app\core\Flash;
?>

<div class="page-header">
    <div class="page-header__title">
        <h1>Emprunts</h1>
    </div>
    <div class="page-header__actions">
        <a href="/emprunts/nouveau" class="btn btn-primary">Nouvel emprunt</a>
        <a href="/profil" class="btn btn-secondary">Profil</a>
    </div>
</div>

<div class="page-content">
    <?php if (Flash::has('error')): ?>
        <div class="flash flash-error" role="alert" data-dismissible-flash>
            <strong>Erreur :</strong> <?= e(Flash::get('error')) ?>
            <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
        </div>
    <?php endif; ?>

    <?php if (Flash::has('success')): ?>
        <div class="flash flash-success" role="status" data-dismissible-flash>
            <strong>Succès :</strong> <?= e(Flash::get('success')) ?>
            <button type="button" class="flash__dismiss" data-dismiss-flash>Fermer</button>
        </div>
    <?php endif; ?>
    
    <!-- Recherche et filtres -->
    <div class="card">
        <div class="card__body">
            <form method="GET" action="/emprunts" class="form-inline">
                <div class="form-group">
                    <label for="search" class="form-label">Recherche :</label>
                    <input type="text" id="search" name="search" value="<?= e($search) ?>" placeholder="Adhérent ou titre" class="form-input">
                </div>

                <div class="form-group">
                    <label for="statut" class="form-label">Statut :</label>
                    <select id="statut" name="statut" class="form-input">
                        <option value="">Tous</option>
                        <option value="en_cours" <?= $statut === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                        <option value="rendu" <?= $statut === 'rendu' ? 'selected' : '' ?>>Rendu</option>
                        <option value="annule" <?= $statut === 'annule' ? 'selected' : '' ?>>Annulé</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <input type="checkbox" name="en_retard" value="1" <?= $en_retard === '1' ? 'checked' : '' ?>>
                        En retard uniquement
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Filtrer</button>
                    <a href="/emprunts" class="btn btn-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Liste des emprunts -->
    <div class="card">
        <div class="card__body">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Adhérent</th>
                        <th>Livres</th>
                        <th>Date emprunt</th>
                        <th>Retour prévu</th>
                        <th>Statut</th>
                        <th>Bibliothécaire</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emprunts as $emprunt): ?>
                        <tr class="<?= $emprunt['en_retard'] ? 'table-row--warning' : '' ?>">
                            <td><?= $emprunt['id'] ?></td>
                            <td><?= e($emprunt['adherent_nom']) ?> <?= e($emprunt['adherent_prenom']) ?></td>
                            <td><?= e($emprunt['livres']) ?></td>
                            <td><?= $emprunt['date_emprunt'] ?></td>
                            <td><?= $emprunt['date_retour_prevue'] ?></td>
                            <td>
                                <span class="badge <?= $emprunt['statut'] === 'en_cours' ? 'badge--primary' : 'badge--neutral' ?>">
                                    <?= $emprunt['statut'] === 'en_cours' ? 'En cours' : ($emprunt['statut'] === 'rendu' ? 'Rendu' : 'Annulé') ?>
                                </span>
                                <?php if ($emprunt['en_retard']): ?>
                                    <span class="badge badge--warning">En retard</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($emprunt['bibliothecaire_nom'] ?? '-') ?></td>
                            <td>
                                <a href="/emprunts/<?= $emprunt['id'] ?>" class="btn btn-sm btn-secondary">Voir</a>
                                <?php if ($emprunt['statut'] === 'en_cours'): ?>
                                    <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/retour" class="form-inline" data-disable-on-submit data-loading-text="Enregistrement...">
                                        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Retour</button>
                                    </form>
                                    <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/annuler" class="form-inline" data-disable-on-submit data-loading-text="Annulation...">
                                        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <p>Page <?= $page ?> sur <?= $totalPages ?> (<?= $total ?> emprunts)</p>
            <?php if ($page > 1): ?>
                <a href="/emprunts?page=<?= $page - 1 ?>&search=<?= e($search) ?>&statut=<?= e($statut) ?>&en_retard=<?= e($en_retard) ?>" class="btn btn-secondary">Précédent</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a href="/emprunts?page=<?= $page + 1 ?>&search=<?= e($search) ?>&statut=<?= e($statut) ?>&en_retard=<?= e($en_retard) ?>" class="btn btn-secondary">Suivant</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
