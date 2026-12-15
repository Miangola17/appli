<?php

namespace app\api\v2;

use app\api\v2\LivrePresenterV2;
use app\models\Livre;
use Flight;

class LivreControllerV2
{
    public static function lister(): void
    {
        $page = max(1, (int) (Flight::request()->query['page'] ?? 1));
        $limite = min(100, (int) (Flight::request()->query['limite'] ?? 10));
        $categorieId = Flight::request()->query['categorie_id'] ? (int) Flight::request()->query['categorie_id'] : null;
        $decalage = ($page - 1) * $limite;

        $liste = Livre::list(null, $categorieId, $limite, $decalage);
        $total = Livre::compter(null, $categorieId);

        $data = array_map([LivrePresenterV2::class, 'presenter'], $liste);

        Flight::json([
            'data' => $data,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ]
        ]);
    }

    public static function lire(int $id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            Flight::json([
                'erreur' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Livre non trouvé',
                    'champs' => []
                ]
            ], 404);
            return;
        }
        Flight::json(LivrePresenterV2::presenter($livre));
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Flight::json([
                'erreur' => [
                    'code' => 'INVALID_JSON',
                    'message' => 'Corps JSON invalide',
                    'champs' => []
                ]
            ], 400);
            return;
        }

        $errors = Livre::validate($data);
        if (!empty($errors)) {
            Flight::json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Données invalides',
                    'champs' => $errors
                ]
            ], 400);
            return;
        }

        try {
            $id = Livre::create($data);
            Flight::response()->status(201);
            Flight::response()->header('Location', "/api/v2/livres/$id");
            Flight::json(['id' => $id], 201);
        } catch (\Exception $e) {
            Flight::json([
                'erreur' => [
                    'code' => 'SERVER_ERROR',
                    'message' => $e->getMessage(),
                    'champs' => []
                ]
            ], 400);
        }
    }

    public static function modifier(int $id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            Flight::json([
                'erreur' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Livre non trouvé',
                    'champs' => []
                ]
            ], 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Flight::json([
                'erreur' => [
                    'code' => 'INVALID_JSON',
                    'message' => 'Corps JSON invalide',
                    'champs' => []
                ]
            ], 400);
            return;
        }

        $empruntes = array_sum(array_column(Livre::empruntsEnCours($id), 'quantite'));
        $errors = Livre::validate($data, $id, $empruntes);
        if (!empty($errors)) {
            Flight::json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Données invalides',
                    'champs' => $errors
                ]
            ], 400);
            return;
        }

        try {
            Livre::update($id, $data, $empruntes);
            Flight::json(LivrePresenterV2::presenter(Livre::find($id)));
        } catch (\Exception $e) {
            Flight::json([
                'erreur' => [
                    'code' => 'SERVER_ERROR',
                    'message' => $e->getMessage(),
                    'champs' => []
                ]
            ], 400);
        }
    }

    public static function supprimer(int $id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            Flight::json([
                'erreur' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Livre non trouvé',
                    'champs' => []
                ]
            ], 404);
            return;
        }

        Livre::delete($id);
        Flight::response()->status(204);
    }
}
