<?php

/**
 * Configuration du menu de l'application
 * Chaque entrée a : label, url, role (optionnel)
 * Si role est null ou absent, l'entrée est visible par tous
 * 
 * Rôles : 'visiteur', 'utilisateur', 'gestionnaire', 'administrateur'
 */

return [
    // Pages accessibles à tous (visiteurs inclus)
    [
        'label' => 'Accueil',
        'url' => '/',
        'role' => null,
    ],

    // Pages pour les visiteurs uniquement
    [
        'label' => 'Connexion',
        'url' => '/connexion',
        'role' => 'visiteur',
    ],
    [
        'label' => 'Inscription',
        'url' => '/inscription',
        'role' => 'visiteur',
    ],

    // Pages pour les utilisateurs connectés (bibliothécaires)
    [
        'label' => 'Emprunts',
        'url' => '/emprunts',
        'role' => 'utilisateur',
    ],
    [
        'label' => 'Nouvel emprunt',
        'url' => '/emprunts/nouveau',
        'role' => 'utilisateur',
    ],
    [
        'label' => 'Profil',
        'url' => '/profil',
        'role' => 'utilisateur',
    ],

    // Pages pour les gestionnaires
    [
        'label' => 'Tableau de bord',
        'url' => '/tableau-de-bord',
        'role' => 'gestionnaire',
    ],
    [
        'label' => 'Adhérents',
        'url' => '/adherents',
        'role' => 'gestionnaire',
    ],
    [
        'label' => 'Livres',
        'url' => '/livres',
        'role' => 'gestionnaire',
    ],
    [
        'label' => 'Catégories',
        'url' => '/categories',
        'role' => 'gestionnaire',
    ],
    [
        'label' => 'Corbeille',
        'url' => '/corbeille',
        'role' => 'gestionnaire',
    ],

    // Pages pour les administrateurs uniquement
    [
        'label' => 'Utilisateurs',
        'url' => '/admin/utilisateurs',
        'role' => 'administrateur',
    ],
    [
        'label' => 'Journal des actions',
        'url' => '/journal',
        'role' => 'administrateur',
    ],

    // Déconnexion (tous les utilisateurs connectés)
    [
        'label' => 'Déconnexion',
        'url' => '/deconnexion',
        'role' => 'utilisateur',
    ],
    [
        'label' => 'Déconnexion',
        'url' => '/deconnexion',
        'role' => 'gestionnaire',
    ],
    [
        'label' => 'Déconnexion',
        'url' => '/deconnexion',
        'role' => 'administrateur',
    ],
];
