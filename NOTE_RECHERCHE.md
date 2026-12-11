# Note de recherche — Application de gestion de bibliothèque

**Projet :** Application de gestion de bibliothèque (emprunts, catalogue, lecteurs)  
**Binôme :** Miangola (ETU004039) et Sandria (ETU004361)  
**Date :** Décembre 2026  
**Stack :** FlightPHP 3 (MVC) + SQLite  

---

## 1. Choix du framework : FlightPHP

**Pourquoi FlightPHP ?**

FlightPHP est un micro-framework PHP léger qui convient parfaitement à la taille de ce projet. Contrairement à des frameworks plus lourds comme Laravel ou Symfony, FlightPHP offre :

- Une syntaxe simple et expressive pour définir les routes
- Une structure MVC claire sans boilerplate excessif
- Une courbe d'apprentissage rapide adaptée à un projet universitaire
- Une communauté active et une documentation claire

**Sources :**
- Documentation officielle FlightPHP : https://flightphp.com/learn
- Comparaison des micro-frameworks PHP : https://www.slant.co/topics/4670/~best-php-microframeworks

---

## 2. Choix de la base de données : SQLite

**Pourquoi SQLite ?**

SQLite a été choisi pour sa simplicité de déploiement :

- Un seul fichier `database.sqlite`, pas de serveur à installer
- Idéal pour des applications de taille petite à moyenne
- Supporte les clés étrangères (`PRAGMA foreign_keys = ON`)
- Facile à sauvegarder et à migrer
- Adapté à un environnement de développement et de démonstration

**Sources :**
- Documentation SQLite : https://www.sqlite.org/docs.html
- "When to use SQLite" : https://www.sqlite.org/whentouse.html

---

## 3. Gestion des sessions vs JWT

**Pourquoi les sessions PHP ?**

L'application est rendue côté serveur et n'expose pas d'API REST publique. Les sessions PHP sont donc plus adaptées que JWT :

- Déconnexion immédiate possible (suppression de la session côté serveur)
- Désactivation d'un compte effective immédiatement
- Cookie `HttpOnly`, `SameSite=Lax` pour la sécurité
- Régénération de l'identifiant de session à la connexion et au changement de mot de passe
- Expiration après 30 minutes d'inactivité (OWASP Session Management Cheat Sheet)

**Sources :**
- OWASP Session Management Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
- PHP Session documentation : https://www.php.net/manual/en/book.session.php

---

## 4. Hachage des mots de passe

**Méthode :** `password_hash()` / `password_verify()` (bcrypt)

- Algorithme bcrypt par défaut de PHP
- Coût de hachage par défaut (10)
- Minimum 8 caractères requis
- Blocage temporaire après 5 échecs en 15 minutes
- Message d'erreur générique pour éviter l'énumération de comptes

**Sources :**
- PHP password_hash documentation : https://www.php.net/manual/en/function.password-hash.php
- OWASP Password Storage Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html

---

## 5. Protection CSRF

**Méthode :** Jeton de session dans chaque formulaire POST

- Un jeton unique généré pour chaque session
- Le jeton est inclus dans chaque formulaire via `csrf_field()`
- Vérification côté serveur avant traitement
- Régénération du jeton après chaque soumission réussie

**Sources :**
- OWASP CSRF Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html

---

## 6. Jetons à usage unique (mot de passe oublié, vérification e-mail)

**Méthode :**

- Génération avec `random_bytes()` (cryptographiquement sécurisé)
- Seul le hash SHA-256 du jeton est stocké en base
- Usage unique : le jeton est invalidé après utilisation
- Expiration : 1 heure pour mot de passe oublié, 24 heures pour vérification e-mail
- Limite de 3 demandes par adresse en 15 minutes (mot de passe oublié)

**Sources :**
- PHP random_bytes documentation : https://www.php.net/manual/en/function.random-bytes.php
- OWASP Forgot Password Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html

---

## 7. Suppression logique

**Pourquoi `deleted_at` au lieu d'une suppression définitive ?**

