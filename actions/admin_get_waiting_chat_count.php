<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// Only admins can get this count
if (!is_logged_in() || get_user_role() !== 'ADMIN') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

try {
    // Count waiting chats from logged-in users, not yet picked up by an admin
    $stmt = $conn->prepare("SELECT COUNT(*) as waiting_count FROM live_chats WHERE status = 'waiting' AND is_guest = 0 AND admin_id IS NULL");
    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();

    echo json_encode(['success' => true, 'count' => (int)$data['waiting_count']]);

} catch (Exception $e) {
    error_log("Admin get waiting chats count error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not fetch waiting chat count.']);
}

// $conn->close();
?>
