<?php

/**
 * ListQuery - Classe pour gérer la pagination, le tri, la recherche et les filtres
 * 
 * Cette classe construit des requêtes SQL avec:
 * - Pagination (LIMIT/OFFSET + COUNT)
 * - Tri par liste blanche (colonnes autorisées)
 * - Recherche (LIKE sur plusieurs colonnes)
 * - Filtres lus depuis les paramètres GET
 */

class ListQuery
{
    private string $baseQuery;
    private string $countQuery;
    private array $sortableColumns;
    private array $searchableColumns;
    private array $filterableColumns;
    private array $params;
    private int $page;
    private int $perPage;
    private ?string $sort;
    private string $sortDirection;
    private ?string $search;
    private array $filters;
    private int $totalItems;
    private int $totalPages;

    /**
     * Constructeur
     *
     * @param string $baseQuery Requête SQL de base (sans ORDER BY, LIMIT, OFFSET)
     * @param array $sortableColumns Liste des colonnes triables (liste blanche)
     * @param array $searchableColumns Liste des colonnes pour la recherche (optionnel)
     * @param array $filterableColumns Liste des colonnes filtrables avec leurs types (optionnel)
     * @param array $params Paramètres GET (par défaut $_GET)
     */
    public function __construct(
        string $baseQuery,
        array $sortableColumns = [],
        array $searchableColumns = [],
        array $filterableColumns = [],
        array $params = []
    ) {
        $this->baseQuery = $baseQuery;
        $this->sortableColumns = $sortableColumns;
        $this->searchableColumns = $searchableColumns;
        $this->filterableColumns = $filterableColumns;
        $this->params = $params ?: $_GET;
        
        // Paramètres de pagination
        $this->page = max(1, (int)($this->params['page'] ?? 1));
        $this->perPage = max(1, min(100, (int)($this->params['per_page'] ?? 25)));
        
        // Paramètres de tri
        $this->sort = $this->params['sort'] ?? null;
        $this->sortDirection = strtolower($this->params['direction'] ?? 'asc');
        $this->sortDirection = in_array($this->sortDirection, ['asc', 'desc']) ? $this->sortDirection : 'asc';
        
        // Vérifier que la colonne de tri est autorisée
        if ($this->sort && !in_array($this->sort, $this->sortableColumns, true)) {
            $this->sort = null;
        }
        
        // Paramètre de recherche
        $this->search = !empty($this->params['search']) ? trim($this->params['search']) : null;
        
        // Paramètres de filtre
        $this->filters = [];
        foreach ($this->filterableColumns as $column => $type) {
            if (isset($this->params[$column]) && $this->params[$column] !== '') {
                $this->filters[$column] = $this->params[$column];
            }
        }
        
        // Construire la requête COUNT
        $this->countQuery = $this->buildCountQuery();
    }

    /**
     * Construit la requête COUNT pour le total
     */
    private function buildCountQuery(): string
    {
        // Extraire la partie FROM de la requête de base
        if (preg_match('/FROM\s+(.+)/is', $this->baseQuery, $matches)) {
            return 'SELECT COUNT(*) AS total ' . $matches[0];
        }
        
        // Fallback: envelopper la requête
        return "SELECT COUNT(*) AS total FROM ({$this->baseQuery}) AS subquery";
    }

    /**
     * Construit la clause WHERE pour la recherche
     */
    private function buildSearchClause(): string
    {
        if (!$this->search || empty($this->searchableColumns)) {
            return '';
        }
        
        $conditions = [];
        foreach ($this->searchableColumns as $column) {
            $conditions[] = "{$column} LIKE :search";
        }
        
        return ' AND (' . implode(' OR ', $conditions) . ')';
    }

    /**
     * Construit la clause WHERE pour les filtres
     */
    private function buildFilterClause(): string
    {
        if (empty($this->filters)) {
            return '';
        }
        
        $conditions = [];
        foreach ($this->filters as $column => $value) {
            $type = $this->filterableColumns[$column] ?? 'string';
            
            switch ($type) {
                case 'date':
                case 'datetime':
                    if (str_contains($value, '|')) {
                        // Plage de dates
                        [$start, $end] = explode('|', $value);
                        if ($start) {
                            $conditions[] = "{$column} >= :filter_{$column}_start";
                        }
                        if ($end) {
                            $conditions[] = "{$column} <= :filter_{$column}_end";
                        }
                    } else {
                        $conditions[] = "{$column} = :filter_{$column}";
                    }
                    break;
                case 'number':
                    if (str_contains($value, '|')) {
                        [$min, $max] = explode('|', $value);
                        if ($min) {
                            $conditions[] = "{$column} >= :filter_{$column}_min";
                        }
                        if ($max) {
                            $conditions[] = "{$column} <= :filter_{$column}_max";
                        }
                    } else {
                        $conditions[] = "{$column} = :filter_{$column}";
                    }
                    break;
                case 'boolean':
                    $conditions[] = "{$column} = :filter_{$column}";
                    break;
                default:
                    $conditions[] = "{$column} = :filter_{$column}";
                    break;
            }
        }
        
        return $conditions ? ' AND ' . implode(' AND ', $conditions) : '';
    }

