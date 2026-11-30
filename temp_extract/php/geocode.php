<?php
/**
 * Admin-only geocoding endpoint used by the map coverage verifier drawer.
 */
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/geocode_helper.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

$address  = trim((string) ($_GET['address'] ?? ''));
$barangay = trim((string) ($_GET['barangay'] ?? ''));
$city     = trim((string) ($_GET['city'] ?? ''));
$province = trim((string) ($_GET['province'] ?? ''));
$region   = trim((string) ($_GET['region'] ?? ''));

$geo = geocode_ph_location($address, $barangay, $city, $province, $region);
echo json_encode([
    'success'   => true,
    'lat'       => $geo['lat'],
    'lng'       => $geo['lng'],
    'precision' => $geo['precision'],
]);
?>
