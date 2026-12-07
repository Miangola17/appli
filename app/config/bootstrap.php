<?php

/*
 * This is the file called bootstrap who's job is to make sure that all the
 * required services, plugins, connections, etc. are loaded and ready to go
 * for every request made to the application.
 */
$ds = DIRECTORY_SEPARATOR;
require(__DIR__ . $ds . '..' . $ds . '..' . $ds . 'vendor' . $ds . 'autoload.php');
if(file_exists(__DIR__. $ds . 'config.php') === false) {
	Flight::halt(500, 'Config file not found. Please create a config.php file in the app/config directory to get started.');
}

// It is better practice to not use static methods for everything. It makes your
// app much more difficult to unit test easily.
// This is important as it connects any static calls to the same $app object
$app = Flight::app();

/*
 * Load the config file
 * P.S. When you require a php file and that file returns an array, the array
 * will be returned by the require statement where you can assign it to a var.
 */
$config = require('config.php');

/*
 * Load the services file.
 * A "service" is basically something special that you want to use in your app.
 * For instance, need a database connection? You can set up a database service.
 * Need caching? You can setup a Redis service
 * Need to send email? You can setup a mailgun/sendgrid/whatever service to send emails.
 * Need to send SMS? You can setup a Twilio service.
 * 
 * All the services and how they are configured are setup in the services file.
 * In many cases, services are all attached to something called a "services container"
 * or more simply, a "container". The container manages if you should share the same
 * service, or if you should create a new instance of the service every time you need it.
 * That's a discussion for another day. Suffice to say, that Flight has a basic concept
 * of a services container by registering classes to the Engine class.
 */
require('services.php');

// Load global helpers (e(), attr(), js(), url(), asset(), etc.)
$helpersFile = __DIR__ . $ds . '..' . $ds . 'core' . $ds . 'helpers.php';
if (file_exists($helpersFile)) {
    require $helpersFile;
}

// Whip out the ol' router and we'll pass that to the routes file
$router = $app->router();

// Page 404 personnalisée
Flight::map('notFound', function() use ($app) {
    $app->render('layout', [
        'title' => 'Page non trouvée',
        'contentView' => 'errors/404',
        'contentData' => [],
        'flashMessages' => []
    ]);
});

// Gestion globale des erreurs (page 500)
Flight::map('error', function(\Throwable $e) use ($app) {
    // Logger l'erreur
    error_log('Erreur: ' . $e->getMessage() . ' dans ' . $e->getFile() . ':' . $e->getLine());

    // Desactiver l'affichage des erreurs en production
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);

    // Afficher la page 500
    $app->render('errors/500');
});

/*
 * Load all route files automatically from app/routes/ directory.
 * Each file can define its own routes without editing a common file.
 * This allows Miangola and Sandria to work independently on their own route files.
 */
$routesDir = __DIR__ . $ds . '..' . $ds . 'routes';
if (is_dir($routesDir)) {
    foreach (glob($routesDir . $ds . '*.php') as $routeFile) {
        require $routeFile;
    }
}

// At this point, your app should have all the instructions it needs and it'll
// "start" processing everything. This is where the magic happens.
$app->start();
/*
 .----..---.  .--.  .----.  .---.     .---. .-. .-.  .--.  .---.    .----. .-. .-..----. .----..-.  .-.
{ {__ {_   _}/ {} \ | {}  }{_   _}   {_   _}| {_} | / {} \{_   _}   | {}  }| { } || {}  }| {}  }\ \/ / 
.-._} } | | /  /\  \| .-. \  | |       | |  | { } |/  /\  \ | |     | .--' | {_} || .--' | .--'  }  {  
`----'  `-' `-'  `-'`-' `-'  `-'       `-'  `-' `-'`-'  `-' `-'     `-'    `-----'`-'    `-'     `--'  
*/