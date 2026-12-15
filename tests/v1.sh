#!/bin/bash
BASE=http://localhost:8000/api/v1

# Liste des livres
curl -s $BASE/livres > /tmp/v1_liste.json

# Un livre par ID
curl -s $BASE/livres/1 > /tmp/v1_une.json

# Livre inexistant (404)
curl -s $BASE/livres/99999 > /tmp/v1_404.json

# Route inconnue (404)
curl -s $BASE/inconnu > /tmp/v1_route_404.json

# Création avec validation (400)
curl -s -X POST $BASE/livres \
  -H "Content-Type: application/json" \
  -d '{"isbn":"","titre":"","auteur":"","nb_exemplaires":-1}' > /tmp/v1_validation.json

# Suppression (204)
curl -s -X DELETE $BASE/livres/99999 > /tmp/v1_delete.json

echo "Tests v1 enregistrés dans /tmp/v1_*.json"
