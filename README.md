# Application de Gestion de Bibliotheque

Application de gestion de bibliotheque developpee avec **FlightPHP (MVC)** et **SQLite**.

Projet realise en binome par Miangola et Sandria, base sur le cahier des charges ITUniversity (decembre 2026).

## Stack Technique

- **Framework** : FlightPHP v3
- **Base de donnees** : SQLite
- **PHP** : 7.4 ou 8.0+
- **Dependances** : Composer

## Installation

### Prerequis

- PHP 7.4 ou superieur avec extension pdo_sqlite
- Composer

### Etapes d'installation

1. Cloner le depot ou telecharger le projet

2. Installer les dependances :
```bash
composer install
```

3. Copier le fichier de configuration :
```bash
cp app/config/config_sample.php app/config/config.php
```

4. Copier le fichier d'environnement :
```bash
cp .env.example .env
```

5. Creer la base de donnees :
```bash
sqlite3 storage/database.sqlite < database/schema.sql
```

6. Charger les donnees de demonstration (optionnel) :
```bash
sqlite3 storage/database.sqlite < database/seed.sql
```

## Recreer la base de donnees

Pour recreer la base de donnees a partir de zero :

```bash
# Supprimer l'ancienne base
rm storage/database.sqlite

# Recreer la structure
sqlite3 storage/database.sqlite < database/schema.sql

# Charger les donnees de demo
sqlite3 storage/database.sqlite < database/seed.sql
```

## Lancer l'application

### En developpement

```bash
composer start
```

L'application sera accessible sur `http://localhost:8000`

### Avec Docker

```bash
docker-compose up -d
```

### Comptes de demonstration

Apres avoir charge `seed.sql`, les comptes suivants sont disponibles (mot de passe par defaut : `password123`) :

- **Administrateur** : admin@bibliotheque.local
- **Gestionnaire** : gestionnaire@bibliotheque.local
- **Bibliothecaire** : bibliothecaire@bibliotheque.local
- **Utilisateur** : utilisateur@bibliotheque.local

## Structure du projet

```
appli/
├── app/
│   ├── config/         # Configuration (bootstrap, config, services)
│   ├── controllers/    # Controleurs MVC
│   ├── core/           # Classes communes (Auth, Csrf, Flash, Validator)
│   ├── middlewares/    # Middlewares (auth, role, securite)
│   ├── models/         # Modeles de donnees
│   ├── routes/         # Fichiers de routes (inclusion automatique)
│   ├── utils/          # Utilitaires
│   ├── views/          # Vues/templates
│   ├── cache/          # Cache
│   ├── commands/       # Commandes CLI
│   └── log/            # Logs
├── database/           # Scripts SQL (schema, seed, migrations)
├── public/             # Racine web (index.php, assets)
├── storage/            # Donnees non versionnees (base SQLite)
├── vendor/             # Dependances Composer
├── .env                # Variables d'environnement (non versionne)
├── .env.example        # Exemple de fichier .env
├── .gitignore          # Fichiers ignores par Git
├── composer.json       # Configuration Composer
└── README.md           # Documentation
```

## Droits par role

| Role | Acces |
|------|--------|
| **Visiteur** | Accueil, inscription, connexion |
| **Utilisateur** (Bibliothecaire) | Enregistre les emprunts et retours, voit ses propres emprunts |
| **Gestionnaire** | Gere les livres, categories, adherents, tableau de bord |
| **Administrateur** | Gere les comptes utilisateurs, roles, journal des actions |

## Fonctionnalites

### Miangola
- Authentification (inscription, connexion, mot de passe oublie)
- Autorisation et gestion des roles
- Gestion des emprunts et lignes d'emprunt
- Profil et parametres utilisateur
- Corbeille (restauration des elements supprimes)
- Journal des actions (audit log)

### Sandria
- Gestion des adherents
- Gestion des categories et livres
- Tableau de bord avec indicateurs
- Navigation et pages d'erreur
- Design d'interface (layout, menu, CSS)

## Convention de nommage

- **Tables** : pluriel en francais (users, adherents, livres, emprunts)
- **Modeles** : PascalCase (User, Adherent, Livre, Emprunt)
- **Controleurs** : PascalCase + Controller (AuthController, LivreController)
- **Routes** : kebab-case en francais (/connexion, /adherents, /livres)
- **Vues** : sous-dossiers par controleur (auth/login.php, livres/liste.php)

