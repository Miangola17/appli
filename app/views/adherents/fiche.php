<div class="page-header">
    <div class="page-header__title">
        <h1>Adhérent</h1>
    </div>
    <div class="page-header__actions">
        <a href="/adherents" class="btn btn-secondary">Retour</a>
        <a href="/adherents/<?= e($id ?? '') ?>/modifier" class="btn btn-primary">Modifier</a>
        <button onclick="confirmSuppression()" class="btn btn-danger">Supprimer</button>
    </div>
</div>

<script>
function confirmSuppression() {
    if (confirm('Êtes-vous sûr de vouloir supprimer cet adhérent ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/adherents/<?= e($id ?? '') ?>/supprimer';
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<div class="page-content">
    <div class="card">
        <div class="card__header">
            <h2>Informations</h2>
        </div>
        <div class="card__body">
            <dl class="detail-list">
                <dt>Numéro de carte</dt>
                <dd><?= e($adherent['numero_carte'] ?? '') ?></dd>
                <dt>Nom</dt>
                <dd><?= e($adherent['nom'] ?? '') ?></dd>
                <dt>Prénom</dt>
                <dd><?= e($adherent['prenom'] ?? '') ?></dd>
                <dt>Email</dt>
                <dd><?= e($adherent['email'] ?? '') ?></dd>
                <dt>Téléphone</dt>
                <dd><?= e($adherent['telephone'] ?? '') ?></dd>
                <dt>Adresse</dt>
                <dd><?= e($adherent['adresse'] ?? '') ?></dd>
                <dt>Date d'inscription</dt>
                <dd><?= e($adherent['date_inscription'] ?? '') ?></dd>
                <dt>Statut</dt>
                <dd>Actif</dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card__header">
            <h2>Emprunts en cours</h2>
        </div>
        <div class="card__body">
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Date d'emprunt</th>
                            <th>Retour prévu</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($empruntsEnCours ?? [])): ?>
                            <tr>
                                <td colspan="5" class="table-empty">Aucun emprunt en cours</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($empruntsEnCours as $emprunt): ?>
                                <tr>
                                    <td><?= e($emprunt['titre'] ?? '') ?></td>
                                    <td><?= e($emprunt['date_emprunt'] ?? '') ?></td>
                                    <td><?= e($emprunt['date_retour_prevue'] ?? '') ?></td>
                                    <td><?= e($emprunt['statut'] ?? '') ?></td>
                                    <td>
                                        <a href="/emprunts/<?= e($emprunt['id']) ?>/retourner" class="btn btn-sm btn-primary">Retourner</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__header">
            <h2>Historique des emprunts</h2>
        </div>
        <div class="card__body">
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Date d'emprunt</th>
                            <th>Date de retour</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($empruntsPasses ?? [])): ?>
                            <tr>
                                <td colspan="4" class="table-empty">Aucun emprunt dans l'historique</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($empruntsPasses as $emprunt): ?>
                                <tr>
                                    <td><?= e($emprunt['titre'] ?? '') ?></td>
                                    <td><?= e($emprunt['date_emprunt'] ?? '') ?></td>
                                    <td><?= e($emprunt['date_retour_effective'] ?? '') ?></td>
                                    <td><?= e($emprunt['statut'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
