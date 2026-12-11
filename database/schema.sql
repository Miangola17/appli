-- Schema de la base de donnees : application de gestion de bibliotheque (SQLite)
-- Auteurs : Miangola et Sandria
-- Recreer la base : php database/reset.php (voir README)
--
-- Correspondance avec le cahier des charges :
--   users = User, adherents = Customer, categories = Category, livres = Product,
--   emprunts = Order, lignes_emprunt = OrderLine, audit_logs = AuditLog
--
-- Dates : 'AAAA-MM-JJ' pour les dates metier, 'AAAA-MM-JJ HH:MM:SS' pour les horodatages.
-- Suppression logique : colonne deleted_at (NULL = element actif).

PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,                -- password_hash() : jamais de mot de passe en clair
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    email_verifie INTEGER NOT NULL DEFAULT 0 CHECK (email_verifie IN (0, 1)),
    preferences TEXT,                           -- JSON : lignes par page, theme, alerte des retards, langue
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE adherents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero_carte TEXT NOT NULL UNIQUE,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT,
    telephone TEXT,
    adresse TEXT,
    date_inscription TEXT NOT NULL DEFAULT (date('now', 'localtime')),
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    deleted_at TEXT
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    deleted_at TEXT
);

CREATE TABLE livres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    isbn TEXT NOT NULL UNIQUE,
    titre TEXT NOT NULL,
    auteur TEXT NOT NULL,
    editeur TEXT,
    annee INTEGER CHECK (annee IS NULL OR annee BETWEEN 1450 AND 2100),
    categorie_id INTEGER NOT NULL REFERENCES categories(id),
    nb_exemplaires INTEGER NOT NULL DEFAULT 1 CHECK (nb_exemplaires >= 0),
    nb_disponibles INTEGER NOT NULL DEFAULT 1 CHECK (nb_disponibles >= 0 AND nb_disponibles <= nb_exemplaires),
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    deleted_at TEXT
);

CREATE TABLE emprunts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    adherent_id INTEGER NOT NULL REFERENCES adherents(id),
    user_id INTEGER NOT NULL REFERENCES users(id),          -- bibliothecaire qui a enregistre l'emprunt
    date_emprunt TEXT NOT NULL DEFAULT (date('now', 'localtime')),
    date_retour_prevue TEXT NOT NULL,
    date_retour_effective TEXT,
    statut TEXT NOT NULL DEFAULT 'en_cours' CHECK (statut IN ('en_cours', 'rendu', 'annule')),
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    deleted_at TEXT,
    CHECK (date_retour_prevue > date_emprunt)
);

CREATE TABLE lignes_emprunt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    emprunt_id INTEGER NOT NULL REFERENCES emprunts(id) ON DELETE CASCADE,  -- une ligne n'existe pas sans son emprunt
    livre_id INTEGER NOT NULL REFERENCES livres(id),
    quantite INTEGER NOT NULL DEFAULT 1 CHECK (quantite > 0),
    rendu INTEGER NOT NULL DEFAULT 0 CHECK (rendu IN (0, 1)),
    UNIQUE (emprunt_id, livre_id)
);

CREATE TABLE audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER REFERENCES users(id),
    action TEXT NOT NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER,
    details TEXT,                               -- JSON
    ip TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- Jetons de reinitialisation de mot de passe et de verification d'e-mail.
-- Seul le hash SHA-256 du jeton est stocke ; usage unique ; date d'expiration.
CREATE TABLE password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type TEXT NOT NULL DEFAULT 'reset' CHECK (type IN ('reset', 'verification')),
    token_hash TEXT NOT NULL,
    expiration TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- Tentatives de connexion echouees (blocage temporaire)
CREATE TABLE login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT,
    date TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- Demandes de mot de passe oublie (pour limiter le nombre)
CREATE TABLE reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT,
    date TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE INDEX idx_adherents_nom ON adherents(nom);
CREATE INDEX idx_adherents_deleted_at ON adherents(deleted_at);
CREATE INDEX idx_categories_deleted_at ON categories(deleted_at);
CREATE INDEX idx_livres_titre ON livres(titre);
CREATE INDEX idx_livres_auteur ON livres(auteur);
CREATE INDEX idx_livres_categorie_id ON livres(categorie_id);
CREATE INDEX idx_livres_deleted_at ON livres(deleted_at);
CREATE INDEX idx_emprunts_adherent_id ON emprunts(adherent_id);
CREATE INDEX idx_emprunts_user_id ON emprunts(user_id);
CREATE INDEX idx_emprunts_statut ON emprunts(statut);
CREATE INDEX idx_emprunts_date_emprunt ON emprunts(date_emprunt);
CREATE INDEX idx_emprunts_date_retour_prevue ON emprunts(date_retour_prevue);
CREATE INDEX idx_emprunts_deleted_at ON emprunts(deleted_at);
CREATE INDEX idx_lignes_emprunt_emprunt_id ON lignes_emprunt(emprunt_id);
CREATE INDEX idx_lignes_emprunt_livre_id ON lignes_emprunt(livre_id);
CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX idx_audit_logs_entite ON audit_logs(entite, entite_id);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at);
CREATE INDEX idx_password_resets_token ON password_resets(token_hash);
CREATE INDEX idx_login_attempts_email_date ON login_attempts(email, date);
CREATE INDEX idx_reset_requests_email_date ON reset_requests(email, date);
