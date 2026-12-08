<?php
use app\core\Flash;
?>

<div class="page-header">
    <div class="page-header__title">
        <h1>Nouvel emprunt</h1>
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
    
    <div class="card">
        <div class="card__body">
            <form method="POST" action="/emprunts" data-disable-on-submit data-loading-text="Création...">
                <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">

                <!-- Sélection de l'adhérent -->
                <h2>Adhérent</h2>
                <div class="form-group">
                    <label for="adherent_id" class="form-label">Adhérent :</label>
                    <select id="adherent_id" name="adherent_id" class="form-input" required>
                        <option value="">Sélectionner un adhérent</option>
                        <?php foreach ($adherents as $adherent): ?>
                            <option value="<?= $adherent['id'] ?>">
                                <?= e($adherent['nom']) ?> <?= e($adherent['prenom']) ?> (<?= e($adherent['numero_carte']) ?>) - <?= e($adherent['email']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sélection des livres -->
                <h2>Livres</h2>
                <div id="livres-container">
                    <?php foreach ($livres as $index => $livre): ?>
                        <div class="livre-item">
                            <label class="form-label">
                                <input type="checkbox" name="livres[]" value="<?= $livre['id'] ?>">
                                <?= e($livre['titre']) ?> - <?= e($livre['auteur']) ?> (ISBN: <?= e($livre['isbn']) ?>)
                                <br>
                                <small>Disponibles: <?= $livre['nb_disponibles'] ?></small>
                            </label>
                            <div class="form-group">
                                <label for="quantite_<?= $livre['id'] ?>" class="form-label">Quantité :</label>
                                <input type="number" id="quantite_<?= $livre['id'] ?>" name="quantites[]" value="1" min="1" max="<?= $livre['nb_disponibles'] ?>" class="form-input">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Créer l'emprunt</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Désactiver les quantités si le livre n'est pas sélectionné
        document.querySelectorAll('input[name="livres[]"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const livreId = this.value;
                const quantiteInput = document.querySelector('input[name="quantites[]"][id="quantite_' + livreId + '"]');
                if (quantiteInput) {
                    quantiteInput.disabled = !this.checked;
                }
            });

            // Initialiser l'état
            const livreId = checkbox.value;
            const quantiteInput = document.querySelector('input[name="quantites[]"][id="quantite_' + livreId + '"]');
            if (quantiteInput) {
                quantiteInput.disabled = !checkbox.checked;
            }
        });
    </script>
</div>
