<?php
// contact.php — Mail handler for Changing Face Global
// Deployed on Xneelo cPanel hosting (PHP mail() supported)

// Destination email — change to the client's actual inbox
define('TO_EMAIL', 'info@changingfaceglobal.com');
define('TO_NAME',  'Changing Face Global');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.html');
    exit;
}

// ── Helper: sanitize plain text input ──────────────────────────────────────
function clean(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

// ── Collect & sanitize inputs ──────────────────────────────────────────────
$first_name = clean($_POST['first_name'] ?? '');
$last_name  = clean($_POST['last_name']  ?? '');
$email      = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone      = clean($_POST['phone']      ?? '');
$business   = clean($_POST['business']  ?? '');
$service    = clean($_POST['service']   ?? '');
$message    = clean($_POST['message']   ?? '');

// ── Server-side validation ─────────────────────────────────────────────────
$errors = [];

if (empty($first_name) || strlen($first_name) > 50) {
    $errors[] = 'Invalid first name.';
}
if (empty($last_name) || strlen($last_name) > 50) {
    $errors[] = 'Invalid last name.';
}
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email address.';
}
// SA phone: starts with +27 or 0, followed by 9 digits (total 10 or 12 chars)
if (!preg_match('/^(\+27|0)[0-9]{9}$/', preg_replace('/\s/', '', $phone))) {
    $errors[] = 'Invalid phone number.';
}
if (empty($business) || strlen($business) > 100) {
    $errors[] = 'Invalid business/organisation name.';
}
if (empty($message) || strlen($message) > 2000) {
    $errors[] = 'Invalid message.';
}

if (!empty($errors)) {
    header('Location: contact.html?sent=0');
    exit;
}

// ── Build email ────────────────────────────────────────────────────────────
$full_name = $first_name . ' ' . $last_name;
$subject   = 'New Enquiry from ' . $full_name . ' — Changing Face Global';

$body  = "You have received a new enquiry via the website contact form.\r\n";
$body .= str_repeat('-', 50) . "\r\n";
$body .= "First Name   : $first_name\r\n";
$body .= "Last Name    : $last_name\r\n";
$body .= "Email        : $email\r\n";
$body .= "Phone        : $phone\r\n";
$body .= "Business/Org : $business\r\n";
$body .= "Service      : " . ($service ?: 'Not specified') . "\r\n";
$body .= str_repeat('-', 50) . "\r\n";
$body .= "Message:\r\n$message\r\n";
$body .= str_repeat('-', 50) . "\r\n";
$body .= "Sent: " . date('Y-m-d H:i:s') . "\r\n";

// Headers — use the site's own email as sender to avoid spam filters
$headers  = 'From: ' . TO_NAME . ' Website <' . TO_EMAIL . '>' . "\r\n";
$headers .= 'Reply-To: ' . $full_name . ' <' . $email . '>' . "\r\n";
$headers .= 'X-Mailer: PHP/' . phpversion() . "\r\n";
$headers .= 'Content-Type: text/plain; charset=UTF-8' . "\r\n";

// ── Send ───────────────────────────────────────────────────────────────────
$sent = mail(TO_EMAIL, $subject, $body, $headers);

header('Location: contact.html?sent=' . ($sent ? '1' : '0'));
exit;
