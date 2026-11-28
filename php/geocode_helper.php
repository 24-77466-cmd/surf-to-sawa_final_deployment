<?php
/**
 * Philippine location geocoding helper using OpenStreetMap Nominatim
 * with file caching and a nationwide city/province/region centroid fallback.
 */

function clean_ph_place_name(string $value): string
{
    $value = trim(preg_replace('/\s+/', ' ', $value));
    // PSGC uses "City of Nasugbu" / "Municipality of Balayan" or "Poblacion"
    $value = preg_replace('/^(City|Municipality)\s+of\s+/i', '', $value);
    $value = preg_replace('/\s*\(([^)]*)\)\s*/', ' ', $value);
    return trim(preg_replace('/\s+/', ' ', $value));
}

function is_in_philippines(float $lat, float $lng): bool
{
    return $lat >= 4.4 && $lat <= 21.3 && $lng >= 116.8 && $lng <= 126.8;
}

function query_nominatim_ph(string $query): ?array
{
    $query = trim(preg_replace('/\s+/', ' ', $query));
    if ($query === '') {
        return null;
    }

    $cacheDir = __DIR__ . '/../cache/';
    $cacheFile = $cacheDir . 'geo_' . md5(strtolower($query)) . '.json';
    if (file_exists($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && isset($cached['lat'], $cached['lng'])) {
            return ['lat' => (float) $cached['lat'], 'lng' => (float) $cached['lng']];
        }
        // Negative cache expires after 7 days so transient network failures retry later
        if (isset($cached['miss']) && (time() - filemtime($cacheFile)) < 604800) {
            return null;
        }
    }

    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
        'format' => 'jsonv2',
        'countrycodes' => 'ph',
        'limit' => '1',
        'q' => $query,
    ]);

    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT => 'SurfToSawa/1.0 (https://localhost/surf-to-sawa)',
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($resp !== false && $code === 200) {
            $raw = $resp;
        }
    }

    if ($raw === false) {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 4,
                'user_agent' => 'SurfToSawa/1.0 (https://localhost/surf-to-sawa)',
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
    }

    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }

    if ($raw !== false) {
        $rows = json_decode($raw, true);
        if (is_array($rows) && !empty($rows[0]['lat']) && !empty($rows[0]['lon'])) {
            $lat = round((float) $rows[0]['lat'], 6);
            $lng = round((float) $rows[0]['lon'], 6);
            if (is_in_philippines($lat, $lng)) {
                @file_put_contents($cacheFile, json_encode(['lat' => $lat, 'lng' => $lng, 'q' => $query]));
                return ['lat' => $lat, 'lng' => $lng];
            }
        }
        @file_put_contents($cacheFile, json_encode(['miss' => true, 'q' => $query]));
    }

    return null;
}

