<?php
// Test bootstrap: loads the app's helper files into this process (pointed at
// the test database) and builds that database from scratch.

require __DIR__ . '/../vendor/autoload.php';

use Tests\Support\TestDatabase;

error_reporting(E_ALL);

// the app reads its DB settings from the environment
foreach (TestDatabase::env() as $k => $v) {
    putenv("$k=$v");
}
putenv('SESSION_DRIVER');
putenv('UPLOAD_DRIVER');
putenv('APP_TIMEZONE');
putenv('DATABASE_URL');

// pretend the app is served from a subfolder so url() prefixes are tested
define('BASE_URL', '/foodly');

require_once __DIR__ . '/../MVC/config/helpers.php';
const DB_NO_AUTOCONNECT = true; // connect below, once the test database exists
require_once __DIR__ . '/../MVC/config/db.php';
require_once __DIR__ . '/../MVC/database/Installer.php';
require_once __DIR__ . '/../MVC/config/session_handler.php';

require_once __DIR__ . '/../MVC/config/session.php';

// the live-site suite (LIVE_URL) talks to the deployed site only, no database
if (getenv('LIVE_URL')) {
    return;
}

try {
    TestDatabase::create();
} catch (PDOException $e) {
    fwrite(STDERR, "\nCannot reach the test MySQL (" . $e->getMessage() . ").\n"
        . "Start one with:\n  docker run -d --name foodly-test-mysql -e MYSQL_ROOT_PASSWORD=testroot -p 127.0.0.1:3399:3306 mysql:8.4\n\n");
    exit(1);
}

// $pdo for the models, exactly as index.php would have it (no session in CLI).
// PHPUnit includes this file inside a method, so publish it as a real global.
$GLOBALS['pdo'] = db_connect(db_config());
foreach (glob(__DIR__ . '/../MVC/models/*.php') as $model) {
    require_once $model;
}
