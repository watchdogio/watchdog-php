<?php
declare(strict_types=1);

final class Watchdog
{
    public static function payload(string $site, string $name, string $path, array $props = []): string
    {
        $props = (object) $props;
        if (trim($site) === '' || preg_match('/^\s*$/u', $name) || strlen($name) > 80
            || preg_match('/\p{Cc}/u', $name . $path) || !str_starts_with($path, '/')
            || strpbrk($path, '?#') !== false || strlen($path) > 1024
            || strlen(json_encode($props, JSON_THROW_ON_ERROR)) > 2048) {
            throw new InvalidArgumentException('Invalid event');
        }
        $events = [compact('name', 'path', 'props')];
        $body = json_encode(compact('site', 'events'), JSON_THROW_ON_ERROR);
        if (strlen($body) > 32768) {
            throw new InvalidArgumentException('Batch too large');
        }
        return $body;
    }

    public static function send(string $endpoint, string $site, string $name,
                                string $path, array $props = []): int
    {
        $parts = parse_url($endpoint);
        if (!filter_var($endpoint, FILTER_VALIDATE_URL) || $parts['scheme'] !== 'https'
            || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))) {
            throw new InvalidArgumentException('Invalid endpoint');
        }
        $curl = curl_init($endpoint);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => self::payload($site, $name, $path, $props),
            CURLOPT_HTTPHEADER => ['Content-Type: text/plain;charset=UTF-8'],
            CURLOPT_USERAGENT => 'WatchdogPHP/1',
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION => static fn($handle, $bytes) => strlen($bytes),
        ]);
        if (curl_exec($curl) === false) {
            throw new RuntimeException('Delivery unknown');
        }
        return curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    }
}
