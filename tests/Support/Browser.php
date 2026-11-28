<?php

namespace Tests\Support;

use CURLFile;

// A tiny cookie-keeping HTTP client, one per simulated visitor.
// Redirects are NOT followed, so tests can check where they point.
final class Browser
{
    private \CurlShareHandle $share;
    private string $csrf = '';

    public function __construct(private readonly string $base)
    {
        $this->share = curl_share_init();
        curl_share_setopt($this->share, CURLSHOPT_SHARE, CURL_LOCK_DATA_COOKIE);
    }

    public function get(string $path, array $headers = []): Response
    {
        return $this->request('GET', $path, null, $headers);
    }

    // $fields may contain CURLFile values for uploads; csrf_token is added unless given
    public function post(string $path, array $fields = [], bool $withCsrf = true): Response
    {
        if ($withCsrf && !array_key_exists('csrf_token', $fields)) {
            $fields['csrf_token'] = $this->csrf();
        }
        return $this->request('POST', $path, $fields);
    }

    // DELETE with the token in the X-CSRF-Token header, like the site's JavaScript does
    public function delete(string $path, bool $withCsrf = true): Response
    {
        return $this->request('DELETE', $path, null, $withCsrf ? ['X-CSRF-Token: ' . $this->csrf()] : []);
    }

    // the session's CSRF token (loads a page to get one when needed)
    public function csrf(): string
    {
        if ($this->csrf === '') {
            $this->get('/');
        }
        return $this->csrf;
    }

    public function login(string $email, string $password, bool $remember = false): Response
    {
        $this->get('/login');
        $fields = ['email' => $email, 'password' => $password];
        if ($remember) $fields['remember'] = '1';
        $res = $this->post('/login', $fields);
        // the session id changes at login, so fetch a fresh token from the new session
        $this->csrf = '';
        return $res;
    }

    public function cookie(string $name): ?string
    {
        foreach ($this->cookieList() as $line) {
            $parts = explode("\t", $line);
            if (count($parts) >= 7 && $parts[5] === $name) {
                return $parts[6];
            }
        }
        return null;
    }

    public function setCookie(string $name, string $value): void
    {
        $host = parse_url($this->base, PHP_URL_HOST);
        $ch = $this->handle();
        curl_setopt($ch, CURLOPT_COOKIELIST, "$host\tFALSE\t/\tFALSE\t0\t$name\t$value");
        $this->closeHandle($ch);
    }

    public static function png(int $w = 4, int $h = 4): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 120, 40));
        $file = tempnam(sys_get_temp_dir(), 'png');
        imagepng($img, $file);
        return $file;
    }

    public static function jpeg(): string
    {
        $img = imagecreatetruecolor(4, 4);
        $file = tempnam(sys_get_temp_dir(), 'jpg');
        imagejpeg($img, $file);
        return $file;
    }

    public static function upload(string $file, string $mime = 'image/png', string $name = 'photo.png'): CURLFile
    {
        return new CURLFile($file, $mime, $name);
    }

    private function cookieList(): array
    {
        $ch = $this->handle();
        $list = curl_getinfo($ch, CURLINFO_COOKIELIST) ?: [];
        $this->closeHandle($ch);
        return $list;
    }

    private function handle(): \CurlHandle
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_SHARE => $this->share,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
        ]);
        return $ch;
    }

    private function closeHandle(\CurlHandle $ch): void
    {
        unset($ch);
    }

    public function request(string $method, string $path, ?array $fields = null, array $headers = []): Response
    {
        $ch = $this->handle();
        curl_setopt($ch, CURLOPT_URL, rtrim($this->base, '/') . $path);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $hasFile = false;
            foreach ($fields ?? [] as $v) {
                if ($v instanceof CURLFile) $hasFile = true;
            }
            // multipart only when uploading, like a browser form
            curl_setopt($ch, CURLOPT_POSTFIELDS, $hasFile ? $fields : http_build_query($fields ?? []));
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }
        if ($headers) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new \RuntimeException("$method $path failed: " . curl_error($ch));
        }
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $this->closeHandle($ch);

        $headerBlock = substr($raw, 0, $headerSize);
        $parsed = [];
        foreach (preg_split('/\r?\n/', $headerBlock) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $parsed[strtolower(trim($k))][] = trim($v);
            }
        }
        $res = new Response($status, $parsed, substr($raw, $headerSize));
        $token = $res->csrfToken();
        if ($token !== null) {
            $this->csrf = $token;
        }
        return $res;
    }
}
