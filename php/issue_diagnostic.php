<?php
/**
 * Temporary diagnostic for the issue-reporting feature.
 * Open this in the browser after logging in, e.g.
 *   https://your-site/php/issue_diagnostic.php
 * It returns JSON describing the session and the issue_reports table.
 * Delete this file once the problem is fixed.
 */
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db.php';

$out = [
    'php_version' => PHP_VERSION,
    'session' => [
        'logged_in' => isset($_SESSION['user_id']),
        'user_id'   => $_SESSION['user_id'] ?? null,
        'role'      => $_SESSION['role'] ?? null,
    ],
    'db' => [
        'host'      => $host ?? null,
        'name'      => $db ?? null,
        'connected' => isset($conn) && $conn instanceof mysqli && !$conn->connect_error,
    ],
];

$table = 'issue_reports';
try {
    $safe = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '{$safe}'");
    $out['db']['table_exists'] = $res && $res->num_rows > 0;
} catch (Throwable $e) {
    $out['db']['table_exists'] = false;
    $out['db']['table_check_error'] = $e->getMessage();
}

if (!empty($out['db']['table_exists'])) {
    try {
        $columns = [];
        $res = $conn->query('SHOW COLUMNS FROM issue_reports');
        while ($row = $res->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        $out['db']['columns'] = $columns;

        $res = $conn->query('SELECT COUNT(*) AS total FROM issue_reports');
        $out['db']['total_reports'] = (int) $res->fetch_assoc()['total'];

        if (($_SESSION['role'] ?? '') === 'user' && isset($_SESSION['user_id'])) {
            $uid = (int) $_SESSION['user_id'];
            $res = $conn->query("SELECT COUNT(*) AS total FROM issue_reports WHERE user_id = {$uid}");
            $out['db']['my_reports'] = (int) $res->fetch_assoc()['total'];
        }

        try {
            $res = $conn->query('SELECT COUNT(*) AS total FROM issue_reports r JOIN users u ON u.id = r.user_id');
            $out['db']['admin_join_count'] = (int) $res->fetch_assoc()['total'];
        } catch (Throwable $e) {
            $out['db']['admin_join_error'] = $e->getMessage();
        }

        if (($_SESSION['role'] ?? '') === 'admin') {
            $latest = [];
            $res = $conn->query('SELECT id, reference, user_id, issue_type, status, created_at FROM issue_reports ORDER BY id DESC LIMIT 5');
            while ($row = $res->fetch_assoc()) {
                $latest[] = $row;
            }
            $out['db']['latest_reports'] = $latest;
        }
    } catch (Throwable $e) {
        $out['db']['query_error'] = $e->getMessage();
    }
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
