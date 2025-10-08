<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit();
}

if (!verify_csrf_token($_GET['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit();
}

$user_id = get_current_user_id();

try {
    $stmt_check_session = $conn->prepare("SELECT id FROM live_chats WHERE user_identifier = ? AND status IN ('waiting', 'active') ORDER BY created_at DESC LIMIT 1");
    if (!$stmt_check_session) {
        throw new Exception("Database error (prepare check session): " . $conn->error);
    }
    $stmt_check_session->bind_param("s", $user_id); // user_identifier stores user_id as string for logged-in users
    if (!$stmt_check_session->execute()) {
        throw new Exception("Database error (execute check session): " . $stmt_check_session->error);
    }
    $result_session = $stmt_check_session->get_result();
    $session_data = $result_session->fetch_assoc();
    $stmt_check_session->close();

    if ($session_data) {
        echo json_encode(['success' => true, 'chat_id' => $session_data['id']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No active chat session found for this user.']);
    }

} catch (Exception $e) {
    error_log("Error in chat_get_user_session.php for User ID {$user_id}: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while checking for active chat session.']);
}

// $conn->close(); // Connection might be needed by other AJAX calls
?>
