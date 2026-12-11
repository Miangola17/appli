-- Ajoute la table des demandes de mot de passe oublie
-- sqlite3 storage/database.sqlite < database/migrations/20261211_limite_demandes_reset.sql
CREATE TABLE IF NOT EXISTS reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT,
    date TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX IF NOT EXISTS idx_reset_requests_email_date ON reset_requests(email, date);
