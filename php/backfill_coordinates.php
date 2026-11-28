<?php
/**
 * One-time coordinate backfill for the customer locations map.
 *
 * Fills missing barangay, cabinet, and customer lat/lng values using the
 * same OpenStreetMap/Nominatim geocoder used during registration. Safe to
 * re-run: rows that already have valid WGS84 coordinates are left untouched.
 *
 * Usage (CLI):
 *   php php/backfill_coordinates.php
 *
 * Or open it in a browser while signed in as an admin; it returns JSON.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/geocode_helper.php';

if (PHP_SAPI !== 'cli') {
    session_start();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
}

@set_time_limit(0);

$summary = [
    'success'   => true,
    'barangays' => ['updated' => 0, 'skipped' => 0],
    'cabinets'  => ['updated' => 0, 'skipped' => 0],
    'customers' => ['updated' => 0, 'skipped' => 0],
];

$needsCoords = static function ($lat, $lng): bool {
    return $lat === null || $lat === '' || $lng === null || $lng === ''
        || (float) $lat === 0.0 || (float) $lng === 0.0;
};

// 1. Barangays -> geocode name + city + region.
$res = $conn->query("SELECT id, name, city, region, lat, lng FROM barangays");
while ($res && ($b = $res->fetch_assoc())) {
    if (!$needsCoords($b['lat'], $b['lng'])) {
        $summary['barangays']['skipped']++;
        continue;
    }
    $geo = geocode_ph_location('', $b['name'], $b['city'], '', $b['region']);
    $stmt = $conn->prepare("UPDATE barangays SET lat = ?, lng = ? WHERE id = ?");
    $stmt->bind_param('dds', $geo['lat'], $geo['lng'], $b['id']);
    $stmt->execute();
    $summary['barangays']['updated']++;
}

// 2. Cabinets -> deterministic ~40 m offset around their barangay centroid.
$res = $conn->query("
    SELECT c.id, c.lat, c.lng, b.lat AS b_lat, b.lng AS b_lng
    FROM cabinets c
    LEFT JOIN barangays b ON b.id = c.barangay_id
");
while ($res && ($c = $res->fetch_assoc())) {
    if (!$needsCoords($c['lat'], $c['lng']) || $needsCoords($c['b_lat'], $c['b_lng'])) {
        $summary['cabinets']['skipped']++;
        continue;
    }
    $pt = offset_ph_coords((float) $c['b_lat'], (float) $c['b_lng'], $c['id'], 0.0004);
    $stmt = $conn->prepare("UPDATE cabinets SET lat = ?, lng = ? WHERE id = ?");
    $stmt->bind_param('dds', $pt['lat'], $pt['lng'], $c['id']);
    $stmt->execute();
    $summary['cabinets']['updated']++;
}

// 3. Customers -> geocode the street address, else offset around barangay.
$res = $conn->query("
    SELECT c.id, c.customer_code, c.address, c.city, c.province, c.region,
           c.lat, c.lng, b.name AS brgy_name, b.lat AS b_lat, b.lng AS b_lng
    FROM customers c
    LEFT JOIN barangays b ON b.id = c.barangay_id
");
while ($res && ($c = $res->fetch_assoc())) {
    if (!$needsCoords($c['lat'], $c['lng'])) {
        $summary['customers']['skipped']++;
        continue;
    }
    $geo = geocode_ph_location(
        (string) $c['address'],
        (string) ($c['brgy_name'] ?? ''),
        (string) $c['city'],
        (string) ($c['province'] ?? ''),
        (string) $c['region']
    );
    if ($geo['precision'] === 'street') {
        $lat = (float) $geo['lat'];
        $lng = (float) $geo['lng'];
    } elseif (!$needsCoords($c['b_lat'], $c['b_lng'])) {
        $pt = offset_ph_coords((float) $c['b_lat'], (float) $c['b_lng'], $c['address'] . '|' . $c['customer_code'], 0.0012);
        $lat = $pt['lat'];
        $lng = $pt['lng'];
    } else {
        $lat = (float) $geo['lat'];
        $lng = (float) $geo['lng'];
    }
    $stmt = $conn->prepare("UPDATE customers SET lat = ?, lng = ? WHERE id = ?");
    $stmt->bind_param('ddi', $lat, $lng, $c['id']);
    $stmt->execute();
    $summary['customers']['updated']++;
}

echo json_encode($summary, JSON_PRETTY_PRINT) . PHP_EOL;