function ph_fallback_centroid(string $barangay, string $city, string $province, string $region): array
{
    static $places = [
        // Known Metro Manila & Batangas barangays
        'baclaran' => [14.5256, 120.9958],
        'tambo' => [14.5137, 120.9938],
        'bf homes' => [14.4557, 121.0238],
        'don bosco' => [14.4820, 121.0280],
        'moonwalk' => [14.4879, 121.0085],
        'sun valley' => [14.4875, 121.0361],
        'san dionisio' => [14.4883, 120.9912],
        'talon uno' => [14.4426, 120.9955],
        'pamplona tres' => [14.4526, 120.9810],
        'bucana' => [14.0637, 120.6251],
        'reparo' => [14.0846, 120.6806],
        'gumamela' => [13.9498, 120.7330],
        'navotas' => [13.9301, 120.7204],
        'cahil' => [13.9562, 120.8005],

        // Major cities & municipalities
        'paranaque' => [14.4793, 121.0198],
        'parañaque' => [14.4793, 121.0198],
        'las pinas' => [14.4445, 120.9939],
        'las piñas' => [14.4445, 120.9939],
        'nasugbu' => [14.0722, 120.6326],
        'balayan' => [13.9389, 120.7317],
        'calaca' => [13.9286, 120.8124],
        'manila' => [14.5995, 120.9842],
        'quezon city' => [14.6760, 121.0437],
        'makati' => [14.5547, 121.0244],
        'taguig' => [14.5176, 121.0509],
        'pasig' => [14.5764, 121.0851],
        'mandaluyong' => [14.5794, 121.0359],
        'pasay' => [14.5378, 121.0014],
        'caloocan' => [14.6574, 120.9840],
        'muntinlupa' => [14.4081, 121.0415],
        'marikina' => [14.6507, 121.1029],
        'valenzuela' => [14.7011, 120.9830],
        'bacoor' => [14.4624, 120.9645],
        'imus' => [14.4297, 120.9367],
        'dasmarinas' => [14.3294, 120.9367],
        'dasmariñas' => [14.3294, 120.9367],
        'lipa' => [13.9411, 121.1631],
        'batangas city' => [13.7565, 121.0583],
        'tanauan' => [14.0863, 121.1499],
        'calamba' => [14.2117, 121.1653],
        'santa rosa' => [14.3122, 121.1114],
        'antipolo' => [14.6255, 121.1245],
        'baguio' => [16.4023, 120.5960],
        'angeles' => [15.1450, 120.5887],
        'san fernando' => [15.0286, 120.6897],
        'iloilo' => [10.7202, 122.5621],
        'bacolod' => [10.6765, 122.9509],
        'cebu' => [10.3157, 123.8854],
        'mandaue' => [10.3236, 123.9223],
        'lapu-lapu' => [10.3103, 123.9494],
        'tacloban' => [11.2543, 125.0000],
        'zamboanga' => [6.9214, 122.0790],
        'cagayan de oro' => [8.4542, 124.6319],
        'davao' => [7.1907, 125.4553],
        'general santos' => [6.1164, 125.1716],
        'butuan' => [8.9475, 125.5406],
        'cotabato' => [7.2047, 124.2310],

        // Provinces & regions
        'batangas' => [13.7565, 121.0583],
        'cavite' => [14.2456, 120.8786],
        'laguna' => [14.1407, 121.4692],
        'rizal' => [14.6037, 121.3084],
        'quezon' => [14.0314, 122.1130],
        'bulacan' => [14.7943, 120.8799],
        'pampanga' => [15.0794, 120.6200],
        'pangasinan' => [15.8949, 120.2863],
        'ilocos region' => [16.0832, 120.6200],
        'cagayan valley' => [16.9754, 121.8107],
        'central luzon' => [15.4828, 120.7120],
        'calabarzon' => [14.1008, 121.0794],
        'mimaropa' => [9.8432, 118.7365],
        'bicol region' => [13.4210, 123.4137],
        'western visayas' => [11.0050, 122.5373],
        'central visayas' => [9.8169, 124.0641],
        'eastern visayas' => [11.2445, 124.9600],
        'zamboanga peninsula' => [7.8327, 123.2966],
        'northern mindanao' => [8.0202, 124.6857],
        'davao region' => [7.3042, 126.0893],
        'soccsksargen' => [6.2707, 124.6857],
        'ncr' => [14.5995, 120.9842],
        'metro manila' => [14.5995, 120.9842],
        'car' => [17.3513, 121.1719],
        'caraga' => [8.8015, 125.7407],
        'barmm' => [6.9568, 124.2422],
    ];

    foreach ([$barangay, $city, $province, $region] as $candidate) {
        $key = strtolower(clean_ph_place_name($candidate));
        if ($key !== '' && isset($places[$key])) {
            return ['lat' => $places[$key][0], 'lng' => $places[$key][1]];
        }
    }

    // Center of Philippines as absolute last resort
    return ['lat' => 12.8797, 'lng' => 121.7740];
}

/**
 * Resolve accurate [lat, lng, precision] for a Philippine address.
 */
function geocode_ph_location(
    string $address = '',
    string $barangay = '',
    string $city = '',
    string $province = '',
    string $region = ''
): array {
    $cAddr = trim(preg_replace('/\s+/', ' ', $address));
    $cBrgy = clean_ph_place_name($barangay);
    $cCity = clean_ph_place_name($city);
    $cProv = clean_ph_place_name($province);

    if ($cProv !== '' && strcasecmp($cProv, $cCity) === 0) {
        $cProv = '';
    }

    // 1. Exact street + barangay + city + province
    if ($cAddr !== '' && ($cBrgy !== '' || $cCity !== '')) {
        $parts = array_filter([$cAddr, $cBrgy, $cCity, $cProv, 'Philippines']);
        $hit = query_nominatim_ph(implode(', ', $parts));
        if ($hit) {
            return ['lat' => $hit['lat'], 'lng' => $hit['lng'], 'precision' => 'street'];
        }
    }

    // 2. Barangay + city + province
    if ($cBrgy !== '' && $cCity !== '') {
        $parts = array_filter([$cBrgy, $cCity, $cProv, 'Philippines']);
        $hit = query_nominatim_ph(implode(', ', $parts));
        if ($hit) {
            return ['lat' => $hit['lat'], 'lng' => $hit['lng'], 'precision' => 'barangay'];
        }
    }

    // 3. City / Municipality + province
    if ($cCity !== '') {
        $parts = array_filter([$cCity, $cProv, 'Philippines']);
        $hit = query_nominatim_ph(implode(', ', $parts));
        if ($hit) {
            return ['lat' => $hit['lat'], 'lng' => $hit['lng'], 'precision' => 'city'];
        }
    }

    // 4. Built-in Philippine centroid fallback
    $fb = ph_fallback_centroid($cBrgy, $cCity, $cProv, $region);
    return ['lat' => $fb['lat'], 'lng' => $fb['lng'], 'precision' => 'fallback'];
}

/**
 * Compute deterministic micro-offset (~50-140m) around a centroid so pins in the
 * same barangay stay distinct while remaining geographically accurate.
 */
function offset_ph_coords(float $lat, float $lng, string $seed, float $maxDeg = 0.0012): array
{
    $h = crc32($seed);
    $angle = (abs($h) % 6283) / 1000.0;
    $dist = $maxDeg * (0.25 + ((abs($h >> 8) % 750) / 1000.0));
    return [
        'lat' => round($lat + sin($angle) * $dist, 6),
        'lng' => round($lng + cos($angle) * $dist, 6),
    ];
}
?>
