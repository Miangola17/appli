<?php

use app\api\v1\LivreControllerV1;

Flight::group('/api/v1', function () {
    Flight::route('GET /livres',      [LivreControllerV1::class, 'lister']);
    Flight::route('GET /livres/@id',  [LivreControllerV1::class, 'lire']);
});
