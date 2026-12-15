<?php

namespace app\api\v1;

class LivrePresenterV1
{
    public static function presenter(array $l): array
    {
        return $l; // la v1 renvoie les champs tels que la base les fournit
    }
}
