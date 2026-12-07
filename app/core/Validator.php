<?php

namespace app\core;

/**
 * Validator - Validation des donnees cote serveur
 * 
 * Valide les donnees de formulaire selon des regles predefinies
 */
class Validator
{
    /**
     * Donnees a valider
     */
    private array $data;

    /**
     * Erreurs de validation
     */
    private array $errors = [];

    /**
     * Cree une nouvelle instance de validateur
     * 
     * @param array $data Les donnees a valider
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Valide un champ requis
     * 
     * @param string $field Le nom du champ
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function required(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field] = "Le champ \"$label\" est requis.";
        }
        
        return $this;
    }

    /**
     * Valide un email
     * 
     * @param string $field Le nom du champ
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function email(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && !empty(trim($this->data[$field]))) {
            if (!filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = "Le champ \"$label\" doit etre une adresse email valide.";
            }
        }
        
        return $this;
    }

    /**
     * Valide la longueur minimale
     * 
     * @param string $field Le nom du champ
     * @param int $min La longueur minimale
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function minLength(string $field, int $min, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field] = "Le champ \"$label\" doit contenir au moins $min caracteres.";
        }
        
        return $this;
    }

    /**
     * Valide la longueur maximale
     * 
     * @param string $field Le nom du champ
     * @param int $max La longueur maximale
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function maxLength(string $field, int $max, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field] = "Le champ \"$label\" ne doit pas depasser $max caracteres.";
        }
        
        return $this;
    }

    /**
     * Valide qu'un champ correspond a un autre (ex: confirmation de mot de passe)
     * 
     * @param string $field Le nom du champ
     * @param string $matchField Le champ a correspondre
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function match(string $field, string $matchField, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && isset($this->data[$matchField])) {
            if ($this->data[$field] !== $this->data[$matchField]) {
                $this->errors[$field] = "Le champ \"$label\" doit correspondre au champ \"$matchField\".";
            }
        }
        
        return $this;
    }

    /**
     * Valide un nombre
     * 
     * @param string $field Le nom du champ
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function numeric(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = "Le champ \"$label\" doit etre un nombre.";
        }
        
        return $this;
    }

    /**
     * Valide un entier
     * 
     * @param string $field Le nom du champ
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function integer(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_INT)) {
            $this->errors[$field] = "Le champ \"$label\" doit etre un entier.";
        }
        
        return $this;
    }

    /**
     * Valide une valeur minimale (pour les nombres)
     * 
     * @param string $field Le nom du champ
     * @param int $min La valeur minimale
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function min(string $field, int $min, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && is_numeric($this->data[$field]) && $this->data[$field] < $min) {
            $this->errors[$field] = "Le champ \"$label\" doit etre au moins $min.";
        }
        
        return $this;
    }

    /**
     * Valide une valeur maximale (pour les nombres)
     * 
     * @param string $field Le nom du champ
     * @param int $max La valeur maximale
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function max(string $field, int $max, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && is_numeric($this->data[$field]) && $this->data[$field] > $max) {
            $this->errors[$field] = "Le champ \"$label\" ne doit pas depasser $max.";
        }
        
        return $this;
    }

    /**
     * Valide qu'une valeur est dans une liste
     * 
     * @param string $field Le nom du champ
     * @param array $allowed Les valeurs autorisees
     * @param string $label Le label affiche pour le champ
     * @return self
     */
    public function in(string $field, array $allowed, string $label = ''): self
    {
        $label = $label ?: $field;
        
        if (isset($this->data[$field]) && !in_array($this->data[$field], $allowed, true)) {
            $this->errors[$field] = "Le champ \"$label\" doit etre l'une de ces valeurs : " . implode(', ', $allowed) . '.';
        }
        
        return $this;
    }

    /**
     * Valide un champ avec une regle personnalisee
     * 
     * @param string $field Le nom du champ
     * @param callable $callback La fonction de validation (retourne true si valide)
     * @param string $message Le message d'erreur personnalise
     * @return self
     */
    public function custom(string $field, callable $callback, string $message): self
    {
        if (isset($this->data[$field]) && !$callback($this->data[$field])) {
            $this->errors[$field] = $message;
        }
        
        return $this;
    }

    /**
     * Verifie si la validation a reussi
     * 
     * @return bool
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Verifie si la validation a echoue
     * 
     * @return bool
     */
    public function fails(): bool
    {
        return !$this->passes();
    }

    /**
     * Recupere toutes les erreurs
     * 
     * @return array
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Recupere l'erreur pour un champ specifique
     * 
     * @param string $field Le nom du champ
     * @return string|null
     */
    public function error(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }

    /**
     * Ajoute une erreur personnalisee
     * 
     * @param string $field Le nom du champ
     * @param string $message Le message d'erreur
     * @return self
     */
    public function addError(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }
}
