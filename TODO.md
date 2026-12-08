# TODO - Application de gestion de bibliotheque

Projet en binome : **Miangola** et **Sandria**
Stack : **FlightPHP (MVC) + SQLite**
Reference principale : cahier des charges ITUniversity (decembre 2026) + les 10 besoins fondamentaux.

Legende :
- `[M]` = Miangola, `[S]` = Sandria, `[M+S]` = les deux ensemble
- `(N1)`, `(N2)`, `(N3)` = niveau de realisation du cahier des charges (socle, complet, avance)
- Chaque "piege a eviter" est ecrit comme une tache a verifier : on coche quand c'est garanti dans le code.


## 0. Adaptation du cahier des charges au contexte bibliotheque

| Entite du cahier | Dans notre projet        | Table SQLite      |
|------------------|--------------------------|-------------------|
| User             | Compte (personnel)       | `users`           |
| Customer         | Adherent (lecteur)       | `adherents`       |
| Category         | Categorie (genre)        | `categories`      |
| Product          | Livre (ouvrage)          | `livres`          |
| Order            | Emprunt                  | `emprunts`        |
| OrderLine        | Ligne d'emprunt          | `lignes_emprunt`  |
| AuditLog         | Journal des actions      | `audit_logs`      |

| Role du cahier  | Dans notre projet                                        |
|-----------------|----------------------------------------------------------|
| Visiteur        | Personne non connectee (accueil, connexion, inscription) |
| Utilisateur     | Bibliothecaire : enregistre les emprunts et les retours  |
| Gestionnaire    | Responsable de la bibliotheque : livres, categories, adherents, tableau de bord |
| Administrateur  | Gere les comptes et les roles                            |

Points a faire valider par le prof (ce sont nos interpretations) :
- [ ] [M+S] Emprunt = commande, adherent = client, livre = produit
- [ ] [M+S] Un bibliothecaire ne modifie/annule que les emprunts qu'il a enregistres
- [ ] [M+S] Roles qui ont acces au tableau de bord

---

## 1. Comment le binome travaille (sans s'attendre, sans conflits)

Principe : **chacun possede des fonctionnalites completes, de la base jusqu'a l'ecran** (route, controleur, modele, vues). Chacun ne modifie que **ses propres fichiers**. Les seuls fichiers communs sont crees pendant la phase 0, puis on n'y touche presque plus.

### 1.1 Qui possede quoi

| Lot | Miangola | Sandria |
|-----|----------|---------|
| Fonctionnalites | Comptes (inscription, connexion, mot de passe oublie), autorisation, profil, admin utilisateurs, **emprunts + lignes + retours**, corbeille, journal des actions | **Adherents**, **categories**, **livres**, tableau de bord, pages d'erreur, design (maquettes, charte, CSS) |
| Niveau 1 | Inscription, connexion, roles | Adherents (liste, detail, formulaire, suppression) |
| Niveau 2 | Emprunts, profil | Livres, categories, tri/recherche/filtres, tableau de bord |
| Niveau 3 | Mot de passe oublie, corbeille, journal | Historique sur les fiches detail |

Les deux lots sont independants : les emprunts de Miangola utilisent les adherents et les livres **deja presents dans le jeu de donnees de demo** (phase 0), pas les ecrans de Sandria. Le tableau de bord de Sandria lit les emprunts **dans la base** (seed), pas le code de Miangola.

### 1.2 Fichiers par personne

Miangola :
- `app/controllers/AuthController.php`, `ProfilController.php`, `AdminUserController.php`, `EmpruntController.php`, `CorbeilleController.php`, `JournalController.php`
- `app/models/User.php`, `Emprunt.php`, `LigneEmprunt.php`, `AuditLog.php`, `PasswordReset.php`, `LoginAttempt.php`
- `app/views/auth/`, `profil/`, `admin/`, `emprunts/`, `corbeille/`, `journal/`
- `app/routes/auth.php`, `profil.php`, `admin.php`, `emprunts.php`, `corbeille.php`, `journal.php`

Sandria :
- `app/controllers/AdherentController.php`, `CategorieController.php`, `LivreController.php`, `DashboardController.php`, `ErrorController.php`
- `app/models/Adherent.php`, `Categorie.php`, `Livre.php`, `Dashboard.php`
- `app/views/adherents/`, `categories/`, `livres/`, `dashboard/`, `errors/`
- `app/routes/adherents.php`, `categories.php`, `livres.php`, `dashboard.php`
- `public/css/`, `public/js/`, `docs/maquettes/`

