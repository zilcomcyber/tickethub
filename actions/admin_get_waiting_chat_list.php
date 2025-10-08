<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in() || get_user_role() !== 'ADMIN') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

try {
    $chats = [];
    // Fetch user_identifier (which is user_id for logged-in users)
    // and also user's email from the users table.
    // Only fetch chats that have not been picked up by an admin (admin_id IS NULL)
    $sql = "SELECT lc.id, lc.user_identifier, lc.first_message_preview, lc.created_at, u.email as user_email
            FROM live_chats lc
            JOIN users u ON lc.user_identifier = u.id -- Join with users table
            WHERE lc.status = 'waiting' AND lc.is_guest = 0 AND lc.admin_id IS NULL
            ORDER BY lc.created_at ASC"; // Oldest waiting chats first

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        // For logged-in users, user_identifier_display will be their email.
        $row['user_identifier_display'] = $row['user_email'] ?: ('User ' . $row['user_identifier']);
        $chats[] = $row;
    }
    $stmt->close();

    echo json_encode(['success' => true, 'chats' => $chats]);

} catch (Exception $e) {
    error_log("Admin get waiting chats list error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not fetch waiting chats list. ' . $e->getMessage()]);
}

// $conn->close();
?>
