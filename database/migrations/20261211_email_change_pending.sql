-- Adresse de remplacement en attente de verification; l'adresse de connexion reste inchangee jusque-la.
ALTER TABLE users ADD COLUMN pending_email TEXT;

CREATE UNIQUE INDEX IF NOT EXISTS idx_users_pending_email_unique
    ON users(lower(pending_email))
    WHERE pending_email IS NOT NULL;
