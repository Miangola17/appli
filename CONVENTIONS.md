# Conventions du projet

## Nommage

### Tables (pluriel en francais)
- users, adherents, categories, livres, emprunts, lignes_emprunt, audit_logs, password_resets, login_attempts

### Modeles (PascalCase)
- User, Adherent, Categorie, Livre, Emprunt, LigneEmprunt, AuditLog, PasswordReset, LoginAttempt

### Controleurs (PascalCase + Controller)
- AuthController, AdherentController, CategorieController, LivreController, EmpruntController, DashboardController

### Routes (kebab-case en francais)
- /connexion, /inscription, /adherents, /categories, /livres, /emprunts, /tableau-de-bord

### Vues (sous-dossiers par controleur)
- auth/login.php, auth/register.php
- adherents/liste.php, adherents/creer.php, adherents/modifier.php
- categories/liste.php, categories/creer.php
- livres/liste.php, livres/creer.php
- emprunts/liste.php, emprunts/creer.php

## Format des routes

### CRUD standard
- GET /entites - liste
- GET /entites/creer - formulaire creation
- POST /entites - traiter creation
- GET /entites/{id} - details
- GET /entites/{id}/modifier - formulaire modification
- POST /entites/{id} - traiter modification
- POST /entites/{id}/supprimer - suppression (logique)

### Actions specifiques
- POST /connexion - authentification
- POST /deconnexion - deconnexion
- POST /emprunts/{id}/retour - retourner un emprunt

## Format des commits

### Structure
[type]: description courte

### Types
- feat: nouvelle fonctionnalite
- fix: correction de bug
- refactor: refactoring sans changement de comportement
- docs: documentation
- style: formatage (espaces, indentation)
- test: tests
- chore: taches diverses (dependances, configuration)

### Exemples
- feat: ajout de la liste des adherents
- fix: correction de la validation des emails
- refactor: extraction de la logique d'emprunt dans EmpruntHelper
- docs: mise a jour du README

## Structure des vues

### Organisation
```
app/views/
├── layout.php (layout principal)
├── partials/ (composants reutilisables)
│   ├── pagination.php
│   ├── liste_vide.php
│   ├── fil_ariane.php
│   ├── messages_flash.php
│   └── header_colonne.php
├── auth/
├── adherents/
├── categories/
├── livres/
├── emprunts/
└── errors/
    ├── 403.php
    └── 404.php
```

### Layout
- En-tete (meta, title, CSS)
- Menu (app/config/menu.php)
- Zone de messages flash (Flash::get())
- Contenu principal ($content)
- Pied de page

### Helpers
- e($string) - echappement HTML (htmlspecialchars)
- EmpruntHelper::estEnRetard($emprunt) - verifie si en retard
- EmpruntHelper::formatDate($date) - formatage de date

## Securite

### Toujours utiliser
- Csrf::field() dans les formulaires POST
- Csrf::check() avant de traiter les donnees POST
- Auth::requireLogin() pour les pages protegees
- Auth::requireRole($app, ['gestionnaire', 'administrateur']) pour les roles specifiques
- e($variable) pour afficher des donnees utilisateur dans les vues

### Validation
- Validator pour valider les donnees cote serveur
- Toujours verifier les donnees avant insertion en base

## Base de donnees

### Suppression logique
- Toujours utiliser deleted_at pour la suppression
- Ne jamais supprimer definitivement (sauf pour lignes_emprunt avec CASCADE)

### Requetes
- Toujours utiliser des requetes preparees
- Utiliser Flight::db() pour l'acces a la base

### Regle "en retard"
- Definition SQL: `statut = 'en_cours' AND date_retour_prevue < date('now')`
- Utiliser cette regle dans:
  - La liste des emprunts (filtre "en retard")
  - Le tableau de bord (indicateur d'emprunts en retard)
- Exemple de requete: `SELECT * FROM emprunts WHERE statut = 'en_cours' AND date_retour_prevue < date('now')`

## Audit

### Logging des actions
- Appeler AuditLog::log($action, $entite, $id, $details) apres chaque modification
- Actions: create, update, delete, login, logout
- Entites: user, adherent, categorie, livre, emprunt
