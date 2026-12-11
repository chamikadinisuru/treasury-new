<?php
/**
 * Contact Inquiry Submission API Handler
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$name     = sanitize_input($_POST['name'] ?? '');
$email    = sanitize_input($_POST['email'] ?? '');
$phone    = sanitize_input($_POST['phone'] ?? '');
$division = sanitize_input($_POST['division'] ?? 'General');
$message  = sanitize_input($_POST['message'] ?? '');

if (empty($name) || empty($email) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'කරුණාකර සියලුම අනිවාර්‍ය තොරතුරු පුරවන්න.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'වලංගු විද්‍යුත් තැපැල් ලිපිනයක් (Email) ඇතුළත් කරන්න.']);
    exit;
}

try {
    $db = get_db_connection();
    $stmt = $db->prepare("INSERT INTO treasury_inquiries (name, email, phone, division, message) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $division, $message]);

    echo json_encode([
        'success' => true,
        'message' => 'ස්තූතියි! ඔබේ විමසීම සාර්‍ථකව භාණ්ඩාගාර කාර්‍යාලය වෙත යොමු කරන ලදී. අප නිලධාරියෙකු කඩිනමින් ඔබ හා සම්බන්ධ වනු ඇත.'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'දත්ත සුරැකීමේදී දෝෂයක් හටගත්තේය: ' . $e->getMessage()
    ]);
}
