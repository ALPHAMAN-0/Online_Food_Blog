<?php

namespace Tests\Support;

// Starts the app with PHP's built-in server (php -S) against the test
// database, configured like production (sessions + uploads in MySQL).
// If APP_URL is set, that server is used instead (e.g. the Docker image).
final class AppServer
{
    private static ?string $url = null;
    private static $process = null;

    public static function url(): string
    {
        if (self::$url !== null) {
            return self::$url;
        }
        $external = getenv('APP_URL');
        if ($external) {
            return self::$url = rtrim($external, '/');
        }
        return self::$url = self::start(['SESSION_DRIVER' => 'db', 'UPLOAD_DRIVER' => 'db']);
    }

    // a second, separate server (used to test the file-upload driver)
    public static function start(array $extraEnv): string
    {
        $port = self::freePort();
        $root = dirname(__DIR__, 2) . '/MVC';
        $env = array_merge(getenv(), TestDatabase::env(), $extraEnv);
        $cmd = [
            PHP_BINARY, '-d', 'upload_max_filesize=4M', '-d', 'post_max_size=8M',
            '-d', 'display_errors=0', '-d', 'log_errors=1',
            '-S', "127.0.0.1:$port", '-t', $root,
        ];
        $log = sys_get_temp_dir() . "/foodly-php-server-$port.log";
        $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, $root, $env);
        if (!is_resource($proc)) {
            throw new \RuntimeException('Could not start php -S');
        }
        $deadline = microtime(true) + 10;
        while (microtime(true) < $deadline) {
            $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
            if ($sock) {
                fclose($sock);
                break;
            }
            usleep(100_000);
        }
        register_shutdown_function(static function () use ($proc) {
            proc_terminate($proc);
        });
        if (self::$process === null) {
            self::$process = $proc;
        }
        return "http://127.0.0.1:$port";
    }

    public static function usingExternalServer(): bool
    {
        return (bool)getenv('APP_URL');
    }

    private static function freePort(): int
    {
        $sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $name = stream_socket_get_name($sock, false);
        fclose($sock);
        return (int)substr(strrchr($name, ':'), 1);
    }
}
