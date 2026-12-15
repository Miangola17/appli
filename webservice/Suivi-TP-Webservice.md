# Suivi — TP Webservices REST avec versions

**Binôme** : Miangola17 (ETU004039) et KannaShiki (ETU004361)
**Classe / promotion** : L3 P18 A
**Dépôt Git** : https://github.com/Miangola17/appli.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 2 | v0 |
| 1 | Isoler le modèle | Fait | 5 | 1ebdd74 |
| 2 | Première route API v1 | Fait | 10 | 7fc5b19 |
| 3 | Codes HTTP et erreurs JSON | Fait | 20 | 48e160d |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | Fait | 15 | da3d4c3
| 6 | Pourquoi versionner (exercice) | Fait | 10 | e1d5e04
| 7 | Version 2 | Fait | 25 | c10ba39
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/livres`

```
curl -i http://localhost:8000/api/v1/livres
HTTP/1.1 200 OK
Content-Type: application/json

[{"id":1,"isbn":"978-2-07-041321-0","titre":"Dune","auteur":"Frank Herbert",...}]
```

### Partie 3 — 404 JSON

```
curl http://localhost:8000/api/v1/livres/99999
{"erreur":"Livre non trouvé"}

curl http://localhost:8000/api/v1/inconnu
{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
curl -i -X POST http://localhost:8000/api/v1/livres \
  -H "Content-Type: application/json" \
  -d '{"isbn":"","titre":"","auteur":"","nb_exemplaires":-1}'
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"isbn : L'ISBN est obligatoire.; titre : Le titre est obligatoire.; auteur : L'auteur est obligatoire.; categorie_id : La catégorie est obligatoire.; nb_exemplaires : Le nombre d'exemplaires doit être entre 0 et 500."}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
curl -s "http://localhost:8000/api/v2/livres?page=1&limite=5"
{"data":[{"id":1,"isbn":"978-2-07-041321-0","titre":"Dune","auteurs":["Frank Herbert"],"editeur":null,"annee":1965,"categorie_id":1,"stock":{"total":2,"disponibles":2},"date_creation":"2026-12-07 15:02:31"},...],"meta":{"page":1,"limite":5,"total":52}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `editeur` | Compatible | Ajout d'un champ ne casse pas les clients existants qui l'ignorent |
| 2 | Renommer `auteur` en `auteurs` (tableau) | Cassant | Les clients qui lisent `auteur` ne trouveront plus ce champ |
| 3 | Passer `nb_exemplaires` à un objet `{total, disponibles}` | Cassant | Les clients qui lisent `nb_exemplaires` comme entier ne pourront plus le lire |
| 4 | Ajouter le paramètre facultatif `?categorie_id=` | Compatible | Paramètre facultatif, les clients sans ce paramètre fonctionnent comme avant |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Les clients qui s'attendent à un tableau recevront un objet |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Les clients qui itèrent sur la liste vide recevront une erreur |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Quand la table est vide, l'API renvoie `[]` (un tableau vide). C'est du JSON valide.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que le modèle renvoie toujours les mêmes données brutes de la base. Les présentateurs v1 et v2 transforment ces données dans leur format spécifique, donc le SQL n'est écrit qu'une seule fois dans le modèle.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Seulement dans le modèle `Livre::validate()`. Un seul fichier est concerné car la validation est partagée entre le formulaire web et les deux versions de l'API.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Ajouter le champ `editeur` dans la réponse v1. C'est compatible car les clients qui ne l'utilisent pas l'ignorent. On ne l'a pas fait pour montrer la nécessité du versionnement sur un changement cassant.


---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | |
| Un élément | oui | |
| Élément inexistant (404) | oui | |
| Création | oui | |
| Validation (400) | oui | |
| Suppression | oui | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

L'IA a proposé d'utiliser `Flight::json()->send()` dans le gestionnaire `notFound`, ce qui causait une erreur 500. J'ai dû corriger en utilisant `Flight::halt()` à la place pour renvoyer correctement le JSON avec le code 404.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| Miangola17 | Parties 0-3 (préparation, modèle, API v1 lecture, erreurs JSON) | |
| KannaShiki | | |

---

## 9. Bilan

**Trois notions retenues :**

1. Séparation modèle/contrôleur/présentateur pour partager la logique métier entre web et API
2. Codes HTTP appropriés (200, 201, 204, 400, 404) pour communiquer l'état des opérations
3. Versionnement d'API pour faire évoluer l'interface sans casser les clients existants

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Implémenter l'authentification pour sécuriser les routes d'écriture (POST, PUT, DELETE) de l'API.