Fichiers communs (crees en phase 0, un seul proprietaire chacun) :

| Fichier commun | Proprietaire | Contenu |
|----------------|--------------|---------|
| `public/index.php`, `app/config/bootstrap.php` | M | Chargement, connexion PDO, inclusion automatique de **tous** les fichiers `app/routes/*.php` (donc personne n'edite un fichier de routes commun) |
| `app/core/Auth.php`, `app/middlewares/*` | M | `Auth::user()`, `Auth::requireLogin()`, `Auth::requireRole(...)` |
| `app/core/Csrf.php`, `Flash.php`, `Validator.php` | M | Jeton CSRF, messages flash, validation serveur |
| `app/core/ListQuery.php` | S | Pagination, tri (liste blanche), recherche, filtres en GET |
| `app/views/layout.php`, `partials/` | S | Layout, menu, zone des messages, fil d'Ariane, composant pagination, etat vide |
| `app/config/menu.php` | S | Toutes les entrees du menu avec le role requis, ecrites **des la phase 0** (meme si l'ecran n'existe pas encore) |
| `database/schema.sql` | M | Toutes les tables, decidees **ensemble** |
| `database/seed.sql` | S | Donnees de demo pour **toutes** les tables |

### 1.3 Regles Git

- [ ] [M+S] Une branche par fonctionnalite (`m/emprunts`, `s/livres`...), jamais de travail direct sur `main`
- [ ] [M+S] On ne modifie **jamais** un fichier de l'autre. Besoin d'un changement ? On le demande a son proprietaire
- [ ] [M+S] Fichier commun : petit commit separe, annonce a l'autre, fusionne vite dans `main`
- [ ] [M+S] Changement du schema apres la phase 0 : nouveau fichier `database/migrations/AAAAMMJJ_nom.sql` (pas d'edition de `schema.sql`), annonce a l'autre
- [ ] [M+S] Chaque jour : `git pull --rebase` de `main` avant de commencer
- [ ] [M+S] Chaque fusion dans `main` est relue par l'autre (rapide) : ca evite les surprises et ca aide chacun a savoir presenter l'ensemble
- [ ] [M+S] Les fonctions transversales sont **appelees, pas recopiees** : `Auth::requireRole()`, `Csrf::check()`, `Flash::add()`, `AuditLog::log()`, `ListQuery`

### 1.4 Contrats fixes en phase 0 (pour ne pas s'attendre)

- [ ] [M] `AuditLog::log($action, $entite, $id, $details)` existe des la phase 0 (il ecrit deja dans la table). Sandria l'appelle dans ses ecrans, Miangola fait la page Journal plus tard
- [ ] [M] Tout le monde utilise `deleted_at` pour la suppression logique : la corbeille de Miangola lit les tables directement, Sandria n'a rien a ajouter
- [ ] [S] `ListQuery` et les partials (pagination, etat vide, fil d'Ariane, messages) existent des la phase 0 : Miangola les utilise pour la liste des emprunts
- [ ] [M+S] Noms des routes et des tables figes (voir 1.2 et section 2)

---

## 2. Phase 0 - Socle commun 

### 2.1 A faire ensemble [M+S] (une seance)
- [ ] [M+S] Valider le vocabulaire (section 0) et le tableau des droits par role et par action (exige par le cahier)
- [ ] [M+S] Decider le modele de donnees : attributs, types, cles, contraintes
  - `users` : id, nom, email (UNIQUE), password_hash, role (CHECK), actif, email_verifie, preferences, created_at, updated_at
  - `adherents` : id, numero_carte (UNIQUE), nom, prenom, email, telephone, adresse, date_inscription, created_at, updated_at, deleted_at
  - `categories` : id, nom (UNIQUE), description, deleted_at
  - `livres` : id, isbn (UNIQUE), titre, auteur, editeur, annee, categorie_id (FK), nb_exemplaires (CHECK >= 0), nb_disponibles (CHECK >= 0), created_at, updated_at, deleted_at
  - `emprunts` : id, adherent_id (FK), user_id (FK, qui a enregistre), date_emprunt, date_retour_prevue, date_retour_effective, statut (en_cours, rendu, annule), created_at, updated_at, deleted_at
  - `lignes_emprunt` : id, emprunt_id (FK, ON DELETE CASCADE), livre_id (FK), quantite (CHECK > 0), rendu
  - `audit_logs` : id, user_id, action, entite, entite_id, details, ip, created_at
  - `password_resets` (token hashe, expiration), `login_attempts` (email, ip, date)
- [ ] [M+S] Definir une seule regle "en retard" (ex : `statut = 'en_cours' AND date_retour_prevue < date('now')`) utilisee par la liste des emprunts ET le tableau de bord
- [ ] [M+S] Conventions : nommage, format des routes, format des commits, structure des vues

### 2.2 Miangola, en parallele
- [ ] [M] Depot Git, Composer, FlightPHP (`composer require flightphp/core`), structure MVC, `.gitignore`
- [ ] [M] Seul `public/` est expose ; la base `.sqlite` est dans `storage/`
- [ ] [M] Connexion PDO SQLite : `ERRMODE_EXCEPTION`, `PRAGMA foreign_keys = ON` a chaque connexion, requetes preparees partout
- [ ] [M] `.env` pour les secrets (non versionne) + `.env.example`
- [ ] [M] `bootstrap.php` qui inclut automatiquement tous les fichiers `app/routes/*.php`
- [ ] [M] `database/schema.sql` + index (titre, auteur, categorie_id, adherent_id, statut, date_emprunt, deleted_at)
- [ ] [M] `Auth`, middlewares (connexion requise, role requis), `Csrf`, `Flash`, `Validator`, `AuditLog::log()`
- [ ] [M] Commande pour recreer la base de zero (documentee dans le README)

### 2.3 Sandria, en parallele
- [ ok] [S] `layout.php` : en-tete, menu, zone de messages flash, pied de page
- [ ok] [S] `menu.php` : toutes les entrees avec le role requis
- [ok ] [S] Partials : pagination, etat "liste vide", fil d'Ariane, en-tete de colonne triable
- [ ok] [S] `ListQuery` : pagination SQL (`LIMIT/OFFSET` + `COUNT`), tri par liste blanche, recherche et filtres lus en GET
- [ ok] [S] Helper d'echappement `e()` (`htmlspecialchars`) utilise dans toutes les vues
- [ ok] [S] CSS de base (grille, espacements, boutons, champs, tableaux, badges, messages)
- [ ok] [S] `database/seed.sql` : un compte par role (mots de passe deja hashes), 5+ categories, 50+ livres, 30+ adherents, 60+ emprunts sur plusieurs mois dont certains en retard
- [ ok] [S] Schema du modele de donnees (image dans le depot)

### 2.4 Fin de phase 0
- [ ] [M+S] Tout fusionner dans `main`, verifier que l'appli demarre, qu'on se connecte avec un compte du seed (connexion minimale) et que le menu s'affiche
- [ ] [M+S] A partir d'ici, chacun travaille sur ses branches sans attendre l'autre

---

## 3. Lot Miangola

### 3.1 Authentification - besoin 1 (N1, puis N3)
- [ ] [M] Inscription : nom, email, mot de passe, confirmation ; le role donne est toujours Utilisateur (jamais choisi dans le formulaire)
- [ ] [M] Connexion, deconnexion (destruction de session, retour a l'accueil)
- [ ] [M] Choisir et justifier session PHP ou JWT (session conseillee pour une appli rendue cote serveur)
- [ ] [M] (N3) Mot de passe oublie par e-mail : jeton aleatoire, hashe en base, usage unique, expiration
- [ ] [M] (N3) Verification de l'adresse e-mail a l'inscription, si le temps le permet
- [ ] [M] Choisir et justifier l'outil d'envoi de mail (PHPMailer, ou mail ecrit dans un log en dev)

Pieges a eviter :
- [ ] [M] Aucun mot de passe en clair : `password_hash()` / `password_verify()`
- [ ] [M] Session et jeton avec date d'expiration (durees a sourcer)
- [ ] [M] Message generique "Email ou mot de passe incorrect" (jamais "email inconnu"), meme chose pour le mot de passe oublie
- [ ] [M] Limite de tentatives (blocage temporaire apres X echecs, table `login_attempts`)
- [ ] [M] Aucun secret dans le code : tout dans `.env`
- [ ] [M] `session_regenerate_id(true)` apres connexion ; cookie `HttpOnly`, `SameSite=Lax`

### 3.2 Autorisation - besoin 2 (N1)
- [ ] [M] Appliquer le tableau des droits dans les middlewares, par groupe de routes
- [ ] [M] Droits par action verifies dans le controleur avant chaque create/update/delete
- [ ] [M] Propriete des donnees : `WHERE user_id = ?` sur les emprunts quand l'utilisateur est bibliothecaire
- [ ] [M] Page 403 claire avec lien de retour
- [ ] [M] Ecran admin "Utilisateurs" : liste paginee, changer le role, desactiver un compte ; l'admin ne peut pas retirer son propre role admin

Pieges a eviter :
- [ ] [M] Jamais de controle uniquement cote interface : chaque route verifie le droit cote serveur
- [ ] [M] Masquer un bouton ne suffit pas : tester les URL directes
- [ ] [M] Le role vient de la session serveur, jamais du formulaire, d'un cookie ou de l'URL
- [ ] [M] Aucune route oubliee : passer en revue **tous** les fichiers `app/routes/*.php` (y compris ceux de Sandria) et verifier le middleware
- [ ] [M] Pas d'acces aux donnees d'autrui en changeant l'id
- [ ] [M] Seulement les 4 roles du cahier

### 3.3 Emprunts et lignes d'emprunt (N2) - besoins 4, 5, 6, 7
- [ ] [M] Liste des emprunts : pagination, tri, recherche (adherent, titre), filtres (statut, en retard, periode) avec `ListQuery`
- [ ] [M] Fiche emprunt : adherent, livres, dates, statut, qui l'a enregistre, actions selon le role, retour a la liste
- [ ] [M] Formulaire nouvel emprunt : choisir l'adherent, ajouter plusieurs livres, date d'emprunt = aujourd'hui et retour prevu = +14 jours par defaut (a justifier)
- [ ] [M] Verifier `nb_disponibles` et le mettre a jour dans une **transaction**
- [ ] [M] Enregistrer un retour : lignes rendues, stock remis a jour dans une transaction
- [ ] [M] Annulation / suppression d'un emprunt avec confirmation (suppression logique)
- [ ] [M] Appeler `AuditLog::log()` sur chaque creation, retour, annulation

### 3.4 Profil et parametres - besoin 9 (N2)
- [ ] [M] Une seule page "Profil et parametres" : nom, email, mot de passe, preferences (lignes par page, theme, langue si geree), notifications (alerte des retards a la connexion)
- [ ] [M] Preferences enregistrees en base (pas perdues a la deconnexion)

Pieges a eviter :
- [ ] [M] Ancien mot de passe exige pour en mettre un nouveau, + confirmation
- [ ] [M] Role non modifiable depuis le profil (un champ `role` envoye est ignore)
- [ ] [M] Changement d'email : mot de passe actuel demande (et verification par mail en N3)
- [ ] [M] Session regeneree apres changement de mot de passe
- [ ] [M] Parametres regroupes, pas eparpilles

### 3.5 Corbeille et journal - besoin 7 (N3)
- [ ] [M] Corbeille : liste des elements avec `deleted_at` rempli (adherents, livres, categories, emprunts), bouton "Restaurer"
- [ ] [M] Suppression definitive depuis la corbeille, reservee au gestionnaire/admin, avec confirmation
- [ ] [M] Page "Journal des actions" (admin) : liste paginee et filtrable de `audit_logs`
- [ ] [M] Restauration testee (supprimer puis restaurer un adherent)
- [ ] [M] Suppression definitive refusee si des donnees liees existent (pas d'orphelins)

### 3.6 Gestion globale des erreurs - besoin 10
- [ ] [M] `Flight::map('error', ...)` : page 500 propre, details dans un log, `display_errors` desactive en demo

---

## 4. Lot Sandria

### 4.1 Navigation - besoin 3
- [ ok] [S] Routes lisibles, une adresse par ecran (`/adherents`, `/adherents/@id`, `/adherents/nouveau`, `/adherents/@id/modifier`, idem livres et categories, `/tableau-de-bord`)
- [ ok] [S] Page d'accueil : visiteur = presentation + connexion ; connecte = ecran principal du role
- [ ok] [S] Page 404 via `Flight::map('notFound', ...)` avec lien vers l'accueil ; 404 aussi pour un id inexistant
- [ ok] [S] Fil d'Ariane sur les fiches et formulaires

Pieges a eviter :
- [ ok] [S] Menu different selon le role (lit `menu.php` + `Auth::user()`)
- [ok ] [S] Retour arriere toujours possible (bouton "Retour", fil d'Ariane, bouton precedent du navigateur)
- [ ok] [S] Aucun lien mort : tester tout le menu avec chaque role
- [ok ] [S] Etat garde au rafraichissement : page, tri, recherche, filtres dans l'URL
- [ ok] [S] Ecrans courants a 2 ou 3 clics maximum ; element actif du menu mis en evidence

### 4.2 Adherents (N1) - besoins 4, 5, 6, 7
- [ ok] [S] Liste : pagination, tri, recherche (nom, numero de carte), filtre (adherents avec emprunt en cours)
- [ ok] [S] Fiche : infos, emprunts en cours et passes (lecture en base avec un `JOIN`), actions selon le role
- [ ok] [S] Formulaire creation/modification
- [ ok] [S] Suppression avec confirmation (logique), refusee si emprunts en cours
- [ ok] [S] Appeler `AuditLog::log()` sur creation, modification, suppression

### 4.3 Categories et livres (N2) - besoins 4, 5, 6, 7
- [ ok] [S] Categories : liste, fiche (livres de la categorie), formulaire, suppression refusee si elle contient des livres
- [ ok] [S] Livres : liste avec tri, recherche (titre, auteur, ISBN), filtres (categorie, disponible)
- [ ok] [S] Fiche livre : categorie, exemplaires disponibles, emprunts en cours
- [ ok] [S] Formulaire livre (ISBN, annee, nb exemplaires controles cote serveur)
- [ ok] [S] Suppression logique avec confirmation (l'historique des emprunts reste lisible)
- [ ok] [S] Appeler `AuditLog::log()` sur chaque action

### 4.4 Tableau de bord - besoin 8 (N2)
- [ ok] [S] 3 a 5 indicateurs justifies : emprunts en cours, emprunts en retard, livres disponibles / total, nouveaux adherents sur la periode
- [ ok] [S] Un graphique adapte : emprunts par mois en barres ; par categorie en barres horizontales
- [ ok] [S] Choisir et justifier la librairie (ex : Chart.js)
- [ ok] [S] Choix de la periode en GET ; alertes (retards, livres sans exemplaire disponible) ; raccourcis ("Nouvel emprunt", "Ajouter un livre")

Pieges a eviter :
- [ ok] [S] Pas trop d'indicateurs (5 maximum)
- [ ok] [S] Chaque chiffre affiche sa periode et sa date de calcul
- [ ok] [S] Requetes agregees (`COUNT`, `SUM`, `GROUP BY`), pas de boucle PHP sur toutes les lignes
- [ ok] [S] Pas de camembert pour une evolution dans le temps
- [ ok] [S] Totaux identiques aux listes : meme regle "en retard" et meme filtre `deleted_at IS NULL` (section 2.1)
- [ ok] [S] Chaque indicateur cliquable vers la liste filtree

### 4.5 Retour utilisateur - besoin 10 (composants)
- [ ok] [S] Messages flash succes/erreur dans le layout, qui restent jusqu'a fermeture ou quelques secondes (valeur a sourcer)
- [ ok] [S] Bouton "Enregistrement..." desactive pendant l'envoi (script commun dans `public/js/`)
- [ ok] [S] Etat vide et indicateur de chargement (graphique)
- [ ok] [S] Pas seulement la couleur : mot ou icone texte ("Erreur :", badge "En retard")

### 4.6 Design d'interface
- [ ] [S] 2 personas (bibliothecaire au guichet, responsable) et 2 ou 3 parcours utilisateurs
- [ ] [S] Organisation du menu (tri par cartes rapide avec 2 ou 3 camarades)
- [ ] [S] Charte graphique, grille, echelle d'espacement, hierarchie typographique (sources)
- [ ] [S] Contraste minimal 4.5:1 (WCAG, a citer), zones tactiles 44x44 px minimum (a sourcer)
- [ ] [S] Mini design system et etats de chaque composant (normal, survol, focus, desactive, erreur, chargement)
- [ ] [S] Maquettes des ecrans principaux (choisir et justifier l'outil, ex : Figma ou Penpot), y compris les ecrans de Miangola
- [ ] [S] Test rapide avec 3 a 5 utilisateurs, problemes notes

### 4.7 Historique sur les fiches (N3)
- [ ] [S] Afficher sur chaque fiche les lignes de `audit_logs` de l'element (lecture seule)

---

## 5. Regles communes - chacun sur ses propres ecrans

A cocher deux fois : une colonne par personne.

| Regle (piege a eviter) | M | S |
|------------------------|---|---|
| Liste : pagination SQL, jamais tout charger | [ ] | [ ] |
| Liste : tri en SQL sur toutes les lignes, colonne en liste blanche | [ ] | [ ] |
| Liste : recherche au clic ou avec delai (~300 ms, a sourcer), pas a chaque frappe | [ ] | [ ] |
| Liste : message quand la liste est vide + bouton reinitialiser | [ ] | [ ] |
| Liste : filtres conserves au retour depuis la fiche | [ ] | [ ] |
| Detail : id inexistant ou supprime -> 404 propre | [ ] | [ ] |
| Detail : pas de N+1 (`JOIN` ou `IN (...)`, jamais de SELECT dans une boucle) | [ ] | [ ] |
| Detail : aucune donnee sensible dans la vue | [ ] | [ ] |
| Detail : actions affichees selon le role ET verifiees cote serveur | [ ] | [ ] |
| Detail : URL partageable | [ ] | [ ] |
| Formulaire : champs types (`email`, `tel`, `number`, `date`) pour le clavier mobile | [ ] | [ ] |
| Formulaire : validation serveur toujours (`Validator`) | [ ] | [ ] |
| Formulaire : messages d'erreur precis a cote du champ | [ ] | [ ] |
| Formulaire : saisie conservee apres erreur (sauf mot de passe) | [ ] | [ ] |
| Formulaire : POST + jeton CSRF en champ cache, recherche en GET | [ ] | [ ] |
| Formulaire : pas de double envoi (Post/Redirect/Get + bouton desactive) | [ ] | [ ] |
| Formulaire : boutons Annuler et Enregistrer, pas trop de champs d'un coup | [ ] | [ ] |
| Suppression : confirmation, POST, controle de droit, suppression logique | [ ] | [ ] |
| Suppression : donnees liees verifiees (pas d'orphelins, pas de cascade surprise) | [ ] | [ ] |
| Retour utilisateur : message apres chaque action, aucune erreur technique affichee | [ ] | [ ] |
| Tout affichage passe par `e()` | [ ] | [ ] |

---

## 6. Note de recherche

3 a 5 lignes par piste, au moins une source fiable. Chacun ecrit les pistes de son lot dans **son propre fichier** (`docs/recherche-miangola.md`, `docs/recherche-sandria.md`), puis on les assemble a la fin.

Miangola :
- [ ] [M] Comment stocker un mot de passe en securite ?
- [ ] [M] Session ou jeton : quelle difference ?
- [ ] [M] Authentification et autorisation : quelle difference ? Ou verifier les droits ?
- [ ] [M] Ou valider les donnees ? Comment eviter le double envoi ?
- [ ] [M] Suppression logique ou definitive ? Que devient une donnee liee ?
- [ ] [M] Quelles modifications demandent une verification supplementaire ?
- [ ] [M] Comment presenter une erreur sans detail technique ?

Sandria :
- [ ] [S] Que designe une route ? Comment traiter une adresse inexistante ?
- [ ] [S] Pagination cote client ou cote serveur ? Comment trier et filtrer sans tout charger ?
- [ ] [S] En quoi consiste le probleme N+1 ? Comment reagir a un identifiant inexistant ?
- [ ] [S] Quels indicateurs pour ce metier ? Quel graphique pour quelle donnee ?
- [ ] [S] Quels etats prevoir pour chaque ecran ?
- [ ] [S] Les 8 pistes design : persona et parcours, menu et tri par cartes, charte graphique, grille/espacement/typographie, contraste et zone tactile, design system, etats d'un composant, outils de maquette et test avec peu d'utilisateurs

Regles :
- [ ] [M+S] Justifier chaque choix technique (FlightPHP, SQLite, session, Chart.js, outil de maquette, outil de mail)
- [ ] [M+S] Chaque valeur chiffree appuyee par une source citee
- [ ] [M+S] Section "Points ouverts ou non resolus"
- [ ] [M+S] Chacun relit la partie de l'autre (pour savoir tout presenter)

---

## 7. Planning et points de synchronisation

| Etape | Miangola | Sandria | Synchro |
|-------|----------|---------|---------|
| Phase 0 | Socle technique, schema, Auth/Csrf/Flash/AuditLog | Layout, menu, ListQuery, partials, seed, CSS | Fusion dans `main`, l'appli demarre |
| Niveau 1 | Inscription, connexion, deconnexion, roles, 403 | Adherents complets, 404, accueil | Test croise : chacun teste les ecrans de l'autre |
| Niveau 2 | Emprunts, retours, profil, admin utilisateurs | Categories, livres, tableau de bord, maquettes | Comparer totaux tableau de bord / liste emprunts |
| Niveau 3 | Mot de passe oublie, corbeille, journal | Historique sur les fiches, test utilisateurs | Repetition de la demo |

- [ ] [M+S] Un point de 10 minutes par jour : ce qui est fini, ce qui bloque, fichiers communs touches

---

## 8. Integration et tests croises

Chacun teste le lot de **l'autre** (ca evite les angles morts et prepare la presentation) :
- [ ] [S] Teste le lot de Miangola : connexion, blocage apres plusieurs echecs, URL interdites par role, acces aux emprunts d'un autre bibliothecaire, double clic sur Enregistrer, profil
- [ ] [M] Teste le lot de Sandria : listes avec beaucoup de lignes, tri/filtres/recherche, liste vide, id inexistant, suppression avec donnees liees, tableau de bord sans donnees
- [ ] [M+S] Tester chaque ecran avec les 4 roles
- [ ] [M+S] Tester sur mobile (clavier, tableaux, zones tactiles)
- [ ] [M+S] Totaux du tableau de bord = totaux des listes filtrees
- [ ] [M+S] Aucune erreur PHP/SQL affichee

---

## 9. Livrables

- [ ] [M] Depot Git avec README : contexte, installation (PHP, Composer, pdo_sqlite), creation de la base, lancement (`php -S localhost:8000 -t public`), comptes de demo, tableau des droits, repartition du travail
- [ ] [M] Script SQL du schema (`database/schema.sql` + migrations)
- [ ] [S] Jeu de donnees de demonstration (`database/seed.sql`)
- [ ] [S] Maquettes de l'interface + schema du modele de donnees
- [ ] [M+S] Application fonctionnelle
- [ ] [M+S] Note de recherche assemblee avec les sources

---

## 10. Scenario de demonstration (obligatoire)

A repeter au moins deux fois, chacun doit pouvoir le faire seul, y compris sur le lot de l'autre :
- [ ] [M+S] S'inscrire
- [ ] [M+S] Creer un adherent (= client) et un emprunt (= commande) avec 2 livres
- [ ] [M+S] Filtrer une liste (emprunts en retard, livres d'une categorie)
- [ ] [M+S] Tenter une action interdite (bibliothecaire sur `/admin/utilisateurs` ou suppression d'un livre) et montrer le refus
- [ ] [M+S] Supprimer avec confirmation (et montrer la corbeille si N3 fait)
- [ ] [M+S] Consulter le tableau de bord

---

## 11. Ou sont couverts les 10 besoins

| Besoin | Proprietaire principal | Sections |
|--------|------------------------|----------|
| 1. Authentification | M | 3.1 |
| 2. Autorisation | M | 3.2, 1.2 (middlewares) |
| 3. Navigation | S | 4.1, 2.3 (menu, layout) |
| 4. Liste | M et S sur leurs ecrans | 3.3, 4.2, 4.3, 5 |
| 5. Detail | M et S sur leurs ecrans | 3.3, 4.2, 4.3, 5 |
| 6. Formulaire | M et S sur leurs ecrans | 3.3, 3.4, 4.2, 4.3, 5 |
| 7. Suppression | M et S (corbeille et journal : M) | 3.5, 4.2, 4.3, 5 |
| 8. Tableau de bord | S | 4.4 |
| 9. Profil et parametres | M | 3.4 |
| 10. Retour utilisateur | S (composants), M (erreurs globales) | 4.5, 3.6, 5 |
