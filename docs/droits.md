# Droits par rôle et par action

Rôles du cahier des charges et leur sens dans la bibliothèque :

| Rôle | Dans le projet |
|---|---|
| Visiteur | Personne non connectée |
| Utilisateur | **Bibliothécaire** au guichet : enregistre les emprunts et les retours, inscrit les lecteurs |
| Gestionnaire | Responsable : catalogue, suppressions, tableau de bord, corbeille |
| Administrateur | Comptes du personnel, rôles, journal, suppression définitive |

Hiérarchie : Bibliothécaire < Gestionnaire < Administrateur. Une inscription donne toujours le rôle Bibliothécaire.

| Écran / action | Visiteur | Bibliothécaire | Gestionnaire | Admin | Vérifié dans |
|---|:-:|:-:|:-:|:-:|---|
| Accueil visiteur, connexion, inscription, mot de passe oublié | ✓ | – | – | – | routes publiques |
| Profil et paramètres (le sien) | | ✓ | ✓ | ✓ | `routes/profile.php` |
| Liste / fiche livres et catégories | | ✓ | ✓ | ✓ | `routes/livres.php`, `categories.php` |
| Créer / modifier / supprimer livre ou catégorie | | | ✓ | ✓ | route + `allow('gestionnaire')` |
| Liste / fiche / création / modification adhérent | | ✓ | ✓ | ✓ | `routes/adherents.php` |
| Supprimer un adhérent (corbeille) | | | ✓ | ✓ | `AdherentController::delete` |
| Liste et fiche des emprunts | | les siens | tous | tous | `Emprunt::ownershipSql()` |
| Nouvel emprunt | | ✓ | ✓ | ✓ | `routes/emprunt.php` |
| Retour, annulation d'un emprunt | | les siens | tous | tous | `Emprunt::canManage()` |
| Supprimer un emprunt terminé (corbeille) | | | ✓ | ✓ | `EmpruntController::delete` |
| Tableau de bord | | | ✓ | ✓ | `routes/dashboard.php` |
| Corbeille : consulter, restaurer | | | ✓ | ✓ | `routes/trash.php` |
| Corbeille : suppression définitive | | | | ✓ | `TrashController::destroy` |
| Comptes du personnel (rôle, activation) | | | | ✓ (pas le sien) | `routes/admin.php` |
| Journal des actions | | | | ✓ | `routes/audit.php` |

Règles :
- Un emprunt d'un autre bibliothécaire répond **404** (on ne révèle pas son existence) ; une action interdite répond **403** avec un message clair.
- Un compte dont l'adresse e-mail n'est pas vérifiée peut consulter, mais pas enregistrer ni modifier (`EmailVerifieMiddleware`). Son profil reste accessible.
- Le menu n'affiche que les écrans autorisés, mais chaque route revérifie le droit côté serveur (tester les URL directes).
- L'administrateur ne peut ni changer son propre rôle ni désactiver son propre compte.
