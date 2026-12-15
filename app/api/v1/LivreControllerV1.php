<?php

namespace app\api\v1;

use app\models\Livre;
use Flight;

class LivreControllerV1
{
    public static function lister(): void
    {
        $liste = Livre::list();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            Flight::json(['erreur' => 'Livre non trouvé'], 404);
            return;
        }
        Flight::json($livre);
    }
}
