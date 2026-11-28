<?php
// Set up the database the app is configured for (same env vars as config/db.php).
//
//   php MVC/database/install.php            create tables only
//   php MVC/database/install.php --seed     also load the demo data from seed.sql (only into an empty database)
//
// If ADMIN_PASSWORD is set, a freshly seeded admin@foodly.com gets that password
// instead of the public demo one. Add --reset-admin-password to set it on an
// existing database too.
//
// Safe to run again and again: existing tables and data are left alone, except
// that old demo photo links that broke or showed the wrong dish are replaced
// (only where the row still has that exact old link; see Installer::SEED_PHOTO_FIXES).
// The Docker image runs it on every start (deploy/start.sh).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const DB_NO_AUTOCONNECT = true;
require __DIR__ . '/../config/db.php';
require __DIR__ . '/Installer.php';

$cfg = db_config();
$server = db_connect($cfg, false);
$server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $cfg['name']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$server->exec('USE `' . str_replace('`', '``', $cfg['name']) . '`');

$installer = new Installer($server);
$log = $installer->install(
    in_array('--seed', $argv, true),
    getenv('ADMIN_PASSWORD') ?: null,
    in_array('--reset-admin-password', $argv, true)
);

echo "Database {$cfg['name']} on {$cfg['host']}:{$cfg['port']}\n";
foreach ($log as $line) {
    echo " - $line\n";
}
