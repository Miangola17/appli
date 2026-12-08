<?php

namespace app\core;

/**
 * ListQuery - pagination, tri, recherche et filtres d'une liste, cote serveur.
 *
 * - Tout l'etat de la liste est dans l'URL (GET) : rafraichir, partager le lien
 *   ou revenir en arriere conserve page, tri, recherche et filtres.
 * - Pagination en SQL (COUNT + LIMIT/OFFSET) : on ne charge jamais toute la table.
 * - Tri en SQL sur toutes les lignes, colonne choisie dans une liste blanche
 *   (le nom de colonne n'est jamais recopie depuis l'URL).
 *
 * Exemple :
 *   $list = new ListQuery('livres', ['titre' => 'l.titre', 'auteur' => 'l.auteur'], 'titre');
 *   $rows = $list->fetch('SELECT l.*', 'FROM livres l WHERE l.deleted_at IS NULL', []);
 */
class ListQuery
{
    public const PER_PAGE_CHOICES = [10, 25, 50, 100];

    private array $query;
    private string $path;
    private array $sorts;
    private string $sort;
    private string $direction;
    private int $page;
    private int $perPage;
    private int $total = 0;

    /**
     * @param string $name        nom de la liste (sert a memoriser l'etat pour le bouton "Retour a la liste")
     * @param array  $sorts       cle d'URL => expression SQL autorisee
     * @param string $defaultSort cle de tri par defaut
     */
    public function __construct(string $name, array $sorts, string $defaultSort, string $defaultDirection = 'asc')
    {
        $this->query = $_GET;
        $this->path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
        $this->sorts = $sorts;

        $sort = $this->get('tri');
        $this->sort = array_key_exists($sort, $sorts) ? $sort : $defaultSort;
        $direction = strtolower($this->get('ordre'));
        $this->direction = in_array($direction, ['asc', 'desc'], true) ? $direction : $defaultDirection;

        $this->page = max(1, (int) $this->get('page', '1'));
        $perPage = (int) $this->get('par_page', (string) Auth::preference('per_page', 25));
        $this->perPage = in_array($perPage, self::PER_PAGE_CHOICES, true) ? $perPage : 25;

        // Memorise l'URL complete pour le lien "Retour a la liste" des fiches
        $_SESSION['_list_state'][$name] = $_SERVER['REQUEST_URI'] ?? $this->path;
    }

    /** URL memorisee d'une liste (avec ses filtres), ou URL par defaut */
    public static function backUrl(string $name, string $default): string
    {
        $url = $_SESSION['_list_state'][$name] ?? $default;
        return str_starts_with($url, '/') ? $url : $default;
    }

    /** Lit un parametre GET sous forme de chaine nettoyee */
    public function get(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    /** Parametre GET limite a une liste de valeurs autorisees */
    public function choice(string $key, array $allowed, string $default = ''): string
    {
        $value = $this->get($key);
        return in_array($value, $allowed, true) ? $value : $default;
    }

    /** Parametre GET de type date AAAA-MM-JJ valide, sinon '' */
    public function date(string $key): string
    {
        $value = $this->get($key);
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return ($d && $d->format('Y-m-d') === $value) ? $value : '';
    }

    /** Parametre GET entier positif, sinon null */
    public function int(string $key): ?int
    {
        $value = $this->get($key);
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    public function search(): string
    {
        return mb_substr($this->get('q'), 0, 100);
    }

    /** Motif LIKE echappe pour la recherche */
    public function like(): string
    {
        return '%' . addcslashes($this->search(), '%_\\') . '%';
    }

    /**
     * Execute la requete paginee.
     *
     * @param string $select   partie SELECT (ex : 'SELECT l.*, c.nom AS categorie')
     * @param string $fromWhere partie FROM ... WHERE ... (sans ORDER BY ni LIMIT)
     */
    public function fetch(string $select, string $fromWhere, array $params = []): array
    {
        $this->total = (int) Db::value('SELECT COUNT(*) ' . $fromWhere, $params);
        $this->page = min($this->page, $this->totalPages());
        $offset = ($this->page - 1) * $this->perPage;
        // Le sens s'applique a chaque colonne de l'expression (ex : "nom, prenom")
        $dir = strtoupper($this->direction);
        $order = implode(', ', array_map(fn ($col) => trim($col) . ' ' . $dir, explode(',', $this->sorts[$this->sort])));
        $sql = sprintf('%s %s ORDER BY %s LIMIT %d OFFSET %d', $select, $fromWhere, $order, $this->perPage, $offset);
        return Db::all($sql, $params);
    }

    public function total(): int
    {
        return $this->total;
    }

    public function page(): int
    {
        return $this->page;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function totalPages(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function sort(): string
    {
        return $this->sort;
    }

    public function direction(): string
    {
        return $this->direction;
    }

    /** Vrai si au moins un filtre ou une recherche est actif */
    public function isFiltered(array $filterKeys): bool
    {
        foreach (array_merge(['q'], $filterKeys) as $key) {
            if ($this->get($key) !== '') {
                return true;
            }
        }
        return false;
    }

    /** Construit l'URL de la liste en remplacant certains parametres (null = supprimer) */
    public function url(array $overrides = []): string
    {
        $params = array_merge($this->query, $overrides);
        $params = array_filter($params, fn ($v) => $v !== null && $v !== '');
        return $this->path . ($params ? '?' . http_build_query($params) : '');
    }

    /** URL de tri pour un en-tete de colonne (inverse le sens si deja trie) */
    public function sortUrl(string $key): string
    {
        $direction = ($this->sort === $key && $this->direction === 'asc') ? 'desc' : 'asc';
        return $this->url(['tri' => $key, 'ordre' => $direction, 'page' => null]);
    }

    public function resetUrl(): string
    {
        return $this->path;
    }

    /** Texte "Affichage de 1 a 25 sur 120" */
    public function summary(): string
    {
        if ($this->total === 0) {
            return 'Aucun résultat';
        }
        $from = ($this->page - 1) * $this->perPage + 1;
        $to = min($this->total, $this->page * $this->perPage);
        return sprintf('%d à %d sur %d', $from, $to, $this->total);
    }
}
