<?php

namespace app\core;

/**
 * Validator - validation cote serveur (toujours, meme si le navigateur valide deja).
 *
 * - Une seule erreur par champ : la premiere regle qui echoue.
 * - Les regles autres que required() ignorent un champ vide (champ facultatif).
 *
 *   $v = (new Validator($data))->required('email', 'E-mail')->email('email', 'E-mail');
 *   if ($v->fails()) { ... $v->errors() ... }
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    private function value(string $field): string
    {
        $v = $this->data[$field] ?? '';
        return is_scalar($v) ? trim((string) $v) : '';
    }

    /** La regle s'applique-t-elle ? (pas deja en erreur, et champ rempli) */
    private function applies(string $field): bool
    {
        return !isset($this->errors[$field]) && $this->value($field) !== '';
    }

    private function fail(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->fail($field, "« $label » est obligatoire.");
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        if ($this->applies($field) && !filter_var($this->value($field), FILTER_VALIDATE_EMAIL)) {
            $this->fail($field, "« $label » doit être une adresse e-mail valide (ex : nom@domaine.mg).");
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        if ($this->applies($field) && mb_strlen($this->value($field)) < $min) {
            $this->fail($field, "« $label » doit contenir au moins $min caractères.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        if ($this->applies($field) && mb_strlen($this->value($field)) > $max) {
            $this->fail($field, "« $label » ne doit pas dépasser $max caractères.");
        }
        return $this;
    }

    /** $field doit etre identique a $otherField (confirmation de mot de passe) */
    public function match(string $field, string $otherField, string $label): self
    {
        if ($this->applies($field) && $this->value($field) !== $this->value($otherField)) {
            $this->fail($field, "« $label » ne correspond pas.");
        }
        return $this;
    }

    public function integer(string $field, string $label, ?int $min = null, ?int $max = null): self
    {
        if (!$this->applies($field)) {
            return $this;
        }
        $value = $this->value($field);
        if (!preg_match('/^-?\d+$/', $value)) {
            return $this->fail($field, "« $label » doit être un nombre entier.");
        }
        if ($min !== null && (int) $value < $min) {
            return $this->fail($field, "« $label » doit être supérieur ou égal à $min.");
        }
        if ($max !== null && (int) $value > $max) {
            return $this->fail($field, "« $label » doit être inférieur ou égal à $max.");
        }
        return $this;
    }

    /** Date au format AAAA-MM-JJ (format envoye par <input type="date">) */
    public function date(string $field, string $label): self
    {
        if ($this->applies($field)) {
            $value = $this->value($field);
            $d = \DateTime::createFromFormat('Y-m-d', $value);
            if (!$d || $d->format('Y-m-d') !== $value) {
                $this->fail($field, "« $label » doit être une date valide.");
            }
        }
        return $this;
    }

    public function regex(string $field, string $pattern, string $message): self
    {
        if ($this->applies($field) && !preg_match($pattern, $this->value($field))) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        if ($this->applies($field) && !in_array($this->value($field), array_map('strval', $allowed), true)) {
            $this->fail($field, "« $label » contient une valeur non autorisée.");
        }
        return $this;
    }

    /** Regle personnalisee : $callback retourne true si la valeur est valide */
    public function custom(string $field, callable $callback, string $message): self
    {
        if ($this->applies($field) && !$callback($this->value($field))) {
            $this->fail($field, $message);
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        return $this->fail($field, $message);
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function error(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }
}
