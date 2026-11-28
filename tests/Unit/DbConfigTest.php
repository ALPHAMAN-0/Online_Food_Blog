<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

// db_config() in MVC/config/db.php: which env vars win and when TLS is used
final class DbConfigTest extends TestCase
{
    private const VARS = [
        'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_DATABASE', 'DB_USER', 'DB_USERNAME', 'DB_PASS', 'DB_PASSWORD',
        'DB_SSL', 'DB_SSL_CA', 'TIDB_HOST', 'TIDB_PORT', 'TIDB_DATABASE', 'TIDB_USER', 'TIDB_PASSWORD',
        'DATABASE_URL',
    ];
    private array $saved = [];

    protected function setUp(): void
    {
        foreach (self::VARS as $v) {
            $this->saved[$v] = getenv($v);
            putenv($v);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $k => $v) {
            $v === false ? putenv($k) : putenv("$k=$v");
        }
    }

    public function testLocalDefaults(): void
    {
        $cfg = db_config();
        $this->assertSame('127.0.0.1', $cfg['host']);
        $this->assertSame(3306, $cfg['port']);
        $this->assertSame('online_food_blog', $cfg['name']);
        $this->assertSame('root', $cfg['user']);
        $this->assertSame('', $cfg['pass']);
        $this->assertFalse($cfg['ssl']);
    }

    public function testGenericVariables(): void
    {
        putenv('DB_HOST=db.example.com');
        putenv('DB_PORT=3307');
        putenv('DB_NAME=foodly');
        putenv('DB_USER=app');
        putenv('DB_PASS=s3cret');
        $cfg = db_config();
        $this->assertSame(['db.example.com', 3307, 'foodly', 'app', 's3cret', false],
            [$cfg['host'], $cfg['port'], $cfg['name'], $cfg['user'], $cfg['pass'], $cfg['ssl']]);
    }

    public function testTidbIntegrationVariablesTurnOnTls(): void
    {
        putenv('TIDB_HOST=gateway01.us-east-1.prod.aws.tidbcloud.com');
        putenv('TIDB_PORT=4000');
        putenv('TIDB_DATABASE=test');
        putenv('TIDB_USER=abc.root');
        putenv('TIDB_PASSWORD=pw');
        $cfg = db_config();
        $this->assertSame('gateway01.us-east-1.prod.aws.tidbcloud.com', $cfg['host']);
        $this->assertSame(4000, $cfg['port']);
        $this->assertSame('test', $cfg['name']);
        $this->assertSame('abc.root', $cfg['user']);
        $this->assertSame('pw', $cfg['pass']);
        $this->assertTrue($cfg['ssl'], 'TiDB Cloud only accepts TLS');
    }

    public function testGenericNamesWinOverTidbNames(): void
    {
        putenv('TIDB_DATABASE=test');
        putenv('DB_NAME=online_food_blog');
        $this->assertSame('online_food_blog', db_config()['name']);
    }

    public function testDatabaseUrl(): void
    {
        putenv('DB_HOST=ignored');
        putenv('DATABASE_URL=mysql://us%40er:p%3Ass@mysql.example.com:4000/food_db?sslaccept=strict');
        $cfg = db_config();
        $this->assertSame('mysql.example.com', $cfg['host']);
        $this->assertSame(4000, $cfg['port']);
        $this->assertSame('food_db', $cfg['name']);
        $this->assertSame('us@er', $cfg['user']);
        $this->assertSame('p:ss', $cfg['pass']);
        $this->assertTrue($cfg['ssl']);
    }

    public function testNonMysqlDatabaseUrlIsIgnored(): void
    {
        putenv('DATABASE_URL=postgres://u:p@pg.example.com/db');
        $this->assertSame('127.0.0.1', db_config()['host']);
    }

    public function testDbSslOverridesAutoDetection(): void
    {
        putenv('DB_HOST=x.tidbcloud.com');
        putenv('DB_SSL=false');
        $this->assertFalse(db_config()['ssl']);
        putenv('DB_HOST=127.0.0.1');
        putenv('DB_SSL=true');
        putenv('DB_SSL_CA=/tmp/ca.pem');
        $cfg = db_config();
        $this->assertTrue($cfg['ssl']);
        $this->assertSame('/tmp/ca.pem', $cfg['ssl_ca']);
    }

    public function testDefaultCaBundleIsReadableWhenFound(): void
    {
        $ca = db_default_ca();
        if ($ca === null) {
            $this->markTestSkipped('no system CA bundle on this machine');
        }
        $this->assertFileIsReadable($ca);
    }

    public function testConnectReachesTheTestDatabase(): void
    {
        foreach (\Tests\Support\TestDatabase::env() as $k => $v) {
            putenv("$k=$v");
        }
        $pdo = db_connect(db_config());
        $this->assertSame(\Tests\Support\TestDatabase::env()['DB_NAME'], $pdo->query('SELECT DATABASE()')->fetchColumn());
        $this->assertSame(\PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(\PDO::ATTR_ERRMODE));
    }

    public function testAppTimezoneSetsPhpAndMysqlTime(): void
    {
        foreach (\Tests\Support\TestDatabase::env() as $k => $v) {
            putenv("$k=$v");
        }
        $before = date_default_timezone_get();
        putenv('APP_TIMEZONE=Asia/Dhaka');
        try {
            $pdo = db_connect(db_config());
            $this->assertSame('Asia/Dhaka', date_default_timezone_get());
            $this->assertSame('+06:00', $pdo->query('SELECT @@session.time_zone')->fetchColumn());
        } finally {
            putenv('APP_TIMEZONE');
            date_default_timezone_set($before);
        }
    }
}
