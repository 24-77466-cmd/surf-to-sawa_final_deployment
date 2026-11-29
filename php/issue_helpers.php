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
?>
