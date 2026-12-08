<div class="page-header">
    <div class="page-header__title">
        <h1>Modifier l'adhérent</h1>
    </div>
    <div class="page-header__actions">
        <a href="/adherents/<?= e($id ?? '') ?>" class="btn btn-secondary">Annuler</a>
    </div>
</div>

<div class="page-content">
    <div class="card">
        <div class="card__body">
            <form action="/adherents/<?= e($id ?? '') ?>" method="POST" data-disable-on-submit>
                <!-- TODO: Ajouter Csrf::field() -->
                
                <div class="form-group">
                    <label for="numero_carte" class="form-label">Numéro de carte <span class="required">*</span></label>
                    <input type="text" id="numero_carte" name="numero_carte" class="form-input" value="<?= e($adherent['numero_carte'] ?? '') ?>" required>
                    <!-- TODO: Validation serveur: unicité -->
                </div>

                <div class="form-group">
                    <label for="nom" class="form-label">Nom <span class="required">*</span></label>
                    <input type="text" id="nom" name="nom" class="form-input" value="<?= e($adherent['nom'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="prenom" class="form-label">Prénom <span class="required">*</span></label>
                    <input type="text" id="prenom" name="prenom" class="form-input" value="<?= e($adherent['prenom'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-input" value="<?= e($adherent['email'] ?? '') ?>" required>
                    <!-- TODO: Validation serveur: format email, unicité -->
                </div>

                <div class="form-group">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" class="form-input" value="<?= e($adherent['telephone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="adresse" class="form-label">Adresse</label>
                    <textarea id="adresse" name="adresse" class="form-textarea" rows="3"><?= e($adherent['adresse'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="statut" class="form-label">Statut</label>
                    <select id="statut" name="statut" class="form-select">
                        <option value="actif" <?= (isset($adherent['statut']) && $adherent['statut'] === 'actif') ? 'selected' : '' ?>>Actif</option>
                        <option value="inactif" <?= (isset($adherent['statut']) && $adherent['statut'] === 'inactif') ? 'selected' : '' ?>>Inactif</option>
                        <option value="suspendu" <?= (isset($adherent['statut']) && $adherent['statut'] === 'suspendu') ? 'selected' : '' ?>>Suspendu</option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                    <a href="/adherents/<?= e($id ?? '') ?>" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
