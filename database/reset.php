<?php

/**
 * Recree la base SQLite de zero : schema.sql, migrations puis seed.sql (donnees de demonstration).
 *
 *   php database/reset.php            # demande confirmation si la base existe
 *   php database/reset.php --force    # sans confirmation
 *   php database/reset.php --vide     # schema seul, sans donnees de demonstration
 */

if (PHP_SAPI !== 'cli') {
    exit("A lancer en ligne de commande.\n");
}

$root = dirname(__DIR__);
require $root . '/app/core/Env.php';
\app\core\Env::load($root . '/.env');
$path = \app\core\Env::get('DB_FILE_PATH', 'storage/database.sqlite');
if ($path[0] !== '/') {
    $path = $root . '/' . $path;
}
$args = array_slice($argv, 1);

if (is_file($path) && !in_array('--force', $args, true)) {
    echo "La base $path existe deja et sera EFFACEE. Continuer ? [o/N] ";
    if (strtolower(trim((string) fgets(STDIN))) !== 'o') {
        exit("Annule.\n");
    }
}
if (!is_dir(dirname($path))) {
    mkdir(dirname($path), 0775, true);
}
if (is_file($path)) {
    unlink($path);
}

$pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/migrations/20261211_email_change_pending.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/migrations/20261211_emprunt_statut_history.sql'));
echo "Schema cree.\n";

if (!in_array('--vide', $args, true)) {
    $pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));
    foreach (['users', 'categories', 'livres', 'adherents', 'emprunts', 'lignes_emprunt'] as $table) {
        printf("  %-15s %d lignes\n", $table, $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn());
    }
    echo "Donnees de demonstration chargees. Mot de passe des comptes : password123\n";
}
echo "Base prete : $path\n";
