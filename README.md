# Bibliothèque — application de gestion

Application web de gestion d'une bibliothèque (prêts, catalogue, lecteurs), réalisée en binôme par **Miangola** et **Sandria** (ITUniversity, décembre 2026).
Stack : **FlightPHP 3 (MVC) + SQLite**, rendu côté serveur, sans framework JavaScript.

| Cahier des charges | Dans l'application | Table |
|---|---|---|
| User | Compte du personnel | `users` |
| Customer | Adhérent (lecteur) | `adherents` |
| Category | Catégorie (genre) | `categories` |
| Product | Livre | `livres` |
| Order | Emprunt | `emprunts` |
| OrderLine | Ligne d'emprunt (un livre, une quantité) | `lignes_emprunt` |
| AuditLog | Journal des actions | `audit_logs` |

## Installation

Prérequis : PHP 8.1 ou plus avec les extensions `pdo_sqlite` et `mbstring`, Composer.

```bash
composer install
cp app/config/config_sample.php app/config/config.php
cp .env.example .env            # puis ajuster si besoin
php database/reset.php          # crée storage/database.sqlite (schéma + données de démo)
composer start                  # = php -S localhost:8000 -t public
```

Ouvrir http://localhost:8000.

### Recréer la base de zéro

```bash
php database/reset.php           # demande confirmation, efface la base, recharge schema.sql puis seed.sql
php database/reset.php --force   # sans confirmation
php database/reset.php --vide    # schéma + migrations, sans données
```

Le script n'a pas besoin de l'outil `sqlite3`. Les dates du jeu de démonstration sont **relatives au jour du chargement** (`date('now', '-10 days')`) : relancer le script avant une démonstration pour avoir des retards et des périodes réalistes.
Une base créée avec l'ancien schéma peut être mise à jour sans perte avec les fichiers de `database/migrations/`, dans l'ordre des dates.

Le script de réinitialisation applique les migrations de l'historique des statuts et du changement d'adresse e-mail. Pour une base déjà existante, appliquer chaque migration non encore appliquée une seule fois, depuis la racine du projet. Les statuts antérieurs à la migration de l'historique ne sont pas reconstitués.

```bash
sqlite3 storage/database.sqlite < database/migrations/20261211_emprunt_statut_history.sql
sqlite3 storage/database.sqlite < database/migrations/20261211_email_change_pending.sql
```

Le changement d'adresse reste en attente dans `users.pending_email` jusqu'à l'utilisation du lien de vérification; l'adresse existante continue de servir à la connexion entre-temps.

## Comptes de démonstration

Mot de passe commun : **`password123`**

| Rôle | E-mail |
|---|---|
| Administrateur | admin@gmail.com |
| Gestionnaire | gestionnaire@gmail.com |
| Bibliothécaire (utilisateur) | bibliothecaire@gmail.com |
| Utilisateur (test) | utilisateur@gmail.com |

