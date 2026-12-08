# Droits par rôle

Ce tableau définit les droits d'accès pour chaque rôle dans l'application.

| Action                           | Visiteur | Utilisateur | Gestionnaire | Administrateur |
| -------------------------------- | -------- | ----------- | ------------ | -------------- |
| Consulter la liste des livres    | Oui      | Oui         | Oui          | Oui            |
| Consulter les détails d'un livre | Oui      | Oui         | Oui          | Oui            |
| Rechercher un livre              | Oui      | Oui         | Oui          | Oui            |
| S'inscrire et se connecter       | Oui      | Oui         | Oui          | Oui            |
| Emprunter un livre               | Non      | Oui         | Oui          | Oui            |
| Consulter ses emprunts           | Non      | Oui         | Oui          | Oui            |
| Enregistrer le retour d'un livre | Non      | Non         | Oui          | Oui            |
| Ajouter un livre                 | Non      | Non         | Oui          | Oui            |
| Modifier un livre                | Non      | Non         | Oui          | Oui            |
| Supprimer un livre               | Non      | Non         | Oui          | Oui            |
| Gérer les utilisateurs           | Non      | Non         | Non          | Oui            |
| Gérer les rôles et les droits    | Non      | Non         | Non          | Oui            |

## Résumé par rôle

### Visiteur
- Peut consulter les livres (liste, détails, recherche)
- Peut s'inscrire et se connecter
- Ne peut pas emprunter ni gérer

### Utilisateur (Bibliothécaire)
- Tout ce que le visiteur peut faire
- Peut emprunter des livres
- Peut consulter ses propres emprunts
- Ne peut pas gérer les livres ou les utilisateurs

### Gestionnaire
- Tout ce que l'utilisateur peut faire
- Peut enregistrer les retours de livres
- Peut gérer les livres (ajouter, modifier, supprimer)
- Peut gérer les adhérents et les catégories
- Ne peut pas gérer les utilisateurs du système

### Administrateur
- Tous les droits
- Peut gérer les utilisateurs du système
- Peut gérer les rôles et les droits
- Accès au journal des actions et à la corbeille