- Possibilité de restaurer des éléments supprimés par erreur
- Traçabilité complète des actions (corbeille)
- Protection contre la suppression accidentelle de données liées
- Conformité aux bonnes pratiques de gestion de données

**Règle :** La suppression définitive est réservée à l'administrateur depuis la corbeille.

**Sources :**
- "Soft Deletes pattern" : https://enterprisecraftsmanship.com/posts/soft-delete-pattern/

---

## 8. Gestion du stock et transactions

**Problème :** Éviter de prêter deux fois le dernier exemplaire d'un livre.

**Solution :**

- Toutes les opérations de création, retour et annulation d'emprunt sont dans une **transaction**
- Le stock est décrémenté par une mise à jour conditionnelle : `nb_disponibles >= quantité`
- Si la condition échoue, la transaction est annulée et une erreur est affichée

**Sources :**
- SQLite Transaction documentation : https://www.sqlite.org/lang_transaction.html
- "Optimistic locking pattern" : https://www.martinfowler.com/eaaCatalog/optimisticOfflineLock.html

---

## 9. Graphiques sans bibliothèque externe

**Pourquoi des graphiques en HTML/CSS générés côté serveur ?**

- Aucune dépendance JavaScript externe
- Fonctionne hors ligne
- Données lisibles par un lecteur d'écran (tableau caché inclus)
- Barres verticales pour l'évolution dans le temps
- Barres horizontales pour comparer les catégories (pas de camembert, difficile à lire pour les malvoyants)

**Sources :**
- WCAG 2.1 Accessibility Guidelines : https://www.w3.org/WAI/WCAG21/quickref/
- "Why pie charts are bad" : https://www.data-to-viz.com/caveat/pie-chart.html

---

## 10. Gestion de la perte de connexion

**Problème :** Si Internet coupe pendant l'envoi d'un formulaire, l'utilisateur ne sait pas si l'action a été effectuée.

**Solution :**

- Détection de l'état en ligne/hors ligne via `navigator.onLine`
- Conservation de la saisie du formulaire en cas d'échec
- Bouton "Réessayer" pour retenter l'envoi
- Chaque formulaire de création a un identifiant unique (UUID)
- Côté serveur : si l'identifiant existe déjà, on ne recrée rien et on redirige vers l'élément existant

**Sources :**
- MDN Web Docs - Online and offline events : https://developer.mozilla.org/en-US/docs/Web/API/Navigator/onLine
- "Idempotency in web APIs" : https://cloud.google.com/architecture/api-design#idempotency

---

## 11. Accessibilité (WCAG 2.1 AA)

**Respecté :**

- Contrastes texte/fond >= 4.5:1
- Zones cliquables >= 44 px de haut
- Attributs ARIA pour les composants interactifs
- Skip-link pour naviguer directement au contenu
- Labels sur tous les champs de formulaire
- Messages d'erreur associés aux champs

**Sources :**
- WCAG 2.1 Quick Reference : https://www.w3.org/WAI/WCAG21/quickref/

---

## 12. Responsive design

**Approche :**

- Media queries CSS à 1100px, 860px et 480px
- Menu latéral transformé en menu hamburger sur mobile
- Grilles adaptatives (5 colonnes → 3 → 2 → 1)
- Tableaux avec défilement horizontal sur mobile

**Sources :**
- MDN Web Docs - Responsive design : https://developer.mozilla.org/en-US/docs/Learn/CSS/CSS_layout/Responsive_Design

---

## Conclusion

Ce projet a permis d'appliquer les bonnes pratiques du développement web moderne :

- Sécurité (CSRF, hachage, sessions sécurisées)
- Accessibilité (WCAG 2.1 AA)
- Robustesse (transactions, suppression logique, gestion de la perte de connexion)
- Simplicité (FlightPHP, SQLite, pas de dépendances JavaScript lourdes)

Les choix techniques ont été guidés par la taille du projet, les contraintes pédagogiques et les recommandations OWASP en matière de sécurité.