    /**
     * Construit la clause ORDER BY
     */
    private function buildOrderByClause(): string
    {
        if (!$this->sort) {
            return '';
        }
        
        return " ORDER BY {$this->sort} {$this->sortDirection}";
    }

    /**
     * Construit la clause LIMIT/OFFSET
     */
    private function buildLimitOffsetClause(): string
    {
        $offset = ($this->page - 1) * $this->perPage;
        return " LIMIT {$this->perPage} OFFSET {$offset}";
    }

    /**
     * Retourne la requête SQL complète avec pagination, tri, recherche et filtres
     */
    public function getQuery(): string
    {
        $query = $this->baseQuery;
        
        // Ajouter WHERE si nécessaire
        $whereClauses = [];
        $searchClause = $this->buildSearchClause();
        $filterClause = $this->buildFilterClause();
        
        if ($searchClause || $filterClause) {
            if (!str_contains(strtoupper($query), ' WHERE ')) {
                $query .= ' WHERE 1=1';
            }
            $query .= $searchClause . $filterClause;
        }
        
        // Ajouter ORDER BY
        $query .= $this->buildOrderByClause();
        
        // Ajouter LIMIT/OFFSET
        $query .= $this->buildLimitOffsetClause();
        
        return $query;
    }

    /**
     * Retourne la requête COUNT
     */
    public function getCountQuery(): string
    {
        $query = $this->countQuery;
        
        // Ajouter WHERE si nécessaire
        $whereClauses = [];
        $searchClause = $this->buildSearchClause();
        $filterClause = $this->buildFilterClause();
        
        if ($searchClause || $filterClause) {
            if (!str_contains(strtoupper($query), ' WHERE ')) {
                $query .= ' WHERE 1=1';
            }
            $query .= $searchClause . $filterClause;
        }
        
        return $query;
    }

    /**
     * Retourne les paramètres pour PDO
     */
    public function getParams(): array
    {
        $params = [];
        
        // Paramètre de recherche
        if ($this->search) {
            $params[':search'] = "%{$this->search}%";
        }
        
        // Paramètres de filtre
        foreach ($this->filters as $column => $value) {
            $type = $this->filterableColumns[$column] ?? 'string';
            
            switch ($type) {
                case 'date':
                case 'datetime':
                    if (str_contains($value, '|')) {
                        [$start, $end] = explode('|', $value);
                        if ($start) {
                            $params[":filter_{$column}_start"] = $start;
                        }
                        if ($end) {
                            $params[":filter_{$column}_end"] = $end;
                        }
                    } else {
                        $params[":filter_{$column}"] = $value;
                    }
                    break;
                case 'number':
                    if (str_contains($value, '|')) {
                        [$min, $max] = explode('|', $value);
                        if ($min) {
                            $params[":filter_{$column}_min"] = (int)$min;
                        }
                        if ($max) {
                            $params[":filter_{$column}_max"] = (int)$max;
                        }
                    } else {
                        $params[":filter_{$column}"] = (int)$value;
                    }
                    break;
                case 'boolean':
                    $params[":filter_{$column}"] = (bool)$value;
                    break;
                default:
                    $params[":filter_{$column}"] = $value;
                    break;
            }
        }
        
        return $params;
    }

    /**
     * Exécute la requête et retourne les résultats
     */
    public function execute(PDO $pdo): array
    {
        $stmt = $pdo->prepare($this->getQuery());
        $stmt->execute($this->getParams());
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compte le nombre total d'éléments
     */
    public function count(PDO $pdo): int
    {
        $stmt = $pdo->prepare($this->getCountQuery());
        $stmt->execute($this->getParams());
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->totalItems = (int)($result['total'] ?? 0);
        $this->totalPages = max(1, (int)ceil($this->totalItems / $this->perPage));
        return $this->totalItems;
    }

    /**
     * Getters
     */
    public function getPage(): int
    {
        return $this->page;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getSort(): ?string
    {
        return $this->sort;
    }

    public function getSortDirection(): string
    {
        return $this->sortDirection;
    }

    public function getSearch(): ?string
    {
        return $this->search;
    }

    public function getFilters(): array
    {
        return $this->filters;
    }

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    public function getTotalPages(): int
    {
        return $this->totalPages;
    }

    /**
     * Retourne les données pour le partial de pagination
     */
    public function getPaginationData(): array
    {
        return [
            'currentPage' => $this->page,
            'totalPages' => $this->totalPages,
            'baseUrl' => $_SERVER['REQUEST_URI'] ?? '/',
            'queryParams' => $this->params,
        ];
    }

    /**
     * Retourne les données pour le partial d'en-tête triable
     */
    public function getSortableHeaderData(string $column): array
    {
        return [
            'column' => $column,
            'currentSort' => $this->sort,
            'currentDirection' => $this->sortDirection,
            'queryParams' => $this->params,
        ];
    }
}
