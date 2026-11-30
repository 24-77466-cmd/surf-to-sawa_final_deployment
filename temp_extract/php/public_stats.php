<?php
/**
 * Public, database-backed counters for the landing page.
 * Only aggregate counts are exposed; no user rows or personal data.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
require_once __DIR__ . '/db.php';

function public_count(mysqli $conn, string $sql): int
{
    try {
        $res = $conn->query($sql);
        if ($res && ($row = $res->fetch_assoc())) {
            return (int) ($row['c'] ?? 0);
        }
    } catch (Throwable $e) {
        // A missing optional table should not break the landing page.
    }
    return 0;
}

echo json_encode([
    'success' => true,
    'stats'   => [
        // Registered customer accounts (admins excluded).
        'active_users'     => public_count($conn, "SELECT COUNT(*) AS c FROM users WHERE role = 'user'"),
        // Plans currently available for purchase.
        'plans'            => public_count($conn, 'SELECT COUNT(*) AS c FROM plans'),
        // Distinct coverage areas that actually have servable customer records.
        'regions'          => public_count($conn, "SELECT COUNT(DISTINCT region) AS c FROM customers WHERE region IS NOT NULL AND region <> '' AND status <> 'unavailable'"),
        'provinces'        => public_count($conn, "SELECT COUNT(DISTINCT province) AS c FROM customers WHERE province IS NOT NULL AND province <> '' AND status <> 'unavailable'"),
        'cities'           => public_count($conn, "SELECT COUNT(DISTINCT city) AS c FROM customers WHERE city IS NOT NULL AND city <> '' AND status <> 'unavailable'"),
        // Active installed customer lines.
        'active_customers' => public_count($conn, "SELECT COUNT(*) AS c FROM customers WHERE status = 'active'"),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
