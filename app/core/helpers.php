<?php

/**
 * Fonctions utilitaires disponibles dans toutes les vues.
 */

use app\core\Auth;
use app\core\Csrf;
use app\core\Form;
use app\core\I18n;

/** Echappement HTML : tout affichage de donnee passe par e() */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tr(string $text): string
{
    return I18n::translate($text);
}

/** Champ cache contenant le jeton CSRF */
function csrf_field(): string
{
    return Csrf::field();
}

/** Numero unique du formulaire, pour ne pas enregistrer deux fois si on reessaie */
function envoi_field(): string
{
    return '<input type="hidden" name="_envoi" value="' . bin2hex(random_bytes(16)) . '">';
}

/** Valeur saisie precedemment (apres une erreur), sinon valeur par defaut */
function old(string $key, $default = '')
{
    return Form::old($key, $default);
}

/** Message d'erreur d'un champ, ou null */
function field_error(string $key): ?string
{
    return Form::error($key);
}

/** Attributs a ajouter a un champ en erreur (classe + lien vers le message) */
function field_attrs(string $key): string
{
    if (Form::error($key) === null) {
        return '';
    }
    return ' aria-invalid="true" aria-describedby="err-' . e($key) . '"';
}

/** Message d'erreur affiche sous le champ */
function field_message(string $key): string
{
    $error = Form::error($key);
    if ($error === null) {
        return '';
    }
    return '<p class="field-error" id="err-' . e($key) . '"><span aria-hidden="true">⚠</span> ' . e($error) . '</p>';
}

/** Date AAAA-MM-JJ (ou date-heure) affichee en JJ/MM/AAAA */
function date_fr(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    return date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $ts);
}

function nombre(int|float|null $n): string
{
    return number_format((float) $n, 0, ',', ' ');
}

/** Le role courant est-il au moins $role ? */
function can(string $role): bool
{
    return Auth::atLeast($role);
}

function role_label(?string $role): string
{
    return Auth::roleLabel($role);
}

/** Badge de statut d'emprunt : texte + couleur (jamais la couleur seule) */
function badge_emprunt(array $emprunt): string
{
    if (($emprunt['statut'] ?? '') === 'en_cours' && !empty($emprunt['en_retard'])) {
        return '<span class="badge badge--danger">⚠ En retard</span>';
    }
    return match ($emprunt['statut'] ?? '') {
        'en_cours' => '<span class="badge badge--info">En cours</span>',
        'rendu' => '<span class="badge badge--success">✓ Rendu</span>',
        'annule' => '<span class="badge badge--muted">✕ Annulé</span>',
        default => '<span class="badge">' . e($emprunt['statut'] ?? '') . '</span>',
    };
}

/** Lien d'en-tete de colonne triable */
function sort_link(\app\core\ListQuery $list, string $key, string $label): string
{
    $active = $list->sort() === $key;
    $arrow = $active ? ($list->direction() === 'asc' ? ' ▲' : ' ▼') : '';
    $aria = $active ? ' aria-sort="' . ($list->direction() === 'asc' ? 'ascending' : 'descending') . '"' : '';
    return '<a class="sort-link' . ($active ? ' is-active' : '') . '" href="' . e($list->sortUrl($key)) . '"' . $aria . '>'
        . e($label) . '<span aria-hidden="true">' . $arrow . '</span></a>';
}

/** Libelle lisible d'une action du journal */
function action_label(string $action): string
{
    return [
        'creation' => 'Création',
        'modification' => 'Modification',
        'suppression' => 'Mise à la corbeille',
        'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive',
        'retour' => 'Retour',
        'annulation' => 'Annulation',
        'connexion' => 'Connexion',
        'connexion_echouee' => 'Connexion échouée',
        'deconnexion' => 'Déconnexion',
        'inscription' => 'Inscription',
        'changement_role' => 'Changement de rôle',
        'activation' => 'Activation',
        'desactivation' => 'Désactivation',
        'mot_de_passe' => 'Mot de passe',
    ][$action] ?? ucfirst(str_replace('_', ' ', $action));
}

function entity_label(string $entity): string
{
    return [
        'adherent' => 'Adhérent',
        'livre' => 'Livre',
        'categorie' => 'Catégorie',
        'emprunt' => 'Emprunt',
        'user' => 'Compte',
    ][$entity] ?? ucfirst($entity);
}
