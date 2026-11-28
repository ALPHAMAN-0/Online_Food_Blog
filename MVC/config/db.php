<?php
// database connection (PDO)
// settings come from environment variables (Docker, Vercel, TiDB Cloud) and
// fall back to local XAMPP-style defaults.
//
//   DB_HOST / DB_PORT / DB_NAME / DB_USER / DB_PASS   generic names
//   TIDB_HOST / TIDB_PORT / TIDB_DATABASE / ...        set by the TiDB Cloud Vercel integration
//   DATABASE_URL=mysql://user:pass@host:port/dbname    one-line form (wins over the above)
//   DB_SSL=true, DB_SSL_CA=/path/ca.pem                TLS (on by default for TiDB Cloud)

if (!function_exists('db_config')) {

    function db_env(string ...$names): ?string
    {
        foreach ($names as $n) {
            $v = getenv($n);
            if ($v !== false && $v !== '') {
                return $v;
            }
        }
        return null;
    }

    function db_config(): array
    {
        $cfg = [
            'host'   => db_env('DB_HOST', 'TIDB_HOST') ?? '127.0.0.1',
            'port'   => (int)(db_env('DB_PORT', 'TIDB_PORT') ?? 3306),
            'name'   => db_env('DB_NAME', 'DB_DATABASE', 'TIDB_DATABASE') ?? 'online_food_blog',
            'user'   => db_env('DB_USER', 'DB_USERNAME', 'TIDB_USER') ?? 'root',
            'pass'   => db_env('DB_PASS', 'DB_PASSWORD', 'TIDB_PASSWORD') ?? '',
            'ssl'    => null,
            'ssl_ca' => db_env('DB_SSL_CA'),
        ];

        $url = db_env('DATABASE_URL');
        if ($url !== null && preg_match('#^mysql://#i', $url)) {
            $p = parse_url($url);
            if ($p !== false) {
                if (isset($p['host'])) $cfg['host'] = $p['host'];
                if (isset($p['port'])) $cfg['port'] = (int)$p['port'];
                if (isset($p['user'])) $cfg['user'] = urldecode($p['user']);
                if (isset($p['pass'])) $cfg['pass'] = urldecode($p['pass']);
                $path = trim($p['path'] ?? '', '/');
                if ($path !== '') $cfg['name'] = urldecode($path);
                parse_str($p['query'] ?? '', $q);
                if (isset($q['ssl']) || isset($q['sslaccept']) || isset($q['ssl-mode'])) {
                    $cfg['ssl'] = true;
                }
            }
        }

        $ssl = db_env('DB_SSL');
        if ($ssl !== null) {
            $cfg['ssl'] = filter_var($ssl, FILTER_VALIDATE_BOOLEAN);
        } elseif ($cfg['ssl'] === null) {
            // TiDB Cloud only accepts TLS connections
            $cfg['ssl'] = str_ends_with(strtolower($cfg['host']), '.tidbcloud.com');
        }
        return $cfg;
    }

    // system CA bundle, used to verify the database server's TLS certificate
    function db_default_ca(): ?string
    {
        foreach ([
            '/etc/ssl/certs/ca-certificates.crt', // Debian / Ubuntu (Docker php image)
            '/etc/pki/tls/certs/ca-bundle.crt',   // Amazon Linux / RHEL
            '/etc/ssl/cert.pem',                  // macOS / Alpine
            '/opt/homebrew/etc/ca-certificates/cert.pem',
        ] as $f) {
            if (is_readable($f)) return $f;
        }
        return null;
    }

    // $with_db = false connects to the server only (used by the installer)
    function db_connect(array $cfg, bool $with_db = true): PDO
    {
        $dsn = 'mysql:host=' . $cfg['host'] . ';port=' . $cfg['port'] . ';charset=utf8mb4';
        if ($with_db) {
            $dsn .= ';dbname=' . $cfg['name'];
        }
        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            // give up on an unreachable database after 10 s (instead of hanging
            // until PHP's 30 s limit), so visitors get the friendly 503 page
            PDO::ATTR_TIMEOUT            => 10,
        ];
        if ($cfg['ssl']) {
            // PHP 8.4+ has driver classes; the old PDO::MYSQL_* names are deprecated in 8.5
            $ca_attr     = defined('Pdo\Mysql::ATTR_SSL_CA') ? constant('Pdo\Mysql::ATTR_SSL_CA') : PDO::MYSQL_ATTR_SSL_CA;
            $verify_attr = defined('Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') ? constant('Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
            $ca = $cfg['ssl_ca'] ?: db_default_ca();
            if ($ca) {
                $opts[$ca_attr] = $ca;
            }
            $opts[$verify_attr] = true;
        }
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $opts);

        // APP_TIMEZONE (e.g. Asia/Dhaka): cloud servers run in UTC, so make PHP
        // and MySQL agree on local time for created_at values and nice_date()
        $tz = db_env('APP_TIMEZONE');
        if ($tz !== null && in_array($tz, timezone_identifiers_list(), true)) {
            date_default_timezone_set($tz);
            $pdo->exec("SET time_zone = '" . (new DateTime('now', new DateTimeZone($tz)))->format('P') . "'");
        }
        return $pdo;
    }
}

if (!isset($pdo) && !defined('DB_NO_AUTOCONNECT')) {
    try {
        $pdo = db_connect(db_config());
    } catch (PDOException $e) {
        // log the real reason, never show host/user details to visitors
        error_log('DB connection failed: ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'DB connection failed: ' . $e->getMessage() . PHP_EOL);
            exit(1);
        }
        http_response_code(503);
        die('Sorry, the database is not reachable right now. Please try again in a minute.');
    }
}
