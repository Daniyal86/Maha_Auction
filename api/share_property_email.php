<?php
// api/share_property_email.php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$property_id = trim($_POST['property_id'] ?? '');
$recipient_email = trim($_POST['recipient_email'] ?? '');
$sender_name = trim($_POST['sender_name'] ?? 'MahaAuctions Advisor');
$custom_message = trim($_POST['message'] ?? '');

if (empty($property_id)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Missing property ID.']);
    exit;
}
if (!filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid recipient email address.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as city_name FROM properties p LEFT JOIN cities c ON p.city_id = c.id WHERE p.id = ?");
    $stmt->execute([$property_id]);
    $prop = $stmt->fetch();

    if (!$prop) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Property not found.']);
        exit;
    }

    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script_dir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
    $base_url = "{$scheme}://{$host}{$script_dir}";
    $property_url = "{$base_url}/property.php?id=" . urlencode($prop['id']);
    $pdf_url = "{$base_url}/property_pdf.php?id=" . urlencode($prop['id']);

    $subject = "Property Details: {$prop['title']} ({$prop['reserve_price']}) | MahaAuctions";
    $body = "Hello,\n\n"
        . "{$sender_name} has shared a verified property listing from MahaAuctions with you.\n\n";
    if (!empty($custom_message)) {
        $body .= "Personal Note:\n\"{$custom_message}\"\n\n";
    }
    $body .= "----------------------------------------\n"
        . "PROPERTY SUMMARY\n"
        . "----------------------------------------\n"
        . "Listing ID: {$prop['listing_id']}\n"
        . "Title: {$prop['title']}\n"
        . "Category: {$prop['category']} | Type: {$prop['type']}\n"
        . "Reserve Price: {$prop['reserve_price']}\n"
        . "Location: {$prop['address']}\n"
        . "Institution / Source: " . ($prop['bank'] ?: 'N/A') . "\n"
        . "Possession: " . ($prop['possession'] ?: 'N/A') . "\n"
        . "----------------------------------------\n\n"
        . "View Full Details & Enquire Online:\n{$property_url}\n\n"
        . "Download Branded PDF Brochure:\n{$pdf_url}\n\n"
        . "Need Assistance? Contact MahaAuctions:\n"
        . "Phone / WhatsApp: +91 96044 96521\n"
        . "Email: support@mahaauctions.gov.in\n"
        . "Office: Office No. 8, First Floor, Charudataa Chambers, Kanhere Wadi, Nashik - 422001\n";

    $sent = @send_smtp_email($recipient_email, $subject, $body);
    $mailto_url = 'mailto:' . rawurlencode($recipient_email) . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);

    echo json_encode([
        'success' => true,
        'smtp_sent' => (bool)$sent,
        'mailto_url' => $mailto_url,
        'message' => $sent
            ? "Property details emailed successfully to {$recipient_email}!"
            : "Prepared email for {$recipient_email}. If SMTP is offline locally, use the Open Email App button."
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to fetch property details.']);
}

