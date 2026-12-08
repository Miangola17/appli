<?php

namespace app\core;

class View
{
    /**
     * @param string $view  
     * @param array  $data  
     */
    public static function page(string $view, array $data = []): void
    {
        \Flight::response()->write(self::html($view, $data));
    }

    
    public static function html(string $view, array $data = []): string
    {
        Form::load();
        return \Flight::view()->fetch('layout', [
            'title' => $data['title'] ?? '',
            'breadcrumb' => $data['breadcrumb'] ?? [],
            'contentView' => $view,
            'contentData' => $data,
            'flashMessages' => Flash::get(),
        ]);
    }

    public static function notFound(string $message = 'L\'élément demandé n\'existe pas ou a été supprimé.'): void
    {
        \Flight::response()->status(404);
        self::page('errors/404', ['title' => 'Introuvable', 'message' => $message]);
    }

    public static function forbidden(string $message = 'Vous n\'avez pas les droits nécessaires pour cette action.'): void
    {
        \Flight::response()->status(403);
        self::page('errors/403', ['title' => 'Accès refusé', 'message' => $message]);
    }
}
