<?php

namespace app\models;

use app\core\Db;

/**
 * Livre - modèle pour les livres du catalogue.
 */
class Livre
{
    public const SEUIL_STOCK_BAS = 1;

    /** Trouver un livre par ID avec sa catégorie (null si inexistant ou supprimé) */
    public static function find(int $id): ?array
    {
        return Db::one(
            'SELECT l.*, c.nom AS categorie_nom, c.deleted_at AS categorie_supprimee FROM livres l LEFT JOIN categories c ON c.id = l.categorie_id
             WHERE l.id = ? AND l.deleted_at IS NULL',
            [$id]
        );
    }

    /** Liste des livres avec filtres et pagination */
    public static function list(?string $search = null, ?int $categorieId = null, ?string $disponibilite = null, ?string $orderBy = null, ?string $orderDir = null, ?int $limit = null, ?int $offset = null): array
    {
        $where = ['l.deleted_at IS NULL'];
        $params = [];
        
        if ($search !== null && $search !== '') {
            $where[] = "(l.titre LIKE ? ESCAPE '\\' OR l.auteur LIKE ? ESCAPE '\\' OR l.isbn LIKE ? ESCAPE '\\' OR replace(l.isbn, '-', '') LIKE ? ESCAPE '\\')";
            $searchLike = "%$search%";
            array_push($params, $searchLike, $searchLike, $searchLike, '%' . addcslashes(str_replace('-', '', $search), '%_\\') . '%');
        }
        
        if ($categorieId) {
            $where[] = 'l.categorie_id = ?';
            $params[] = $categorieId;
        }
        
        if ($disponibilite === 'disponible') {
            $where[] = 'l.nb_disponibles > 0';
        } elseif ($disponibilite === 'indisponible') {
            $where[] = 'l.nb_disponibles = 0';
        } elseif ($disponibilite === 'stock_bas') {
            $where[] = 'l.nb_disponibles > 0 AND l.nb_disponibles <= ?';
            $params[] = self::SEUIL_STOCK_BAS;
        }
        
        $sql = 'SELECT l.*, c.nom AS categorie_nom FROM livres l LEFT JOIN categories c ON c.id = l.categorie_id WHERE ' . implode(' AND ', $where);
        
        if ($orderBy) {
            $sql .= " ORDER BY $orderBy " . ($orderDir === 'DESC' ? 'DESC' : 'ASC');
        }
        
        if ($limit !== null) {
            $sql .= " LIMIT $limit";
            if ($offset !== null) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return Db::all($sql, $params);
    }

    /** Compter le nombre total de livres avec filtres */
    public static function compter(?string $search = null, ?int $categorieId = null): int
    {
        $where = ['l.deleted_at IS NULL'];
        $params = [];

        if ($search !== null && $search !== '') {
            $where[] = "(l.titre LIKE ? ESCAPE '\\' OR l.auteur LIKE ? ESCAPE '\\' OR l.isbn LIKE ? ESCAPE '\\' OR replace(l.isbn, '-', '') LIKE ? ESCAPE '\\')";
            $searchLike = "%$search%";
            array_push($params, $searchLike, $searchLike, $searchLike, '%' . addcslashes(str_replace('-', '', $search), '%_\\') . '%');
        }

        if ($categorieId) {
            $where[] = 'l.categorie_id = ?';
            $params[] = $categorieId;
        }

        $sql = 'SELECT COUNT(*) FROM livres l WHERE ' . implode(' AND ', $where);
        return (int) Db::value($sql, $params);
    }

    /** Livres disponibles pour création d'emprunt */
    public static function disponibles(): array
    {
        return Db::all('SELECT l.id, l.titre, l.auteur, l.nb_disponibles FROM livres l WHERE l.deleted_at IS NULL AND l.nb_disponibles > 0 ORDER BY l.titre COLLATE NOCASE');
    }

    /** Créer un nouveau livre */
    public static function create(array $data): int
    {
        $now = Db::now();
        $fields = self::fields($data);
        return Db::insert('livres', $fields + [
            'nb_disponibles' => $fields['nb_exemplaires'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** Mettre à jour un livre */
    public static function update(int $id, array $data, int $empruntes): bool
    {
        $fields = self::fields($data);
        $fields['nb_disponibles'] = $fields['nb_exemplaires'] - $empruntes;
        return Db::update('livres', $fields + ['updated_at' => Db::now()], 'id = ?', [$id]) > 0;
    }

    /** Supprimer (soft delete) un livre */
    public static function delete(int $id): bool
    {
        return Db::update('livres', ['deleted_at' => Db::now(), 'updated_at' => Db::now()], 'id = ?', [$id]) > 0;
    }

    /** Emprunts en cours pour un livre */
    public static function empruntsEnCours(int $livreId): array
    {
        $emprunts = Db::all(
            "SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.statut, e.user_id, le.quantite,
                    a.id AS adherent_id, a.nom AS adherent_nom, a.prenom AS adherent_prenom
             FROM lignes_emprunt le
             JOIN emprunts e ON e.id = le.emprunt_id
             JOIN adherents a ON a.id = e.adherent_id
             WHERE le.livre_id = ? AND le.rendu = 0 AND e.statut = 'en_cours' AND e.deleted_at IS NULL
             ORDER BY e.date_retour_prevue",
            [$livreId]
        );
        foreach ($emprunts as &$e) {
            $e['en_retard'] = Emprunt::isOverdue($e);
        }
        unset($e);
        return $emprunts;
    }

    /** Nombre total d'emprunts pour un livre */
    public static function nbEmpruntsTotal(int $livreId): int
    {
        return (int) Db::value(
            'SELECT COUNT(DISTINCT le.emprunt_id) FROM lignes_emprunt le JOIN emprunts e ON e.id = le.emprunt_id WHERE le.livre_id = ? AND e.deleted_at IS NULL',
            [$livreId]
        );
    }

    /** Vérifier si un ISBN existe déjà */
    public static function isbnExists(string $isbn, ?int $excludeId = null): ?array
    {
        $isbn = self::normaliserIsbn($isbn);
        return Db::one("SELECT id, deleted_at FROM livres WHERE replace(isbn, '-', '') = ? AND id != ?", [$isbn, $excludeId ?? 0]);
    }

    /** Validation des données de livre */
    public static function validate(array $data, ?int $currentId = null, int $empruntes = 0): array
    {
        $errors = [];
        $year = (int) date('Y');
        
        // ISBN
        if (empty($data['isbn'])) {
            $errors['isbn'] = 'L\'ISBN est obligatoire.';
        } elseif (!self::isbnValide($data['isbn'])) {
            $errors['isbn'] = 'ISBN invalide : 10 ou 13 chiffres (tirets autorisés), clé de contrôle comprise. Ex : 978-2-07-036822-8.';
        } else {
            $other = self::isbnExists($data['isbn'], $currentId);
            if ($other) {
                $errors['isbn'] = $other['deleted_at'] 
                    ? 'Un livre avec cet ISBN est dans la corbeille : restaurez-le plutôt.' 
                    : 'Un livre avec cet ISBN existe déjà dans le catalogue.';
            }
        }
        
        // Titre
        if (empty($data['titre'])) {
            $errors['titre'] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($data['titre']) > 200) {
            $errors['titre'] = 'Le titre ne doit pas dépasser 200 caractères.';
        }
        
        // Auteur
        if (empty($data['auteur'])) {
            $errors['auteur'] = 'L\'auteur est obligatoire.';
        } elseif (mb_strlen($data['auteur']) > 150) {
            $errors['auteur'] = 'L\'auteur ne doit pas dépasser 150 caractères.';
        }
        
        // Éditeur
        if (isset($data['editeur']) && mb_strlen($data['editeur']) > 100) {
            $errors['editeur'] = 'L\'éditeur ne doit pas dépasser 100 caractères.';
        }
        
        // Année
        if (isset($data['annee']) && $data['annee'] !== '') {
            $annee = (int) $data['annee'];
            if ($annee < 1450 || $annee > $year) {
                $errors['annee'] = "L'année doit être entre 1450 et $year.";
            }
        }
        
        // Catégorie
        if (empty($data['categorie_id'])) {
            $errors['categorie_id'] = 'La catégorie est obligatoire.';
        } else {
            $categorie = Db::one('SELECT id FROM categories WHERE id = ? AND deleted_at IS NULL', [(int) $data['categorie_id']]);
            if (!$categorie) {
                $errors['categorie_id'] = 'Choisissez une catégorie de la liste.';
            }
        }
        
        // Exemplaires
        if (!isset($data['nb_exemplaires'])) {
            $errors['nb_exemplaires'] = 'Le nombre d\'exemplaires est obligatoire.';
        } else {
            $nb = (int) $data['nb_exemplaires'];
            if ($nb < 0 || $nb > 500) {
                $errors['nb_exemplaires'] = 'Le nombre d\'exemplaires doit être entre 0 et 500.';
            } elseif ($nb < $empruntes) {
                $errors['nb_exemplaires'] = "Impossible de descendre sous $empruntes : ce nombre d'exemplaires est actuellement emprunté.";
            }
        }
        
        return $errors;
    }

    /** Extraire les champs valides pour la base */
    private static function fields(array $data): array
    {
        return [
            'isbn' => trim($data['isbn']),
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'editeur' => ($data['editeur'] ?? '') !== '' ? $data['editeur'] : null,
            'annee' => ($data['annee'] ?? '') !== '' ? (int) $data['annee'] : null,
            'categorie_id' => (int) $data['categorie_id'],
            'nb_exemplaires' => (int) $data['nb_exemplaires'],
        ];
    }

    /** Normaliser un ISBN (supprimer tirets et espaces, mettre en majuscules) */
    public static function normaliserIsbn(string $isbn): string
    {
        return strtoupper(str_replace(['-', ' '], '', $isbn));
    }

    /** Vérifier la clé de contrôle d'un ISBN-10 ou ISBN-13 */
    public static function isbnValide(string $isbn): bool
    {
        $isbn = self::normaliserIsbn($isbn);
        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $digit = $isbn[$i] === 'X' ? 10 : (int) $isbn[$i];
                $sum += $digit * (10 - $i);
            }
            return $sum % 11 === 0;
        }
        if (preg_match('/^\d{13}$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 13; $i++) {
                $sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }
            return $sum % 10 === 0;
        }
        return false;
    }
}
