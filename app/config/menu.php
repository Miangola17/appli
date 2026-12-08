<?php

/**
 * Menu principal, regroupe par activite. Chaque entree indique le role MINIMUM
 * (utilisateur < gestionnaire < administrateur) : le layout n'affiche que ce que
 * l'utilisateur a le droit d'ouvrir. Les routes reverifient les droits cote serveur.
 */
return [
    [
        'section' => 'Pilotage',
        'items' => [
            ['label' => 'Tableau de bord', 'url' => '/tableau-de-bord', 'role' => 'gestionnaire', 'icon' => '▦'],
        ],
    ],
    [
        'section' => 'Guichet',
        'items' => [
            ['label' => 'Nouvel emprunt', 'url' => '/emprunts/nouveau', 'role' => 'utilisateur', 'icon' => '＋', 'exact' => true],
            ['label' => 'Emprunts', 'url' => '/emprunts', 'role' => 'utilisateur', 'icon' => '⇄'],
            ['label' => 'Adhérents', 'url' => '/adherents', 'role' => 'utilisateur', 'icon' => '☺'],
        ],
    ],
    [
        'section' => 'Catalogue',
        'items' => [
            ['label' => 'Livres', 'url' => '/livres', 'role' => 'utilisateur', 'icon' => '▤'],
            ['label' => 'Catégories', 'url' => '/categories', 'role' => 'utilisateur', 'icon' => '◫'],
        ],
    ],
    [
        'section' => 'Administration',
        'items' => [
            ['label' => 'Corbeille', 'url' => '/corbeille', 'role' => 'gestionnaire', 'icon' => '⌫'],
            ['label' => 'Comptes du personnel', 'url' => '/admin/utilisateurs', 'role' => 'administrateur', 'icon' => '⚙'],
            ['label' => 'Journal des actions', 'url' => '/journal', 'role' => 'administrateur', 'icon' => '☰'],
        ],
    ],
];
