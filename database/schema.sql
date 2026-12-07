-- Schema de la base de donnees pour l'application de gestion de bibliotheque
-- Base : SQLite
-- Auteurs : Miangola et Sandria

-- Activer les cles etrangeres
PRAGMA foreign_keys = ON;

-- Table users (comptes utilisateurs)
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK(role IN ('visiteur', 'utilisateur', 'gestionnaire', 'administrateur')),
    actif INTEGER NOT NULL DEFAULT 1,
    email_verifie INTEGER NOT NULL DEFAULT 0,
    preferences TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Table adherents (lecteurs/clients)
CREATE TABLE adherents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero_carte TEXT NOT NULL UNIQUE,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT,
    telephone TEXT,
    adresse TEXT,
    date_inscription TEXT NOT NULL DEFAULT (datetime('now')),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT
);

-- Table categories (genres)
CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT
);

-- Table livres (ouvrages/produits)
CREATE TABLE livres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    isbn TEXT NOT NULL UNIQUE,
    titre TEXT NOT NULL,
    auteur TEXT NOT NULL,
    editeur TEXT,
    annee INTEGER,
    categorie_id INTEGER,
    nb_exemplaires INTEGER NOT NULL DEFAULT 1 CHECK(nb_exemplaires >= 0),
    nb_disponibles INTEGER NOT NULL DEFAULT 1 CHECK(nb_disponibles >= 0),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

-- Table emprunts (commandes)
CREATE TABLE emprunts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    adherent_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    date_emprunt TEXT NOT NULL DEFAULT (datetime('now')),
    date_retour_prevue TEXT NOT NULL,
    date_retour_effective TEXT,
    statut TEXT NOT NULL DEFAULT 'en_cours' CHECK(statut IN ('en_cours', 'rendu', 'annule')),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT,
    FOREIGN KEY (adherent_id) REFERENCES adherents(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Table lignes_emprunt (lignes de commande)
CREATE TABLE lignes_emprunt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    emprunt_id INTEGER NOT NULL,
    livre_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL DEFAULT 1 CHECK(quantite > 0),
    rendu INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (emprunt_id) REFERENCES emprunts(id) ON DELETE CASCADE,
    FOREIGN KEY (livre_id) REFERENCES livres(id)
);

-- Table audit_logs (journal des actions)
CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action TEXT NOT NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER,
    details TEXT,
    ip TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Table password_resets (reinitialisation mot de passe)
CREATE TABLE password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL,
    expiration TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Table login_attempts (tentatives de connexion)
CREATE TABLE login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT,
    date TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Index pour optimiser les requetes
CREATE INDEX idx_livres_titre ON livres(titre);
CREATE INDEX idx_livres_auteur ON livres(auteur);
CREATE INDEX idx_livres_categorie_id ON livres(categorie_id);
CREATE INDEX idx_livres_deleted_at ON livres(deleted_at);
CREATE INDEX idx_emprunts_adherent_id ON emprunts(adherent_id);
CREATE INDEX idx_emprunts_statut ON emprunts(statut);
CREATE INDEX idx_emprunts_date_emprunt ON emprunts(date_emprunt);
CREATE INDEX idx_emprunts_deleted_at ON emprunts(deleted_at);
CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX idx_audit_logs_entite ON audit_logs(entite, entite_id);
