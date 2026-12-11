CREATE TABLE IF NOT EXISTS emprunt_statut_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    emprunt_id INTEGER NOT NULL REFERENCES emprunts(id) ON DELETE CASCADE,
    ancien_statut TEXT CHECK (ancien_statut IS NULL OR ancien_statut IN ('en_cours', 'rendu', 'annule')),
    nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('en_cours', 'rendu', 'annule')),
    user_id INTEGER NOT NULL REFERENCES users(id),
    created_at TEXT NOT NULL,
    CHECK (ancien_statut IS NULL OR ancien_statut <> nouveau_statut)
);

CREATE INDEX IF NOT EXISTS idx_emprunt_statut_history_emprunt_date
    ON emprunt_statut_history (emprunt_id, created_at, id);
