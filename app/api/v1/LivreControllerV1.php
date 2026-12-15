<?php

namespace app\api\v1;

use app\api\v1\LivrePresenterV1;
use app\models\Livre;
use Flight;

class LivreControllerV1
{
    public static function lister(): void
    {
        $liste = Livre::list();
        $liste = array_map([LivrePresenterV1::class, 'presenter'], $liste);
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            Flight::json(['erreur' => 'Livre non trouvé'], 404);
            return;
        }
        Flight::json(LivrePresenterV1::presenter($livre));
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Flight::json(['erreur' => 'Corps JSON invalide'], 400);
            return;
        }

        $errors = Livre::validate($data);
        if (!empty($errors)) {
            $message = '';
            foreach ($errors as $field => $msg) {
                $message .= "$field : $msg; ";
            }
            Flight::json(['erreur' => trim($message, '; ')], 400);
            return;
        }

        try {
            $id = Livre::create($data);
            Flight::response()->status(201);
            Flight::response()->header('Location', "/api/v1/livres/$id");
            Flight::json(['id' => $id], 201);
        } catch (\Exception $e) {
            Flight::json(['erreur' => $e->getMessage()], 400);
        }
    }

    public static function modifier(int $id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            Flight::json(['erreur' => 'Livre non trouvé'], 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Flight::json(['erreur' => 'Corps JSON invalide'], 400);
            return;
        }

        $empruntes = array_sum(array_column(Livre::empruntsEnCours($id), 'quantite'));
        $errors = Livre::validate($data, $id, $empruntes);
        if (!empty($errors)) {
            $message = '';
            foreach ($errors as $field => $msg) {
                $message .= "$field : $msg; ";
            }
            Flight::json(['erreur' => trim($message, '; ')], 400);
            return;
        }

        try {
            Livre::update($id, $data, $empruntes);
            Flight::json(Livre::find($id));
        } catch (\Exception $e) {
            Flight::json(['erreur' => $e->getMessage()], 400);
        }
    }

    public static function supprimer(int $id): void
    {
        $livre = Livre::find($id);
        if (!$livre) {
            Flight::json(['erreur' => 'Livre non trouvé'], 404);
            return;
        }

        Livre::delete($id);
        Flight::response()->status(204);
    }
}
