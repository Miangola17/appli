<?php

namespace app\api\v2;

class LivrePresenterV2
{
    public static function presenter(array $l): array
    {
        return [
            'id' => (int) $l['id'],
            'isbn' => $l['isbn'],
            'titre' => $l['titre'],
            'auteurs' => [$l['auteur']], // tableau pour extensibilité
            'editeur' => $l['editeur'],
            'annee' => $l['annee'] ? (int) $l['annee'] : null,
            'categorie_id' => (int) $l['categorie_id'],
            'stock' => [
                'total' => (int) $l['nb_exemplaires'],
                'disponibles' => (int) $l['nb_disponibles'],
            ],
            'date_creation' => $l['created_at'],
        ];
    }
}
