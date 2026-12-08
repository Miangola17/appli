<?php
use app\core\Flash;
?>

<div class="page-header">
    <div class="page-header__title">
        <h1>Emprunt #<?= $emprunt['id'] ?></h1>
    </div>
    <div class="page-header__actions">
        <a href="/emprunts" class="btn btn-secondary">Retour à la liste</a>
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
    
    <!-- Informations sur l'emprunt -->
    <div class="card">
        <div class="card__body">
            <h2>Informations</h2>
            <table class="table">
                <tr>
                    <th>Adhérent</th>
                    <td><?= e($emprunt['adherent_nom']) ?> <?= e($emprunt['adherent_prenom']) ?></td>
                </tr>
                <tr>
                    <th>Numéro de carte</th>
                    <td><?= e($emprunt['numero_carte']) ?></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?= e($emprunt['adherent_email']) ?></td>
                </tr>
                <tr>
                    <th>Téléphone</th>
                    <td><?= e($emprunt['adherent_telephone']) ?></td>
                </tr>
                <tr>
                    <th>Date d'emprunt</th>
                    <td><?= $emprunt['date_emprunt'] ?></td>
                </tr>
                <tr>
                    <th>Retour prévu</th>
                    <td><?= $emprunt['date_retour_prevue'] ?></td>
                </tr>
                <?php if ($emprunt['date_retour_effective']): ?>
                    <tr>
                        <th>Retour effectif</th>
                        <td><?= $emprunt['date_retour_effective'] ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <th>Statut</th>
                    <td>
                        <span class="badge <?= $emprunt['statut'] === 'en_cours' ? 'badge--primary' : 'badge--neutral' ?>">
                            <?= $emprunt['statut'] === 'en_cours' ? 'En cours' : ($emprunt['statut'] === 'rendu' ? 'Rendu' : 'Annulé') ?>
                        </span>
                        <?php if ($emprunt['en_retard']): ?>
                            <span class="badge badge--warning">En retard — <?= e($emprunt['jours_retard']) ?> jours</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th>Enregistré par</th>
                    <td><?= e($emprunt['bibliothecaire_nom'] ?? '-') ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Livres empruntés -->
    <div class="card">
        <div class="card__body">
            <h2>Livres empruntés</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Auteur</th>
                        <th>ISBN</th>
                        <th>Quantité</th>
                        <th>Rendu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lignes as $ligne): ?>
                        <tr>
                            <td><?= e($ligne['titre']) ?></td>
                            <td><?= e($ligne['auteur']) ?></td>
                            <td><?= e($ligne['isbn']) ?></td>
                            <td><?= $ligne['quantite'] ?></td>
                            <td><?= $ligne['rendu'] ? 'Oui' : 'Non' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Actions -->
    <?php if ($emprunt['statut'] === 'en_cours'): ?>
        <div class="card">
            <div class="card__body">
                <h2>Actions</h2>
                <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/retour" class="form-inline" data-disable-on-submit data-loading-text="Enregistrement...">
                    <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
                    <button type="submit" class="btn btn-success">Enregistrer le retour</button>
                </form>

                <form method="POST" action="/emprunts/<?= $emprunt['id'] ?>/annuler" class="form-inline" data-disable-on-submit data-loading-text="Annulation...">
                    <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?? '' ?>">
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir annuler cet emprunt ?')">Annuler l'emprunt</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
