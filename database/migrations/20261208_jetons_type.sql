-- Migration pour une base creee avec l'ancien schema (avant le 08/12/2026).
-- Les jetons de verification d'e-mail et de reinitialisation partageaient la meme table
-- sans distinction : un nouveau jeton de reinitialisation ecrasait le jeton de verification.
-- Application : sqlite3 storage/database.sqlite < database/migrations/20261208_jetons_type.sql
ALTER TABLE password_resets ADD COLUMN type TEXT NOT NULL DEFAULT 'reset';
CREATE INDEX IF NOT EXISTS idx_password_resets_token ON password_resets(token_hash);
CREATE INDEX IF NOT EXISTS idx_emprunts_user_id ON emprunts(user_id);
CREATE INDEX IF NOT EXISTS idx_lignes_emprunt_livre_id ON lignes_emprunt(livre_id);
