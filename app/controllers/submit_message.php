<?php
// Handle public contact/order form submissions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json');

$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $phone === '' || $message === '') {
    echo json_encode(['success' => false, 'message' => 'Please provide name, phone and message.']);
    exit;
}

try {
    // Ensure table exists
    $conn->exec("CREATE TABLE IF NOT EXISTS customer_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(100) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('new','read') NOT NULL DEFAULT 'new',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $conn->prepare("INSERT INTO customer_messages (name, phone, message) VALUES (?, ?, ?)");
    $ok = $stmt->execute([$name, $phone, $message]);

    if ($ok) {
        echo json_encode(['success' => true, 'message' => 'Thank you! Your request has been received.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit. Please try again later.']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error.']);
}
exit;
