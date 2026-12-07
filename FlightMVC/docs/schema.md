# Schéma du modèle de données - Bibliothèque

## Diagramme Mermaid

```mermaid
erDiagram
    users ||--o{ emprunts : "enregistre"
    adherents ||--o{ emprunts : "emprunte"
    categories ||--o{ livres : "contient"
    livres ||--o{ lignes_emprunt : "emprunté dans"
    emprunts ||--o{ lignes_emprunt : "contient"
    users ||--o{ audit_logs : "effectue"
    
    users {
        int id PK
        string nom
        string email UK
        string password_hash
        string role CK
        boolean actif
        boolean email_verifie
        text preferences
        datetime created_at
        datetime updated_at
    }
    
    adherents {
        int id PK
        string numero_carte UK
        string nom
        string prenom
        string email
        string telephone
        text adresse
        date date_inscription
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    
    categories {
        int id PK
        string nom UK
        text description
        datetime deleted_at
    }
    
    livres {
        int id PK
        string isbn UK
        string titre
        string auteur
        string editeur
        int annee
        int categorie_id FK
        int nb_exemplaires CK
        int nb_disponibles CK
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    
    emprunts {
        int id PK
        int adherent_id FK
        int user_id FK
        date date_emprunt
        date date_retour_prevue
        date date_retour_effective
        string statut
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    
    lignes_emprunt {
        int id PK
        int emprunt_id FK
        int livre_id FK
        int quantite CK
        boolean rendu
    }
    
    audit_logs {
        int id PK
        int user_id FK
        string action
        string entite
        int entite_id
        text details
        string ip
        datetime created_at
    }
    
    password_resets {
        int id PK
        string email
        string token_hash
        datetime expiration
        datetime created_at
    }
    
    login_attempts {
        int id PK
        string email
        string ip
        datetime created_at
    }
```

## Description des tables

### users
Comptes utilisateurs du système avec leurs rôles et permissions.

- **id**: Identifiant unique (auto-incrément)
- **nom**: Nom complet de l'utilisateur
- **email**: Adresse email (unique)
- **password_hash**: Mot de passe hashé (bcrypt)
- **role**: Rôle de l'utilisateur (visiteur, utilisateur, gestionnaire, administrateur)
- **actif**: Indique si le compte est actif
- **email_verifie**: Indique si l'email a été vérifié
- **preferences**: Préférences utilisateur (JSON: thème, langue, lignes par page)
- **created_at**: Date de création
- **updated_at**: Date de dernière modification

### adherents
Adhérents de la bibliothèque (lecteurs).

- **id**: Identifiant unique (auto-incrément)
- **numero_carte**: Numéro de carte d'adhérent (unique)
- **nom**: Nom de l'adhérent
- **prenom**: Prénom de l'adhérent
- **email**: Adresse email
- **telephone**: Numéro de téléphone
- **adresse**: Adresse postale
- **date_inscription**: Date d'inscription à la bibliothèque
- **created_at**: Date de création
- **updated_at**: Date de dernière modification
- **deleted_at**: Date de suppression logique (null si non supprimé)

### categories
Catégories de livres (genres).

- **id**: Identifiant unique (auto-incrément)
- **nom**: Nom de la catégorie (unique)
- **description**: Description de la catégorie
- **deleted_at**: Date de suppression logique (null si non supprimé)

### livres
Livres disponibles dans la bibliothèque.

- **id**: Identifiant unique (auto-incrément)
- **isbn**: ISBN du livre (unique)
- **titre**: Titre du livre
- **auteur**: Auteur du livre
- **editeur**: Éditeur du livre
- **annee**: Année de publication
- **categorie_id**: Clé étrangère vers categories
- **nb_exemplaires**: Nombre total d'exemplaires (>= 0)
- **nb_disponibles**: Nombre d'exemplaires disponibles (>= 0)
- **created_at**: Date de création
- **updated_at**: Date de dernière modification
- **deleted_at**: Date de suppression logique (null si non supprimé)

### emprunts
Emprunts effectués par les adhérents.

- **id**: Identifiant unique (auto-incrément)
- **adherent_id**: Clé étrangère vers adherents
- **user_id**: Clé étrangère vers users (bibliothécaire qui a enregistré)
- **date_emprunt**: Date de l'emprunt
- **date_retour_prevue**: Date de retour prévue (date_emprunt + 14 jours)
- **date_retour_effective**: Date de retour effective (null si non rendu)
- **statut**: Statut de l'emprunt (en_cours, rendu, annule)
- **created_at**: Date de création
- **updated_at**: Date de dernière modification
- **deleted_at**: Date de suppression logique (null si non supprimé)

### lignes_emprunt
Lignes détaillées d'un emprunt (livres empruntés).

- **id**: Identifiant unique (auto-incrément)
- **emprunt_id**: Clé étrangère vers emprunts (CASCADE DELETE)
- **livre_id**: Clé étrangère vers livres
- **quantite**: Quantité empruntée (> 0)
- **rendu**: Indique si le livre a été rendu

### audit_logs
Journal des actions effectuées dans le système.

- **id**: Identifiant unique (auto-incrément)
- **user_id**: Clé étrangère vers users
- **action**: Action effectuée (create, update, delete, etc.)
- **entite**: Type d'entité concernée
- **entite_id**: Identifiant de l'entité
- **details**: Détails de l'action (JSON)
- **ip**: Adresse IP de l'utilisateur
- **created_at**: Date de création

### password_resets
Demandes de réinitialisation de mot de passe.

- **id**: Identifiant unique (auto-incrément)
- **email**: Adresse email de l'utilisateur
- **token_hash**: Token de réinitialisation hashé
- **expiration**: Date d'expiration du token
- **created_at**: Date de création

### login_attempts
Tentatives de connexion (pour la sécurité).

- **id**: Identifiant unique (auto-incrément)
- **email**: Adresse email utilisée
- **ip**: Adresse IP de la tentative
- **created_at**: Date de création

## Contraintes

- **CHECK**: `users.role` IN ('visiteur', 'utilisateur', 'gestionnaire', 'administrateur')
- **CHECK**: `livres.nb_exemplaires` >= 0
- **CHECK**: `livres.nb_disponibles` >= 0
- **CHECK**: `lignes_emprunt.quantite` > 0
- **UNIQUE**: `users.email`
- **UNIQUE**: `adherents.numero_carte`
- **UNIQUE**: `categories.nom`
- **UNIQUE**: `livres.isbn`
- **FOREIGN KEY**: `livres.categorie_id` → `categories.id`
- **FOREIGN KEY**: `emprunts.adherent_id` → `adherents.id`
- **FOREIGN KEY**: `emprunts.user_id` → `users.id`
- **FOREIGN KEY**: `lignes_emprunt.emprunt_id` → `emprunts.id` (ON DELETE CASCADE)
- **FOREIGN KEY**: `lignes_emprunt.livre_id` → `livres.id`
- **FOREIGN KEY**: `audit_logs.user_id` → `users.id`

## Index recommandés

- `livres(titre)`
- `livres(auteur)`
- `livres(categorie_id)`
- `adherents(numero_carte)`
- `emprunts(adherent_id)`
- `emprunts(statut)`
- `emprunts(date_emprunt)`
- `emprunts(deleted_at)`
- `audit_logs(created_at)`
