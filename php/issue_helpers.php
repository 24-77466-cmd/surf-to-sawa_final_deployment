<?php
/** Helpers for issue reporting. */
function generate_issue_reference(): string
{
    return 'ISS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function is_valid_issue_type($type): bool
{
    return is_string($type) && in_array($type, ['loss of signal', 'slow speed', 'fiber damage', 'intermittent drop', 'others'], true);
}

/**
 * Creates the issue_reports table if it does not exist yet and adds columns
 * that an older/partial table may be missing. Safe to call on every request.
 */
function ensure_issue_reports_table(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS issue_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reference VARCHAR(32) NOT NULL UNIQUE,
        user_id INT NOT NULL,
        issue_type ENUM('loss of signal', 'slow speed', 'fiber damage', 'intermittent drop', 'others') NOT NULL,
        description TEXT NOT NULL,
        status ENUM('pending', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        reviewed_at DATETIME DEFAULT NULL,
        reviewed_by INT DEFAULT NULL,
        KEY idx_issue_user_created (user_id, created_at),
        KEY idx_issue_status_created (status, created_at),
        CONSTRAINT issue_reports_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
        CONSTRAINT issue_reports_reviewer_fk FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $columns = [];
    $res = $conn->query('SHOW COLUMNS FROM issue_reports');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $columns[$row['Field']] = true;
        }
    }
    if (empty($columns['reviewed_at'])) {
        $conn->query('ALTER TABLE issue_reports ADD COLUMN reviewed_at DATETIME DEFAULT NULL');
    }
    if (empty($columns['reviewed_by'])) {
        $conn->query('ALTER TABLE issue_reports ADD COLUMN reviewed_by INT DEFAULT NULL');
    }
}
?>
