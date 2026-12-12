<?php
// includes/logger.php

/**
 * Logs security-relevant occurrences inside the application for audit trails.
 *
 * @param string $action   The category of action (e.g., LOGIN_FAILED, RATE_LIMIT_BLOCKED, PASSWORD_RESET_REQUESTED).
 * @param string $status   The result status (e.g., SUCCESS, FAILURE, WARN, BLOCKED).
 * @param string $details  Contextual details (e.g., email address, endpoint target, error summary).
 * @return bool True if successfully logged.
 */
function log_security_event($action, $status, $details = '') {
    $log_dir = dirname(__DIR__) . '/logs';
    $log_file = $log_dir . '/security.log';

    // Automatically create directory if missing
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0755, true);
    }

    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN_IP';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'NO_AGENT';

    // Format clean tab-separated or structured log entries
    $sanitized_action = str_replace(["\r", "\n", "\t"], ' ', $action);
    $sanitized_status = str_replace(["\r", "\n", "\t"], ' ', $status);
    $sanitized_details = str_replace(["\r", "\n", "\t"], ' ', $details);

    $log_entry = sprintf(
        "[%s] [IP: %s] [ACTION: %s] [STATUS: %s] [UA: %s] - %s%s",
        $timestamp,
        $ip,
        $sanitized_action,
        $sanitized_status,
        $user_agent,
        $sanitized_details,
        PHP_EOL
    );

    return (bool)file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}
