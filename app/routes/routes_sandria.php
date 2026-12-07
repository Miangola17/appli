<?php

use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// Page d'accueil adaptée selon le rôle
$router->get('/', function() use ($app) {
    $user = \app\core\Auth::user();

    if ($user === null) {
        // Visiteur non connecté: présentation + connexion
        $app->render('layout', [
            'title' => 'Accueil',
            'contentView' => 'home/visiteur',
            'contentData' => [],
            'flashMessages' => \app\core\Flash::get()
        ]);
    } else {
        // Utilisateur connecté: écran principal selon le rôle
        $role = $user['role'] ?? 'visiteur';

        switch ($role) {
            case 'administrateur':
            case 'gestionnaire':
                // Redirection vers le tableau de bord
                $app->redirect('/tableau-de-bord');
                break;
            case 'utilisateur':
                // Redirection vers les emprunts
                $app->redirect('/emprunts');
                break;
            case 'visiteur':
            default:
                // Page d'accueil par défaut
                $app->render('layout', [
                    'title' => 'Accueil',
                    'contentView' => 'home/accueil',
                    'contentData' => [],
                    'flashMessages' => \app\core\Flash::get()
                ]);
                break;
        }
    }
});

// Routes pour les adhérents
$router->group('/adherents', function() use ($router, $app) {
    $router->get('/', function() use ($app) {
        // Liste des adhérents avec pagination, tri, recherche
        $app->render('layout', [
            'title' => 'Adhérents',
            'contentView' => 'adherents/liste',
            'contentData' => [],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->get('/nouveau', function() use ($app) {
        // Formulaire de création d'adhérent
        $app->render('layout', [
            'title' => 'Nouvel adhérent',
            'contentView' => 'adherents/creer',
            'contentData' => [],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->post('/', function() use ($app) {
        // Traitement du formulaire de création
        // TODO: validation et insertion en base
        \app\core\Flash::add('success', 'Adhérent créé avec succès');
        $app->redirect('/adherents');
    });

    $router->get('/@id:[0-9]+', function($id) use ($app) {
        // Fiche détail d'un adhérent
        $app->render('layout', [
            'title' => 'Adhérent #' . $id,
            'contentView' => 'adherents/fiche',
            'contentData' => ['id' => $id],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->get('/@id:[0-9]+/modifier', function($id) use ($app) {
        // Formulaire de modification d'adhérent
        $app->render('layout', [
            'title' => 'Modifier l\'adhérent #' . $id,
            'contentView' => 'adherents/modifier',
            'contentData' => ['id' => $id],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->post('/@id:[0-9]+', function($id) use ($app) {
        // Traitement du formulaire de modification
        // TODO: validation et mise à jour en base
        \app\core\Flash::add('success', 'Adhérent modifié avec succès');
        $app->redirect('/adherents/' . $id);
    });

    $router->post('/@id:[0-9]+/supprimer', function($id) use ($app) {
        // Suppression logique d'un adhérent
        // TODO: vérifier s'il a des emprunts en cours
        \app\core\Flash::add('success', 'Adhérent supprimé avec succès');
        $app->redirect('/adherents');
    });
});

// Routes pour les livres
$router->group('/livres', function() use ($router, $app) {
    $router->get('/', function() use ($app) {
        // Liste des livres avec pagination, tri, recherche
        $app->render('layout', [
            'title' => 'Livres',
            'contentView' => 'livres/liste',
            'contentData' => [],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->get('/nouveau', function() use ($app) {
        // Formulaire de création de livre
        $app->render('layout', [
            'title' => 'Nouveau livre',
            'contentView' => 'livres/creer',
            'contentData' => [],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->post('/', function() use ($app) {
        // Traitement du formulaire de création
        \app\core\Flash::add('success', 'Livre créé avec succès');
        $app->redirect('/livres');
    });

    $router->get('/@id:[0-9]+', function($id) use ($app) {
        // Fiche détail d'un livre
        $app->render('layout', [
            'title' => 'Livre #' . $id,
            'contentView' => 'livres/fiche',
            'contentData' => ['id' => $id],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->get('/@id:[0-9]+/modifier', function($id) use ($app) {
        // Formulaire de modification de livre
        $app->render('layout', [
            'title' => 'Modifier le livre #' . $id,
            'contentView' => 'livres/modifier',
            'contentData' => ['id' => $id],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->post('/@id:[0-9]+', function($id) use ($app) {
        // Traitement du formulaire de modification
        \app\core\Flash::add('success', 'Livre modifié avec succès');
        $app->redirect('/livres/' . $id);
    });

    $router->post('/@id:[0-9]+/supprimer', function($id) use ($app) {
        // Suppression logique d'un livre
        \app\core\Flash::add('success', 'Livre supprimé avec succès');
        $app->redirect('/livres');
    });
});

// Routes pour les catégories
$router->group('/categories', function() use ($router, $app) {
    $router->get('/', function() use ($app) {
        // Liste des catégories
        $app->render('layout', [
            'title' => 'Catégories',
            'contentView' => 'categories/liste',
            'contentData' => [],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->get('/nouveau', function() use ($app) {
        // Formulaire de création de catégorie
        $app->render('layout', [
            'title' => 'Nouvelle catégorie',
            'contentView' => 'categories/creer',
            'contentData' => [],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->post('/', function() use ($app) {
        // Traitement du formulaire de création
        \app\core\Flash::add('success', 'Catégorie créée avec succès');
        $app->redirect('/categories');
    });

    $router->get('/@id:[0-9]+', function($id) use ($app) {
        // Fiche détail d'une catégorie
        $app->render('layout', [
            'title' => 'Catégorie #' . $id,
            'contentView' => 'categories/fiche',
            'contentData' => ['id' => $id],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->get('/@id:[0-9]+/modifier', function($id) use ($app) {
        // Formulaire de modification de catégorie
        $app->render('layout', [
            'title' => 'Modifier la catégorie #' . $id,
            'contentView' => 'categories/modifier',
            'contentData' => ['id' => $id],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->post('/@id:[0-9]+', function($id) use ($app) {
        // Traitement du formulaire de modification
        \app\core\Flash::add('success', 'Catégorie modifiée avec succès');
        $app->redirect('/categories/' . $id);
    });

    $router->post('/@id:[0-9]+/supprimer', function($id) use ($app) {
        // Suppression logique d'une catégorie
        \app\core\Flash::add('success', 'Catégorie supprimée avec succès');
        $app->redirect('/categories');
    });
});

// Route pour le tableau de bord
$router->get('/tableau-de-bord', function() use ($app) {
    $app->render('layout', [
        'title' => 'Tableau de bord',
        'contentView' => 'dashboard/index',
        'contentData' => [],
        'flashMessages' => \app\core\Flash::get()
    ]);
});
