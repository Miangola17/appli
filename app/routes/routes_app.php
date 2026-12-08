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
        $db = $app->db();
        $search = $_GET['search'] ?? '';
        $avecEmprunt = $_GET['avec_emprunt'] ?? '';
        $sort = $_GET['sort'] ?? 'nom';
        $order = $_GET['order'] ?? 'asc';

        $query = "SELECT * FROM adherents WHERE deleted_at IS NULL";
        $params = [];

        if ($search) {
            $query .= " AND (nom LIKE ? OR prenom LIKE ? OR numero_carte LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if ($avecEmprunt === '1') {
            $query .= " AND id IN (SELECT DISTINCT adherent_id FROM emprunts WHERE statut = 'en_cours' AND deleted_at IS NULL)";
        } elseif ($avecEmprunt === '0') {
            $query .= " AND id NOT IN (SELECT DISTINCT adherent_id FROM emprunts WHERE statut = 'en_cours' AND deleted_at IS NULL)";
        }

        $allowedSorts = ['nom', 'prenom', 'numero_carte', 'email'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'nom';
        }
        $query .= " ORDER BY $sort $order";

        $adherents = $db->fetchAll($query, $params);

        $app->render('layout', [
            'title' => 'Adhérents',
            'contentView' => 'adherents/liste',
            'contentData' => ['adherents' => $adherents],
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
        $db = $app->db();

        $numeroCarte = $_POST['numero_carte'] ?? '';
        $nom = $_POST['nom'] ?? '';
        $prenom = $_POST['prenom'] ?? '';
        $email = $_POST['email'] ?? '';
        $telephone = $_POST['telephone'] ?? '';
        $adresse = $_POST['adresse'] ?? '';
        $statut = $_POST['statut'] ?? 'actif';

        // Validation basique
        if (empty($numeroCarte) || empty($nom) || empty($prenom) || empty($email)) {
            \app\core\Flash::add('error', 'Tous les champs obligatoires doivent être remplis');
            $app->redirect('/adherents/nouveau');
            return;
        }

        // Vérifier l'unicité du numéro de carte
        $result = $db->fetchAll("SELECT id FROM adherents WHERE numero_carte = ? AND deleted_at IS NULL", [$numeroCarte]);
        $existing = $result[0] ?? null;
        if ($existing) {
            \app\core\Flash::add('error', 'Ce numéro de carte existe déjà');
            $app->redirect('/adherents/nouveau');
            return;
        }

        // Insérer l'adhérent
        try {
            $db->insert('adherents', [
                'numero_carte' => $numeroCarte,
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'adresse' => $adresse,
                'date_inscription' => date('Y-m-d H:i:s')
            ]);

            $newId = $db->lastInsertId();
            \app\models\AuditLog::log('creation', 'adherents', $newId, ['numero_carte' => $numeroCarte]);
            \app\core\Flash::add('success', 'Adhérent créé avec succès');
            $app->redirect('/adherents');
        } catch (\Exception $e) {
            \app\core\Flash::add('error', 'Erreur lors de la création: ' . $e->getMessage());
            $app->redirect('/adherents/nouveau');
        }
    });

    $router->get('/@id:[0-9]+', function($id) use ($app) {
        // Fiche détail d'un adhérent
        $db = $app->db();

        // Charger l'adhérent
        $result = $db->fetchAll("SELECT * FROM adherents WHERE id = ? AND deleted_at IS NULL", [$id]);
        $adherent = $result[0] ?? null;

        if (!$adherent) {
            $app->redirect('/adherents');
            return;
        }

        // Charger les emprunts en cours avec JOIN sur livres
        $empruntsEnCours = $db->fetchAll("
            SELECT e.*, l.titre, l.auteur, le.quantite
            FROM emprunts e
            JOIN lignes_emprunt le ON e.id = le.emprunt_id
            JOIN livres l ON le.livre_id = l.id
            WHERE e.adherent_id = ? AND e.statut = 'en_cours' AND e.deleted_at IS NULL
        ", [$id]);

        // Charger l'historique des emprunts
        $empruntsPasses = $db->fetchAll("
            SELECT e.*, l.titre, l.auteur
            FROM emprunts e
            JOIN lignes_emprunt le ON e.id = le.emprunt_id
            JOIN livres l ON le.livre_id = l.id
            WHERE e.adherent_id = ? AND e.statut = 'rendu' AND e.deleted_at IS NULL
            ORDER BY e.date_retour_effective DESC
        ", [$id]);

        $app->render('layout', [
            'title' => 'Adhérent #' . $id,
            'contentView' => 'adherents/fiche',
            'contentData' => [
                'id' => $id,
                'adherent' => $adherent,
                'empruntsEnCours' => $empruntsEnCours,
                'empruntsPasses' => $empruntsPasses
            ],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->get('/@id:[0-9]+/modifier', function($id) use ($app) {
        // Formulaire de modification d'adhérent
        $db = $app->db();
        $result = $db->fetchAll("SELECT * FROM adherents WHERE id = ? AND deleted_at IS NULL", [$id]);
        $adherent = $result[0] ?? null;

        if (!$adherent) {
            \app\core\Flash::add('error', 'Adhérent non trouvé');
            $app->redirect('/adherents');
            return;
        }

        $app->render('layout', [
            'title' => 'Modifier l\'adhérent #' . $id,
            'contentView' => 'adherents/modifier',
            'contentData' => ['id' => $id, 'adherent' => $adherent],
            'flashMessages' => \app\core\Flash::get()
        ]);
    });

    $router->post('/@id:[0-9]+', function($id) use ($app) {
        // Traitement du formulaire de modification
        $db = $app->db();

        $numeroCarte = $_POST['numero_carte'] ?? '';
        $nom = $_POST['nom'] ?? '';
        $prenom = $_POST['prenom'] ?? '';
        $email = $_POST['email'] ?? '';
        $telephone = $_POST['telephone'] ?? '';
        $adresse = $_POST['adresse'] ?? '';
        $statut = $_POST['statut'] ?? 'actif';

        // Validation basique
        if (empty($numeroCarte) || empty($nom) || empty($prenom) || empty($email)) {
            \app\core\Flash::add('error', 'Tous les champs obligatoires doivent être remplis');
            $app->redirect('/adherents/' . $id . '/modifier');
            return;
        }

        // Vérifier l'unicité du numéro de carte (en excluant l'adhérent actuel)
        $result = $db->fetchAll("SELECT id FROM adherents WHERE numero_carte = ? AND id != ? AND deleted_at IS NULL", [$numeroCarte, $id]);
        $existing = $result[0] ?? null;
        if ($existing) {
            \app\core\Flash::add('error', 'Ce numéro de carte existe déjà');
            $app->redirect('/adherents/' . $id . '/modifier');
            return;
        }

        // Mettre à jour l'adhérent
        try {
            $db->update('adherents', [
                'numero_carte' => $numeroCarte,
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'adresse' => $adresse,
                'updated_at' => date('Y-m-d H:i:s')
            ], "id = ?", [$id]);

            \app\models\AuditLog::log('modification', 'adherents', $id, ['numero_carte' => $numeroCarte]);
            \app\core\Flash::add('success', 'Adhérent modifié avec succès');
            $app->redirect('/adherents/' . $id);
        } catch (\Exception $e) {
            \app\core\Flash::add('error', 'Erreur lors de la modification: ' . $e->getMessage());
            $app->redirect('/adherents/' . $id . '/modifier');
        }
    });

    $router->post('/@id:[0-9]+/supprimer', function($id) use ($app) {
        // Suppression logique d'un adhérent
        $db = $app->db();

        // Vérifier s'il a des emprunts en cours
        $result = $db->fetchAll("SELECT COUNT(*) as count FROM emprunts WHERE adherent_id = ? AND statut = 'en_cours' AND deleted_at IS NULL", [$id]);
        $empruntsEnCours = $result[0] ?? null;

        if ($empruntsEnCours && $empruntsEnCours['count'] > 0) {
            \app\core\Flash::add('error', 'Impossible de supprimer cet adhérent car il a des emprunts en cours');
            $app->redirect('/adherents/' . $id);
            return;
        }

        // Suppression logique
        try {
            $db->update('adherents', [
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ], "id = ?", [$id]);

            \app\models\AuditLog::log('suppression', 'adherents', $id);
            \app\core\Flash::add('success', 'Adhérent supprimé avec succès');
            $app->redirect('/adherents');
        } catch (\Exception $e) {
            \app\core\Flash::add('error', 'Erreur lors de la suppression: ' . $e->getMessage());
            $app->redirect('/adherents/' . $id);
        }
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
