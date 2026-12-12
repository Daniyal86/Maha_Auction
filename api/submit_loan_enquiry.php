<?php
// api/submit_loan_enquiry.php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Collect & sanitize inputs
$customer_name = trim($_POST['customer_name'] ?? '');
$mobile_number = preg_replace('/[^0-9+\-\s]/', '', trim($_POST['mobile_number'] ?? ''));
$mobile_digits = preg_replace('/[^0-9]/', '', $mobile_number);
$email = trim($_POST['email'] ?? '');
$property_location = trim($_POST['property_location'] ?? '');
$estimated_value = floatval(preg_replace('/[^0-9.]/', '', $_POST['estimated_value'] ?? '0'));
$required_loan_amount = floatval(preg_replace('/[^0-9.]/', '', $_POST['required_loan_amount'] ?? '0'));
$loan_type = trim($_POST['loan_type'] ?? '');
$additional_info = trim($_POST['additional_info'] ?? '');

// Server-side validation
$errors = [];
if (strlen($customer_name) < 2) {
    $errors[] = 'Please enter your full name.';
}
if (strlen($mobile_digits) < 10 || strlen($mobile_digits) > 13) {
    $errors[] = 'Please enter a valid 10-digit mobile number.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (strlen($property_location) < 2) {
    $errors[] = 'Please enter the property location.';
}
if ($estimated_value <= 0) {
    $errors[] = 'Estimated property value must be greater than zero.';
}
if ($required_loan_amount <= 0) {
    $errors[] = 'Required loan amount must be greater than zero.';
}
if ($required_loan_amount > $estimated_value * 1.1 && $estimated_value > 0) {
    $errors[] = 'Required loan amount cannot exceed estimated property value.';
}
$allowed_loan_types = [
    'Auction Property Loan',
    'Home Loan',
    'Commercial Property Loan',
    'Loan Against Property',
    'Industrial Asset Loan',
    'Balance Transfer / Top-Up'
];
if (!in_array($loan_type, $allowed_loan_types, true)) {
    $errors[] = 'Please select a valid loan type.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

try {
    // Ensure table exists gracefully
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `loan_enquiries` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `customer_name` VARCHAR(120) NOT NULL,
          `mobile_number` VARCHAR(20) NOT NULL,
          `email` VARCHAR(150) NOT NULL,
          `property_location` VARCHAR(255) NOT NULL,
          `estimated_value` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
          `required_loan_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
          `loan_type` VARCHAR(100) NOT NULL,
          `additional_info` TEXT DEFAULT NULL,
          `status` ENUM('New', 'Contacted', 'In Review', 'Approved', 'Rejected') DEFAULT 'New',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $stmt = $pdo->prepare("
        INSERT INTO loan_enquiries
        (customer_name, mobile_number, email, property_location, estimated_value, required_loan_amount, loan_type, additional_info, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'New')
    ");
    $stmt->execute([
        $customer_name,
        $mobile_number,
        $email,
        $property_location,
        $estimated_value,
        $required_loan_amount,
        $loan_type,
        $additional_info
    ]);
    $enquiry_id = (int)$pdo->lastInsertId();

    $formatted_val = '₹ ' . number_format($estimated_value, 0, '.', ',');
    $formatted_loan = '₹ ' . number_format($required_loan_amount, 0, '.', ',');

    // Admin Email Notification
    $admin_email = defined('SMTP_USER') && SMTP_USER ? SMTP_USER : 'support@mahaauctions.gov.in';
    $admin_subject = "New Loan Enquiry #{$enquiry_id} - {$customer_name} ({$loan_type})";
    $admin_body = "A new loan enquiry has been submitted on MahaAuctions.\n\n"
        . "Enquiry ID: #{$enquiry_id}\n"
        . "Customer Name: {$customer_name}\n"
        . "Mobile Number: {$mobile_number}\n"
        . "Email Address: {$email}\n"
        . "Property Location: {$property_location}\n"
        . "Estimated Property Value: {$formatted_val}\n"
        . "Required Loan Amount: {$formatted_loan}\n"
        . "Loan Type: {$loan_type}\n"
        . "Additional Info: " . ($additional_info ?: 'None provided') . "\n\n"
        . "Submitted on: " . date('d M Y, h:i A');

    $admin_mail_sent = @send_smtp_email($admin_email, $admin_subject, $admin_body);

    // Customer Confirmation Email
    $cust_subject = "MahaAuctions Loan Enquiry Received (#{$enquiry_id})";
    $cust_body = "Dear {$customer_name},\n\n"
        . "Thank you for submitting your loan enquiry with MahaAuctions.\n"
        . "Our banking & finance advisor will contact you shortly on {$mobile_number}.\n\n"
        . "Summary:\n"
        . "- Reference ID: #{$enquiry_id}\n"
        . "- Loan Type: {$loan_type}\n"
        . "- Property Location: {$property_location}\n"
        . "- Estimated Value: {$formatted_val}\n"
        . "- Required Loan: {$formatted_loan}\n\n"
        . "For urgent assistance, call or WhatsApp us at +91 96044 96521.\n\n"
        . "Best Regards,\n"
        . "MahaAuctions Finance Desk\n"
        . "Office No. 8, First Floor, Charudataa Chambers, Nashik - 422001";

    @send_smtp_email($email, $cust_subject, $cust_body);

    // WhatsApp pre-filled notification link
    $wa_text = "Hello MahaAuctions Finance Team,\n"
        . "I have submitted a Loan Enquiry (#{$enquiry_id}).\n"
        . "Name: {$customer_name}\n"
        . "Mobile: {$mobile_number}\n"
        . "Email: {$email}\n"
        . "Loan Type: {$loan_type}\n"
        . "Location: {$property_location}\n"
        . "Property Value: {$formatted_val}\n"
        . "Loan Required: {$formatted_loan}"
        . ($additional_info ? "\nNotes: {$additional_info}" : "");
    $whatsapp_url = 'https://wa.me/919604496521?text=' . rawurlencode($wa_text);

    echo json_encode([
        'success' => true,
        'enquiry_id' => $enquiry_id,
        'email_sent' => (bool)$admin_mail_sent,
        'whatsapp_url' => $whatsapp_url,
        'message' => 'Your loan enquiry has been submitted successfully! Our finance advisor will reach out soon.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to save loan enquiry right now. Please try again.']);
}

