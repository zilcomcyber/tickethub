<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in() || get_user_role() !== 'ADMIN') {
    echo json_encode(['success' => false, 'message' => 'Admin authorization required.']);
    exit();
}

// CSRF token check for GET requests can be optional but added for consistency if desired
// if (!verify_csrf_token($_GET['csrf_token'] ?? '')) {
//     echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
//     exit();
// }

$current_admin_id = get_current_user_id();
$chats = [];

try {
    // Fetch active chats assigned to the current admin
    // Includes user's email and a preview of the last message in that chat.
    $sql = "SELECT 
                lc.id, 
                lc.user_identifier, 
                u.email as user_email,
                lc.last_user_activity,
                lc.last_admin_activity,
                lc.updated_at,
                (SELECT message_text FROM live_chat_messages WHERE chat_id = lc.id ORDER BY timestamp DESC LIMIT 1) as last_message_preview
            FROM live_chats lc
            JOIN users u ON lc.user_identifier = u.id -- Assuming user_identifier is user_id for logged-in users
            WHERE lc.admin_id = ? AND lc.status = 'active'
            ORDER BY lc.updated_at DESC"; // Show most recently active chats first

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare statement failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $current_admin_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $row['user_identifier_display'] = $row['user_email'] ?: ('User ' . $row['user_identifier']);
        if ($row['last_message_preview']) {
            $row['last_message_preview'] = mb_substr($row['last_message_preview'], 0, 50) . (mb_strlen($row['last_message_preview']) > 50 ? '...' : '');
        } else {
            $row['last_message_preview'] = 'No messages yet or chat just started.';
        }
        $chats[] = $row;
    }
    $stmt->close();

    echo json_encode(['success' => true, 'chats' => $chats]);

} catch (Exception $e) {
    error_log("Admin get my active chats list error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not fetch your active chats. ' . $e->getMessage()]);
}

// $conn->close(); // Connection might be needed by other AJAX calls
?>
