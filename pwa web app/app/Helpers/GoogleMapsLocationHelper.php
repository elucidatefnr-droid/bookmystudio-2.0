<?php
/** Map pin parsing and bounded, allowlisted share-link resolution. */
namespace App\Helpers;

class GoogleMapsLocationHelper {
    public const MAX_URL_LENGTH = 2000;
    private const MAX_REDIRECTS = 6;
    private const MAX_BODY_BYTES = 1048576;
    private const GOOGLE_DOMAINS = ['google.com', 'google.co.in', 'google.co.uk', 'google.ca', 'google.com.au', 'google.de', 'google.fr', 'google.co.jp', 'google.co.nz'];
    private static array $cache = [];

    // Historical name retained for existing callers. Accept only map providers
    // and map paths, never arbitrary websites.
    public static function isGoogleMapsUrl(string $value): bool {
        if ($value === '' || strlen($value) > self::MAX_URL_LENGTH || preg_match('/[\x00-\x20\x7f\\\\]/', $value)
            || filter_var($value, FILTER_VALIDATE_URL) === false) return false;
        $p = parse_url($value);
        $scheme = strtolower((string)($p['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || isset($p['user']) || isset($p['pass'])
            || (isset($p['port']) && $p['port'] !== ($scheme === 'https' ? 443 : 80))) return false;
        $host = strtolower((string)($p['host'] ?? ''));
        $path = $p['path'] ?? '/';
        if (in_array($host, ['maps.app.goo.gl', 'maps.apple.com', 'maps.apple'], true)) return true;
        if ($host === 'goo.gl') return (bool)preg_match('~^/maps(?:/|$)~', $path);
        foreach (self::GOOGLE_DOMAINS as $domain) {
            if ($host === 'maps.' . $domain) return true;
            if (in_array($host, [$domain, 'www.' . $domain], true)) return (bool)preg_match('~^/maps(?:/|$)~', $path);
        }
        if (in_array($host, ['bing.com', 'www.bing.com'], true)) return (bool)preg_match('~^/maps(?:/|$)~', $path);
        return in_array($host, ['openstreetmap.org', 'www.openstreetmap.org', 'osm.org'], true);
    }

    public static function resolveCoordinates(string $value): ?array {
        $value = trim($value);
        return self::resolveCoordinatesBatch([$value])[$value] ?? null;
    }

    public static function coordinatesFromUrl(string $url): ?array {
        if (!self::isGoogleMapsUrl($url)) return null;
        $p = parse_url($url);
        $host = strtolower($p['host']);
        parse_str($p['query'] ?? '', $q);
        $path = rawurldecode($p['path'] ?? '');
        if (str_contains($host, 'openstreetmap.org') || $host === 'osm.org') {
            if (isset($q['mlat'], $q['mlon'])) return self::pair($q['mlat'], $q['mlon']);
            return null;
        }
        if ($host === 'bing.com' || $host === 'www.bing.com') {
            return is_string($q['rtp'] ?? null) && preg_match('/(?:^|~)pos\.(-?\d+(?:\.\d+)?)_(-?\d+(?:\.\d+)?)(?:$|~)/', $q['rtp'], $m)
                ? self::pair($m[1], $m[2]) : null;
        }
        if ($host === 'maps.apple.com' || $host === 'maps.apple') {
            foreach (['coordinate', 'daddr', 'q'] as $key) {
                if ($pin = self::coordinateText($q[$key] ?? '')) return $pin;
            }
            return null;
        }
        // The destination pin wins over a place/directions page's camera centre.
        if (preg_match_all('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $path, $pins, PREG_SET_ORDER)) {
            $pin = end($pins);
            return self::pair($pin[1], $pin[2]);
        }
        if (str_contains($path, '/embed') && is_string($q['pb'] ?? null)
            && preg_match('/!2d(-?\d+(?:\.\d+)?)!3d(-?\d+(?:\.\d+)?)/', $q['pb'], $m)) return self::pair($m[2], $m[1]);
        foreach (['destination', 'daddr', 'query', 'q'] as $key) {
            if ($pin = self::coordinateText($q[$key] ?? '')) return $pin;
        }
        if (!preg_match('~/maps/(?:place|dir)(?:/|$)~', $path)
            && preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)(?:,|\/|$)/', $path, $m)) return self::pair($m[1], $m[2]);
        return null;
    }

    private static function coordinateText(mixed $text, string $separator = ','): ?array {
        if (!is_string($text) || !preg_match('/^(?:loc:)?\s*([+-]?\d+(?:\.\d+)?)\s*' . preg_quote($separator, '/') . '\s*([+-]?\d+(?:\.\d+)?)(?:\s*\([^()]*\))?\s*$/i', $text, $m)) return null;
        return self::pair($m[1], $m[2]);
    }

    private static function pair(mixed $lat, mixed $lng): ?array {
        if (!is_scalar($lat) || !is_scalar($lng) || !is_numeric($lat) || !is_numeric($lng)) return null;
        $lat = (float)$lat;
        $lng = (float)$lng;
        if (!is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) return null;
        return ['latitude' => $lat, 'longitude' => $lng];
    }

    /** At most eight concurrent connections, six hops and twenty seconds per batch. */
    public static function resolveCoordinatesBatch(array $values): array {
        $resolved = $pending = $addresses = [];
        $values = array_slice($values, 0, 250);
        foreach ($values as $value) {
            if (!is_string($value)) continue;
            $value = trim($value);
            if (!self::isGoogleMapsUrl($value)) continue;
            if (array_key_exists($value, self::$cache)) {
                if (self::$cache[$value] !== null) $resolved[$value] = self::$cache[$value];
            } elseif (($pin = self::coordinatesFromUrl($value)) !== null) {
                $resolved[$value] = self::$cache[$value] = $pin;
            } else {
                $pending[$value] = self::secureUrl($value);
            }
        }
        if (!function_exists('curl_multi_init')) return $resolved;
        $deadline = microtime(true) + 20;
        $seen = [];
        for ($hop = 0; $pending && $hop < self::MAX_REDIRECTS && microtime(true) < $deadline; $hop++) {
            $next = [];
            foreach (array_chunk($pending, 8, true) as $chunk) {
                if (microtime(true) >= $deadline) break;
                $multi = curl_multi_init();
                $entries = [];
                foreach ($chunk as $source => $url) {
                    if (isset($seen[$source][$url]) || !self::isGoogleMapsUrl($url)) continue;
                    $seen[$source][$url] = true;
                    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
                    if (!array_key_exists($host, $addresses)) $addresses[$host] = self::publicIpv4($host);
                    if ($addresses[$host] === null) continue;
                    $state = (object)['body' => '', 'location' => null, 'headerBytes' => 0];
                    $curl = curl_init($url);
                    if ($curl === false) continue;
                    curl_setopt_array($curl, [
                        CURLOPT_FOLLOWLOCATION => false,
                        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                        CURLOPT_PROXY => '',
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                        // Pin the validated public IP; a second DNS lookup cannot rebind to an internal host.
                        CURLOPT_RESOLVE => [$host . ':443:' . $addresses[$host]],
                        CURLOPT_SSL_VERIFYPEER => true,
                        CURLOPT_SSL_VERIFYHOST => 2,
                        CURLOPT_CONNECTTIMEOUT_MS => 1500,
                        CURLOPT_TIMEOUT_MS => max(1, min(4000, (int)(($deadline - microtime(true)) * 1000))),
                        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; BookMyStudio/1.0)',
                        CURLOPT_HTTPHEADER => ['Accept: text/html', 'Accept-Language: en'],
                        CURLOPT_WRITEFUNCTION => static function ($handle, string $data) use ($state): int {
                            if (strlen($state->body) + strlen($data) > self::MAX_BODY_BYTES) return 0;
                            $state->body .= $data;
                            return strlen($data);
                        },
                        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use ($state): int {
                            $state->headerBytes += strlen($line);
                            if ($state->headerBytes > 32768) return 0;
                            if (stripos($line, 'Location:') === 0) $state->location = trim(substr($line, 9));
                            return strlen($line);
                        },
                    ]);
                    curl_multi_add_handle($multi, $curl);
                    $entries[] = [$source, $url, $curl, $state];
                }
                do {
                    $status = curl_multi_exec($multi, $running);
                    if ($running && $status === CURLM_OK && curl_multi_select($multi, 0.1) === -1) usleep(10000);
                } while ($running && $status === CURLM_OK && microtime(true) < $deadline);
                foreach ($entries as [$source, $url, $curl, $state]) {
                    $code = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                    $error = curl_errno($curl);
                    curl_multi_remove_handle($multi, $curl);
                    curl_close($curl);
                    if ($error !== 0 || microtime(true) >= $deadline) continue;
                    if ($code >= 300 && $code < 400 && $state->location !== null) {
                        $target = self::redirectUrl($url, $state->location);
                        if ($target === null) continue;
                        $pin = self::coordinatesFromUrl($target);
                        if ($pin !== null) $resolved[$source] = $pin;
                        else $next[$source] = $target;
                    } elseif ($code === 200 && ($pin = self::pinFromMetadata($state->body)) !== null) {
                        $resolved[$source] = $pin;
                    }
                }
                curl_multi_close($multi);
            }
            $pending = $next;
        }
        foreach ($values as $value) {
            if (is_string($value) && self::isGoogleMapsUrl(trim($value))) self::$cache[trim($value)] = $resolved[trim($value)] ?? null;
        }
        return $resolved;
    }

    private static function publicIpv4(string $host): ?string {
        $ips = gethostbynamel($host);
        if (!$ips) return null;
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
            foreach (['0.0.0.0/8', '100.64.0.0/10', '192.0.0.0/24', '192.0.2.0/24',
                '192.88.99.0/24', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24'] as $reserved) {
                if (self::inIpv4Range($ip, $reserved)) return null;
            }
            if ((int)explode('.', $ip)[0] >= 224) return null;
        }
        return $ips[0];
    }

    private static function inIpv4Range(string $ip, string $range): bool {
        [$network, $prefix] = explode('/', $range, 2);
        $addressBytes = inet_pton($ip);
        $networkBytes = inet_pton($network);
        $prefix = (int)$prefix;
        $wholeBytes = intdiv($prefix, 8);
        $remainingBits = $prefix % 8;
        if (substr($addressBytes, 0, $wholeBytes) !== substr($networkBytes, 0, $wholeBytes)) return false;
        if ($remainingBits === 0) return true;
        $mask = (0xff << (8 - $remainingBits)) & 0xff;
        return (ord($addressBytes[$wholeBytes]) & $mask) === (ord($networkBytes[$wholeBytes]) & $mask);
    }

    private static function secureUrl(string $url): string {
        $p = parse_url($url);
        return 'https://' . strtolower($p['host']) . ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
    }

    private static function redirectUrl(string $base, string $location): ?string {
        if ($location === '' || strlen($location) > self::MAX_URL_LENGTH || preg_match('/[\x00-\x20\x7f\\\\]/', $location)) return null;
        if (str_starts_with($location, '//')) $location = 'https:' . $location;
        elseif (str_starts_with($location, '/')) $location = 'https://' . parse_url($base, PHP_URL_HOST) . $location;
        elseif (str_starts_with($location, '?')) $location = strtok($base, '?') . $location;
        elseif (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $location)) {
            $path = (string)(parse_url($base, PHP_URL_PATH) ?: '/');
            $location = 'https://' . parse_url($base, PHP_URL_HOST) . substr($path, 0, strrpos($path, '/') + 1) . $location;
        }
        return self::isGoogleMapsUrl($location) && parse_url($location, PHP_URL_SCHEME) === 'https' ? $location : null;
    }

    private static function pinFromMetadata(string $html): ?array {
        if ($html === '') return null;
        // No script execution, arbitrary number matching, external DTDs or entities.
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            if (!$document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) return null;
            foreach ($document->getElementsByTagName('meta') as $meta) {
                if ($meta->getAttribute('property') === 'og:url') {
                    if ($pin = self::coordinatesFromUrl($meta->getAttribute('content'))) return $pin;
                }
            }
            foreach ($document->getElementsByTagName('link') as $link) {
                if ($link->getAttribute('rel') === 'canonical') {
                    if ($pin = self::coordinatesFromUrl($link->getAttribute('href'))) return $pin;
                }
            }
            return null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
