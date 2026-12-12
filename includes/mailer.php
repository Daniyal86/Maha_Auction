<?php
// includes/mailer.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/logger.php';

/**
 * Sends a secure email using the SMTP protocol via direct socket connections.
 * This removes reliance on server local mail delivery configuration and utilizes
 * a Google App Password or standard SMTP service.
 *
 * @param string $to          Recipient email address.
 * @param string $subject     Subject line of the email.
 * @param string $message     The body text of the email.
 * @param string|null $from   Optional sender address. Defaults to SMTP_USER.
 * @return bool True if the mail was successfully accepted by SMTP server, false otherwise.
 */
function send_smtp_email($to, $subject, $message, $from = null) {
    // 1. Gather configuration constants
    $host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
    $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 465;
    $username = defined('SMTP_USER') ? SMTP_USER : '';
    $password = defined('SMTP_PASS') ? SMTP_PASS : '';

    // 2. Fallback to default PHP mail() if SMTP is not configured
    if (empty($username) || empty($password)) {
        log_security_event('MAILER_INFO', 'WARN', "SMTP credentials missing. Falling back to native mail().");
        $headers = "From: " . ($from ?: "no-reply@mahaauctions.com") . "\r\n" .
                   "Reply-To: " . ($from ?: "support@mahaauctions.com") . "\r\n" .
                   "X-Mailer: PHP/" . phpversion();
        return @mail($to, $subject, $message, $headers);
    }

    $sender_email = $from ?: $username;

    // Helper function to read SMTP responses
    $readResponse = function($socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $response;
    };

    // 3. Open connection to SMTP server
    // Gmail port 465 uses SSL connection prefix
    $connection_prefix = ($port === 465) ? 'ssl://' : '';
    $socket = @fsockopen($connection_prefix . $host, $port, $errno, $errstr, 15);

    if (!$socket) {
        log_security_event('SMTP_ERROR', 'FAILURE', "Connection to {$host}:{$port} failed: {$errstr} ({$errno})");
        // Fallback to PHP native mail in case of socket failure
        $headers = "From: MahaAuctions <{$sender_email}>\r\n" .
                   "X-Mailer: PHP/" . phpversion();
        return @mail($to, $subject, $message, $headers);
    }

    // Read initial greeting
    $readResponse($socket);

    // HELO/EHLO handshake
    $client_domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
    fwrite($socket, "EHLO {$client_domain}\r\n");
    $readResponse($socket);

    // 4. Authenticate
    fwrite($socket, "AUTH LOGIN\r\n");
    $readResponse($socket);

    fwrite($socket, base64_encode($username) . "\r\n");
    $readResponse($socket);

    fwrite($socket, base64_encode($password) . "\r\n");
    $auth_response = $readResponse($socket);

    if (strpos($auth_response, '235') === false) {
        log_security_event('SMTP_ERROR', 'FAILURE', "SMTP Auth Failed for {$username}. Response: " . trim($auth_response));
        fclose($socket);
        // Fallback to php mail()
        $headers = "From: MahaAuctions <{$sender_email}>\r\n" .
                   "X-Mailer: PHP/" . phpversion();
        return @mail($to, $subject, $message, $headers);
    }

    // 5. Setup Mail Transaction
    fwrite($socket, "MAIL FROM:<{$sender_email}>\r\n");
    $readResponse($socket);

    fwrite($socket, "RCPT TO:<{$to}>\r\n");
    $readResponse($socket);

    // 6. Send Mail Data
    fwrite($socket, "DATA\r\n");
    $readResponse($socket);

    // Construct headers securely
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "From: MahaAuctions <{$sender_email}>\r\n";
    $headers .= "To: <{$to}>\r\n";
    $headers .= "Subject: {$subject}\r\n";
    $headers .= "Date: " . date('r') . "\r\n";
    $headers .= "Message-ID: <" . md5(uniqid(time())) . "@" . $host . ">\r\n";

    // Write content and mark ending block (a dot on a single line)
    fwrite($socket, $headers . "\r\n" . $message . "\r\n.\r\n");
    $data_response = $readResponse($socket);

    // QUIT command
    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    if (strpos($data_response, '250') === false) {
        log_security_event('SMTP_ERROR', 'FAILURE', "SMTP DATA transmission failed: " . trim($data_response));
        return false;
    }

    return true;
}
