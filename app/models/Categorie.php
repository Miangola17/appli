<?php

namespace app\models;

use app\core\Db;

/**
 * Categorie - modèle pour les catégories de livres.
 */
class Categorie
{
    /** Trouver une catégorie par ID (null si inexistante ou supprimée) */
    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    /** Liste des catégories avec comptage de livres */
    public static function listWithStats(?string $search = null, ?string $orderBy = null, ?string $orderDir = null, ?int $limit = null, ?int $offset = null): array
    {
        $where = 'c.deleted_at IS NULL';
        $params = [];
        
        if ($search !== null && $search !== '') {
            $where .= " AND (c.nom LIKE ? ESCAPE '\\' OR c.description LIKE ? ESCAPE '\\')";
            $params = ["%$search%", "%$search%"];
        }
        
        $sql = 'SELECT c.*,
                (SELECT COUNT(*) FROM livres l WHERE l.categorie_id = c.id AND l.deleted_at IS NULL) AS nb_livres,
                (SELECT COALESCE(SUM(l.nb_disponibles), 0) FROM livres l WHERE l.categorie_id = c.id AND l.deleted_at IS NULL) AS nb_disponibles
         FROM categories c WHERE ' . $where;
        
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

    /** Créer une nouvelle catégorie */
    public static function create(string $nom, ?string $description = null): int
    {
        $now = Db::now();
        return Db::insert('categories', [
            'nom' => $nom,
            'description' => $description,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** Mettre à jour une catégorie */
    public static function update(int $id, string $nom, ?string $description = null): bool
    {
        return Db::update('categories', [
            'nom' => $nom,
            'description' => $description,
            'updated_at' => Db::now(),
        ], 'id = ?', [$id]) > 0;
    }

    /** Supprimer (soft delete) une catégorie */
    public static function delete(int $id): bool
    {
        return Db::update('categories', [
            'deleted_at' => Db::now(),
            'updated_at' => Db::now(),
        ], 'id = ?', [$id]) > 0;
    }

    /** Vérifier si une catégorie a des livres actifs */
    public static function hasLivres(int $id): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM livres WHERE categorie_id = ? AND deleted_at IS NULL', [$id]) > 0;
    }

    /** Statistiques de livres pour une catégorie */
    public static function stats(int $id): ?array
    {
        return Db::one(
            'SELECT COUNT(*) AS nb_livres, COALESCE(SUM(nb_exemplaires), 0) AS nb_exemplaires, COALESCE(SUM(nb_disponibles), 0) AS nb_disponibles
             FROM livres WHERE categorie_id = ? AND deleted_at IS NULL',
            [$id]
        );
    }

    /** Liste des livres d'une catégorie (limité) */
    public static function livres(int $id, int $limit = 50): array
    {
        return Db::all(
            'SELECT id, titre, auteur, annee, nb_exemplaires, nb_disponibles FROM livres
             WHERE categorie_id = ? AND deleted_at IS NULL ORDER BY titre COLLATE NOCASE LIMIT ?',
            [$id, $limit]
        );
    }

    /** Validation des données de catégorie */
    public static function validate(array $data, ?int $currentId = null): array
    {
        $errors = [];
        
        if (empty($data['nom'])) {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['nom']) > 80) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 80 caractères.';
        } else {
            $other = Db::one('SELECT id, deleted_at FROM categories WHERE lower(nom) = lower(?) AND id != ?', [$data['nom'], $currentId ?? 0]);
            if ($other) {
                $errors['nom'] = $other['deleted_at'] 
                    ? 'Une catégorie de ce nom est dans la corbeille : restaurez-la plutôt.' 
                    : 'Une catégorie porte déjà ce nom.';
            }
        }
        
        if (isset($data['description']) && mb_strlen($data['description']) > 500) {
            $errors['description'] = 'La description ne doit pas dépasser 500 caractères.';
        }
        
        return $errors;
    }

    /** Liste simple des catégories (pour select) */
    public static function listForSelect(): array
    {
        return Db::all('SELECT id, nom FROM categories WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE');
    }
}
