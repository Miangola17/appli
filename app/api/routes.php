<?php

use app\api\v1\LivreControllerV1;
use app\api\v2\LivreControllerV2;

Flight::group('/api/v1', function () {
    Flight::route('GET /livres',      [LivreControllerV1::class, 'lister']);
    Flight::route('GET /livres/@id',  [LivreControllerV1::class, 'lire']);
    Flight::route('POST /livres',     [LivreControllerV1::class, 'creer']);
    Flight::route('PUT /livres/@id',  [LivreControllerV1::class, 'modifier']);
    Flight::route('DELETE /livres/@id', [LivreControllerV1::class, 'supprimer']);
});

Flight::group('/api/v2', function () {
    Flight::route('GET /livres',      [LivreControllerV2::class, 'lister']);
    Flight::route('GET /livres/@id',  [LivreControllerV2::class, 'lire']);
    Flight::route('POST /livres',     [LivreControllerV2::class, 'creer']);
    Flight::route('PUT /livres/@id',  [LivreControllerV2::class, 'modifier']);
    Flight::route('DELETE /livres/@id', [LivreControllerV2::class, 'supprimer']);
});
