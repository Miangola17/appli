# API REST — Bibliothèque

## Versions disponibles

| Version | État | Date de dépréciation | Date de retrait (Sunset) |
|---------|------|---------------------|-------------------------|
| v1 | Dépréciée | Immédiate | 30 juin 2027 |
| v2 | Stable | - | - |

## Différences entre v1 et v2

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ auteur | `auteur` | `auteurs` (tableau) |
| 3 | Forme du stock | `nb_exemplaires: 5, nb_disponibles: 3` | `{ "total": 5, "disponibles": 3 }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?categorie_id=1` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |

---

## API v1 (Dépréciée)

### GET /api/v1/livres

Liste tous les livres.

**Codes de retour :** 200

**Exemple :**
```bash
curl http://localhost:8000/api/v1/livres
```

**Réponse :**
```json
[
  {
    "id": 1,
    "isbn": "978-2-07-041321-0",
    "titre": "Dune",
    "auteur": "Frank Herbert",
    "editeur": null,
    "annee": 1965,
    "categorie_id": 1,
    "nb_exemplaires": 2,
    "nb_disponibles": 2,
    "created_at": "2026-12-07 15:02:31"
  }
]
```

### GET /api/v1/livres/{id}

Récupère un livre par son ID.

**Codes de retour :** 200, 404

**Exemple :**
```bash
curl http://localhost:8000/api/v1/livres/1
```

**Réponse :**
```json
{
  "id": 1,
  "isbn": "978-2-07-041321-0",
  "titre": "Dune",
  "auteur": "Frank Herbert",
  "editeur": null,
  "annee": 1965,
  "categorie_id": 1,
  "nb_exemplaires": 2,
  "nb_disponibles": 2,
  "created_at": "2026-12-07 15:02:31"
}
```

### POST /api/v1/livres

Crée un nouveau livre.

**Codes de retour :** 201, 400

**Exemple :**
```bash
curl -X POST http://localhost:8000/api/v1/livres \
  -H "Content-Type: application/json" \
  -d '{"isbn":"978-2-07-041321-0","titre":"Dune","auteur":"Frank Herbert","categorie_id":1,"nb_exemplaires":2}'
```

**Réponse :**
```json
{
  "id": 1
}
```

### PUT /api/v1/livres/{id}

Modifie un livre existant.

**Codes de retour :** 200, 404, 400

**Exemple :**
```bash
curl -X PUT http://localhost:8000/api/v1/livres/1 \
  -H "Content-Type: application/json" \
  -d '{"titre":"Dune - Édition spéciale"}'
```

### DELETE /api/v1/livres/{id}

Supprime un livre.

**Codes de retour :** 204, 404

**Exemple :**
```bash
curl -X DELETE http://localhost:8000/api/v1/livres/1
```

---

## API v2 (Stable)

### GET /api/v2/livres

Liste les livres avec pagination et filtres.

**Paramètres :**
- `page` (optionnel) : numéro de page (défaut : 1)
- `limite` (optionnel) : nombre d'éléments par page (défaut : 10, max : 100)
- `categorie_id` (optionnel) : filtre par catégorie

**Codes de retour :** 200

**Exemple :**
```bash
curl "http://localhost:8000/api/v2/livres?page=1&limite=5&categorie_id=1"
```

**Réponse :**
```json
{
  "data": [
    {
      "id": 1,
      "isbn": "978-2-07-041321-0",
      "titre": "Dune",
      "auteurs": ["Frank Herbert"],
      "editeur": null,
      "annee": 1965,
      "categorie_id": 1,
      "stock": {
        "total": 2,
        "disponibles": 2
      },
      "date_creation": "2026-12-07 15:02:31"
    }
  ],
  "meta": {
    "page": 1,
    "limite": 5,
    "total": 42
  }
}
```

### GET /api/v2/livres/{id}

Récupère un livre par son ID.

**Codes de retour :** 200, 404

**Exemple :**
```bash
curl http://localhost:8000/api/v2/livres/1
```

**Réponse :**
```json
{
  "id": 1,
  "isbn": "978-2-07-041321-0",
  "titre": "Dune",
  "auteurs": ["Frank Herbert"],
  "editeur": null,
  "annee": 1965,
  "categorie_id": 1,
  "stock": {
    "total": 2,
    "disponibles": 2
  },
  "date_creation": "2026-12-07 15:02:31"
}
```

### POST /api/v2/livres

Crée un nouveau livre.

**Codes de retour :** 201, 400

**Exemple :**
```bash
curl -X POST http://localhost:8000/api/v2/livres \
  -H "Content-Type: application/json" \
  -d '{"isbn":"978-2-07-041321-0","titre":"Dune","auteurs":["Frank Herbert"],"categorie_id":1,"stock":{"total":2,"disponibles":2}}'
```

**Réponse :**
```json
{
  "id": 1
}
```

### PUT /api/v2/livres/{id}

Modifie un livre existant.

**Codes de retour :** 200, 404, 400

**Exemple :**
```bash
curl -X PUT http://localhost:8000/api/v2/livres/1 \
  -H "Content-Type: application/json" \
  -d '{"titre":"Dune - Édition spéciale"}'
```

### DELETE /api/v2/livres/{id}

Supprime un livre.

**Codes de retour :** 204, 404

**Exemple :**
```bash
curl -X DELETE http://localhost:8000/api/v2/livres/1
```

---

## Migration de v1 vers v2

Pour migrer un client v1 vers v2 :
1. Remplacez `/api/v1/` par `/api/v2/` dans toutes les URLs
2. Adaptez votre code pour lire `data[]` au lieu du tableau racine
3. Remplacez `auteur` par `auteurs[0]` et utilisez le tableau
4. Remplacez `nb_exemplaires/nb_disponibles` par `stock.total/stock.disponibles`
5. Gérez la pagination avec les paramètres `page` et `limite`
