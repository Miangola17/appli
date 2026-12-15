<?php

use app\api\v1\LivreControllerV1;
use app\api\v2\LivreControllerV2;

// Hook global pour ajouter les en-têtes de dépréciation à l'API v1
Flight::after('start', function () {
    $url = Flight::request()->url;
    if (str_starts_with($url, '/api/v1')) {
        header('Deprecation: true');
        header('Sunset: Wed, 30 Jun 2027 23:59:59 GMT');
        header('Link: </api/v2>; rel="successor-version"');
    }
});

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
