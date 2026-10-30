<?php
/** Run: php tests/map-location.php. Deterministic transport; no network or database. */
namespace App\Helpers {
    function gethostbynamel(string $host): array|false {
        return $GLOBALS['mapDns'][$host] ?? ['142.250.1.1'];
    }
    function curl_init(string $url): object { return (object)['url' => $url, 'options' => [], 'error' => 0, 'status' => 0]; }
    function curl_setopt_array(object $handle, array $options): bool { $handle->options = $options; return true; }
    function curl_multi_init(): object { return (object)['handles' => []]; }
    function curl_multi_add_handle(object $multi, object $handle): int { $multi->handles[] = $handle; return CURLM_OK; }
    function curl_multi_exec(object $multi, &$running): int {
        foreach ($multi->handles as $handle) {
            $GLOBALS['mapRequests'][] = $handle;
            $fixture = $GLOBALS['mapResponses'][$handle->url] ?? throw new \RuntimeException('Unexpected request: ' . $handle->url);
            $handle->status = $fixture['status'] ?? 302;
            $header = $handle->options[CURLOPT_HEADERFUNCTION];
            if (isset($fixture['location']) && $header($handle, 'Location: ' . $fixture['location'] . "\r\n") === 0) $handle->error = 23;
            if (isset($fixture['body']) && ($handle->options[CURLOPT_WRITEFUNCTION])($handle, $fixture['body']) === 0) $handle->error = 23;
            $handle->error = $fixture['error'] ?? $handle->error;
        }
        $running = 0;
        return CURLM_OK;
    }
    function curl_multi_select(object $multi, float $timeout): int { return 0; }
    function curl_getinfo(object $handle, int $option): int { return $handle->status; }
    function curl_errno(object $handle): int { return $handle->error; }
    function curl_multi_remove_handle(object $multi, object $handle): int { return CURLM_OK; }
    function curl_close(object $handle): void {}
    function curl_multi_close(object $multi): void {}
}
namespace {
    require __DIR__ . '/../vendor/autoload.php';
    use App\Helpers\GoogleMapsLocationHelper as Maps;
    use App\Helpers\StudioImportHelper as Import;
    $checks = 0;
    function check(bool $ok, string $label): void {
        $GLOBALS['checks']++;
        if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    }
    function resetTransport(array $responses = [], array $dns = []): void {
        $GLOBALS['mapResponses'] = $responses;
        $GLOBALS['mapDns'] = $dns;
        $GLOBALS['mapRequests'] = [];
        (new ReflectionProperty(Maps::class, 'cache'))->setValue(null, []);
    }
    $pins = [
        ['https://maps.google.com/?q=26.9124%2C75.7873', 26.9124, 75.7873],
        ['https://www.google.com/maps/search/?api=1&query=-33.85%2C151.21', -33.85, 151.21],
        ['https://www.google.com/maps/place/Test/@20,70,12z/data=!3d26.9!4d75.7', 26.9, 75.7],
        ['https://www.google.com/maps/dir/?api=1&origin=20,70&destination=26.9,75.7', 26.9, 75.7],
        ['https://www.google.com/maps/embed?pb=!1m2!2d75.7!3d26.9', 26.9, 75.7],
        ['http://maps.google.co.in/?q=loc:26.9,75.7(Studio)', 26.9, 75.7],
        ['https://www.google.co.uk/maps/@51.5,-0.1,14z', 51.5, -0.1],
        ['https://maps.apple.com/?coordinate=26.9,75.7', 26.9, 75.7],
        ['https://maps.apple.com/?coordinate=26.9,75.7', 26.9, 75.7],
        ['https://www.bing.com/maps?rtp=adr.Studio~pos.26.9_75.7', 26.9, 75.7],
        ['https://www.openstreetmap.org/?mlat=26.9&mlon=75.7#map=10/20/70', 26.9, 75.7],
        ['https://maps.google.com/?q=0,0', 0, 0],
    ];
    foreach ($pins as [$url, $lat, $lng]) {
        $pin = Maps::coordinatesFromUrl($url);
        check($pin !== null && abs($pin['latitude'] - $lat) < 1e-8 && abs($pin['longitude'] - $lng) < 1e-8, 'pin ' . $url);
    }
    foreach ([
        'https://127.0.0.1/maps?q=26,75', 'https://[::1]/maps', 'https://2130706433/maps',
        'https://maps.google.com.evil.example/?q=26,75', 'https://evil.google.com/maps',
        'https://maps.google.com@127.0.0.1/maps', 'https://user:pass@maps.google.com/?q=26,75',
        'https://maps.google.com:8443/?q=26,75', 'file:///etc/passwd',
        'https://google.com/url?q=https://127.0.0.1', 'https://goo.gl/not-maps',
        "https://maps.google.com/\r\nHost:localhost", 'https://maps.google.com\\@127.0.0.1/maps',
    ] as $url) check(!Maps::isGoogleMapsUrl($url), 'unsafe URL blocked');
    foreach ([
        'https://maps.google.com/?q=91,0', 'https://maps.google.com/?q=0,181',
        'https://maps.google.com/?q[]=26,75', 'https://maps.google.com/?utm_campaign=!3d26!4d75',
        'https://www.google.com/maps/place/Test/@20,70,12z', // Camera centre is ambiguous.
        'https://maps.google.com/?center=26.9,75.7',
        'https://maps.google.com/?q=1e309,75',
        'https://www.bing.com/maps?cp=26.9~75.7', // Camera centre is ambiguous.
        'https://www.openstreetmap.org/#map=16/26.9/75.7',
        'https://maps.apple.com/?ll=26.9,75.7',
    ] as $url) check(Maps::coordinatesFromUrl($url) === null, 'ambiguous or invalid pin rejected');
    $short = 'https://maps.app.goo.gl/example';
    $full = 'https://www.google.com/maps/place/Studio/data=!3d26.9!4d75.7';
    resetTransport([$short => ['location' => $full]]);
    check(Maps::resolveCoordinates($short)['latitude'] === 26.9, 'short redirect resolves');
    $options = $GLOBALS['mapRequests'][0]->options;
    check($options[CURLOPT_FOLLOWLOCATION] === false && $options[CURLOPT_PROXY] === '', 'redirects and proxy disabled');
    check($options[CURLOPT_SSL_VERIFYPEER] && $options[CURLOPT_SSL_VERIFYHOST] === 2, 'TLS verification enabled');
    check($options[CURLOPT_RESOLVE] === ['maps.app.goo.gl:443:142.250.1.1'], 'validated DNS address pinned');
    foreach (['http://www.google.com/maps?q=26,75', 'https://127.0.0.1/maps?q=26,75', 'https://maps.google.com:444/?q=26,75', 'https://google.com/url?q=26,75'] as $target) {
        resetTransport([$short => ['location' => $target]]);
        check(Maps::resolveCoordinates($short) === null && count($GLOBALS['mapRequests']) === 1, 'unsafe redirect never followed');
    }
    foreach (['127.0.0.1', '10.0.0.1', '169.254.169.254', '100.64.0.1', '192.0.2.1', '198.18.0.1', '224.0.0.1'] as $ip) {
        resetTransport([], ['maps.app.goo.gl' => [$ip]]);
        check(Maps::resolveCoordinates($short) === null && !$GLOBALS['mapRequests'], 'private/reserved DNS blocked');
    }
    resetTransport([], ['maps.app.goo.gl' => ['142.250.1.1', '10.0.0.1']]);
    check(Maps::resolveCoordinates($short) === null && !$GLOBALS['mapRequests'], 'mixed DNS answer blocked');
    resetTransport([$short => ['location' => $short]]);
    check(Maps::resolveCoordinates($short) === null && count($GLOBALS['mapRequests']) === 1, 'redirect loop bounded');
    resetTransport([$short => ['status' => 200, 'body' => '<link rel="canonical" href="' . $full . '">']]);
    check(Maps::resolveCoordinates($short)['longitude'] === 75.7, 'canonical pin on full page');
    resetTransport([$short => ['status' => 200, 'body' => str_repeat('x', 1048577)]]);
    check(Maps::resolveCoordinates($short) === null, 'oversized response rejected');
    resetTransport([$short => ['location' => $full, 'error' => 60]]);
    check(Maps::resolveCoordinates($short) === null, 'TLS failure never accepted');
    resetTransport([]);
    check(Maps::resolveCoordinates('https://maps.google.com/?q=26.9,75.7') !== null && !$GLOBALS['mapRequests'], 'direct pin needs no network');
    $row = Import::normalizeRecord([
        'studio_name'=>'Studio', 'address'=>'Road', 'city'=>'Jaipur', 'state'=>'Rajasthan',
        'category'=>'Recording Studios', 'rent_per_hour'=>'No', 'opening_time'=>'09:00',
        'closing_time'=>'21:00', 'google_map_link'=>$short,
    ], null, false);
    check((bool)array_filter(Import::validateRecord($row), fn($e)=>str_contains($e, 'Map pin could not be resolved')), 'unresolved import cannot silently publish');
    $row['latitude'] = '26.9'; $row['longitude'] = '75.7';
    check(Import::validateRecord($row) === [], 'explicit pin fallback accepted');
    $row['latitude'] = '1e309';
    check(Import::validateRecord($row) !== [], 'non-finite import rejected');
    echo "PASS: $checks map parsing, import and network safety checks.\n";
}

