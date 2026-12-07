<?php use app\core\Flash; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvel emprunt - Bibliotheque</title>
</head>
<body>
    <h1>Nouvel emprunt</h1>
    
    <p><a href="/emprunts">Retour a la liste</a></p>
    
    <?php if (Flash::has('error')): ?>
        <div style="color: red;">
            <?= e(Flash::get('error')) ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="/emprunts">
        <input type="hidden" name="_csrf_token" value="<?= $csrf_token ?>">
        
        <!-- Selection de l'adherent -->
        <h2>Adherent</h2>
        <div>
            <label for="adherent_id">Adherent :</label>
            <select id="adherent_id" name="adherent_id" required>
                <option value="">Selectionner un adherent</option>
                <?php foreach ($adherents as $adherent): ?>
                    <option value="<?= $adherent['id'] ?>">
                        <?= e($adherent['nom']) ?> <?= e($adherent['prenom']) ?> (<?= e($adherent['numero_carte']) ?>) - <?= e($adherent['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <!-- Selection des livres -->
        <h2>Livres</h2>
        <div id="livres-container">
            <?php foreach ($livres as $index => $livre): ?>
                <div class="livre-item">
                    <label>
                        <input type="checkbox" name="livres[]" value="<?= $livre['id'] ?>">
                        <?= e($livre['titre']) ?> - <?= e($livre['auteur']) ?> (ISBN: <?= e($livre['isbn']) ?>)
                        <br>
                        <small>Disponibles: <?= $livre['nb_disponibles'] ?></small>
                    </label>
                    <div>
                        <label for="quantite_<?= $livre['id'] ?>">Quantite :</label>
                        <input type="number" id="quantite_<?= $livre['id'] ?>" name="quantites[]" value="1" min="1" max="<?= $livre['nb_disponibles'] ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <button type="submit">Creer l'emprunt</button>
    </form>
    
    <script>
        // Desactiver les quantites si le livre n'est pas selectionne
        document.querySelectorAll('input[name="livres[]"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const livreId = this.value;
                const quantiteInput = document.querySelector('input[name="quantites[]"][id="quantite_' + livreId + '"]');
                if (quantiteInput) {
                    quantiteInput.disabled = !this.checked;
                }
            });
            
            // Initialiser l'etat
            const livreId = checkbox.value;
            const quantiteInput = document.querySelector('input[name="quantites[]"][id="quantite_' + livreId + '"]');
            if (quantiteInput) {
                quantiteInput.disabled = !checkbox.checked;
            }
        });
    </script>
</body>
</html>
