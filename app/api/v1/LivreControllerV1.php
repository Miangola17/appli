<?php

namespace app\api\v1;

use app\models\Livre;
use flight;

class LivreControllerV1
{
    public static function lister(): void
    {
        $liste = Livre::list();
        flight::json($liste);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver le livre, répondre 200 avec l'objet
        //        ou 404 s'il n'existe pas (voir partie 3)
    }
}