Données : 9 catégories, 57 livres, 40 adhérents, 112 emprunts sur 12 mois (en cours, en retard, rendus, annulés), 1 à 3 livres par emprunt.
Les e-mails (vérification d'adresse, mot de passe oublié) sont écrits dans `log/emails.log` en développement.

## Droits par rôle

Hiérarchie : **Bibliothécaire < Gestionnaire < Administrateur** (chaque rôle a les droits du précédent). Détail : [docs/droits.md](docs/droits.md).

| Action | Visiteur | Bibliothécaire | Gestionnaire | Administrateur |
|---|:-:|:-:|:-:|:-:|
| Accueil, connexion, inscription, mot de passe oublié | ✓ | | | |
| Consulter livres et catégories | | ✓ | ✓ | ✓ |
| Consulter, créer, modifier un adhérent | | ✓ | ✓ | ✓ |
| Enregistrer un emprunt, un retour, annuler un emprunt | | ✓ (les siens) | ✓ (tous) | ✓ (tous) |
| Supprimer (corbeille) un adhérent, un emprunt terminé | | | ✓ | ✓ |
| Créer, modifier, supprimer livres et catégories | | | ✓ | ✓ |
| Tableau de bord, corbeille (restaurer) | | | ✓ | ✓ |
| Suppression définitive depuis la corbeille | | | | ✓ |
| Comptes du personnel (rôles, désactivation), journal des actions | | | | ✓ |

Chaque route est protégée par un middleware (`RoleMiddleware`) et les actions sensibles sont revérifiées dans le contrôleur. Le rôle est relu en base à chaque requête : il ne vient jamais d'un formulaire, d'un cookie ou de l'URL.

## Choix techniques

- **FlightPHP** : micro-framework MVC léger, routes lisibles, adapté à la taille du projet.
- **SQLite** : un seul fichier, aucune installation de serveur, clés étrangères activées à chaque connexion (`PRAGMA foreign_keys = ON`).
- **Session PHP plutôt que JWT** : l'application est rendue côté serveur et n'expose pas d'API ; la session permet la déconnexion immédiate et la désactivation d'un compte. Cookie `HttpOnly`, `SameSite=Lax`, identifiant régénéré à la connexion et au changement de mot de passe, expiration après 30 min d'inactivité (OWASP Session Management Cheat Sheet).
- **Mots de passe** : `password_hash()` / `password_verify()` (bcrypt), 8 caractères minimum ; blocage temporaire après 5 échecs en 15 minutes ; message d'erreur générique. Mot de passe oublié : 3 demandes au maximum par adresse en 15 minutes.
- **Jetons (mot de passe oublié, vérification d'e-mail)** : aléatoires (`random_bytes`), seul leur hash SHA-256 est stocké, usage unique, expiration (1 h / 24 h).
- **Envoi de mail** : écrit dans `log/emails.log` (pas de serveur SMTP en développement) ; `MailService` est le seul point à changer pour utiliser PHPMailer.
- **CSRF** : jeton de session dans chaque formulaire POST.
- **Graphiques** : barres en HTML/CSS générées côté serveur, sans bibliothèque externe : rien à télécharger, fonctionne hors ligne, données lisibles par un lecteur d'écran (tableau caché). Barres verticales pour l'évolution dans le temps, barres horizontales pour comparer les catégories (pas de camembert).
- **Règle unique « en retard »** : `statut = 'en_cours' AND date_retour_prevue < aujourd'hui` (`Emprunt::overdueSql()`), utilisée par la liste, les fiches et le tableau de bord : les totaux sont identiques.
- **Suppression logique** (`deleted_at`) partout ; suppression définitive refusée si des données dépendent de l'élément (pas d'orphelin). Les lignes d'un emprunt sont supprimées avec lui (elles n'ont pas de sens seules).
- **Stock** : création, retour et annulation d'un emprunt se font dans une **transaction** ; le stock est décrémenté par une mise à jour conditionnelle (`nb_disponibles >= quantité`) pour éviter de prêter deux fois le dernier exemplaire.

## Structure

```
app/
  config/        bootstrap (session, erreurs, routes), config, services (PDO), menu par rôle
  controllers/   un contrôleur par domaine (BaseController : CSRF, droits, rendu)
  core/          Auth, Csrf, Db, Env, Flash, Form (saisie + erreurs après redirection),
                 ListQuery (pagination/tri/recherche en SQL), Validator, View, helpers (e(), ...)
  middlewares/   AuthMiddleware, RoleMiddleware
  models/        AuditLog, Emprunt (règles métier des emprunts)
  routes/        un fichier par domaine, tous chargés automatiquement
  services/      MailService
  views/         layout + une vue par écran, partials (pagination, état vide, historique)
database/        schema.sql, seed.sql, migrations/, reset.php
public/          index.php, assets/css/app.css, assets/js/app.js
```

## Mode démonstration

Dans `.env`, `APP_DEBUG=false` : aucune trace technique n'est affichée (page 500 générique), les détails sont dans `log/php-errors.log`. `APP_DEBUG=true` active Tracy pour le développement.
