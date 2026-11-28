<?php

namespace Tests\Support;

final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly array $headers, // lower-case name => list of values
        public readonly string $body,
    ) {}

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)][0] ?? null;
    }

    // Location header without the scheme/host, e.g. "/login"
    public function location(): ?string
    {
        $loc = $this->header('location');
        if ($loc === null) return null;
        $path = parse_url($loc, PHP_URL_PATH) ?? '';
        $query = parse_url($loc, PHP_URL_QUERY);
        return $path . ($query ? '?' . $query : '');
    }

    public function json(): array
    {
        $data = json_decode($this->body, true);
        if (!is_array($data)) {
            throw new \RuntimeException("Response is not JSON (HTTP {$this->status}): " . substr($this->body, 0, 300));
        }
        return $data;
    }

    // the CSRF token the page hands to its JavaScript / forms
    public function csrfToken(): ?string
    {
        if (preg_match("/window\\.CSRF_TOKEN = '([a-f0-9]{64})'/", $this->body, $m)) return $m[1];
        if (preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $this->body, $m)) return $m[1];
        return null;
    }

    public function title(): ?string
    {
        return preg_match('#<title>(.*?)</title>#s', $this->body, $m) ? html_entity_decode($m[1]) : null;
    }
}
