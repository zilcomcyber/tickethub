<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['chat_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    exit();
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit();
}

$chat_id = (int)$_POST['chat_id'];
$closed_by_role = ''; // Determine who is trying to close

$current_user_id = null;
$is_admin_requesting = false;

if (is_logged_in()) {
    $current_user_id = get_current_user_id();
    if (get_user_role() === 'ADMIN') {
        $is_admin_requesting = true;
        $closed_by_role = 'admin';
    } else {
        $closed_by_role = 'user';
    }
} else {
    // For this system, only logged-in users can initiate chats, so a non-logged-in user shouldn't be able to close.
    // If guest chats were allowed and identified by session_id, logic would differ.
    echo json_encode(['success' => false, 'message' => 'Authentication required to close a chat.']);
    exit();
}


if ($chat_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid chat ID.']);
    exit();
}

$conn->begin_transaction();
try {
    // Fetch chat details to verify ownership or admin rights
    $stmt_check_chat = $conn->prepare("SELECT user_identifier, admin_id, status FROM live_chats WHERE id = ?");
    if (!$stmt_check_chat) throw new Exception("Prepare check chat failed: " . $conn->error);
    $stmt_check_chat->bind_param("i", $chat_id);
    $stmt_check_chat->execute();
    $result_chat = $stmt_check_chat->get_result();
    $chat_data = $result_chat->fetch_assoc();
    $stmt_check_chat->close();

    if (!$chat_data) {
        // Chat might have already been deleted
        error_log("Attempt to close non-existent chat ID {$chat_id} by User/Admin ID {$current_user_id}.");
        echo json_encode(['success' => true, 'message' => 'Chat session already closed or not found.']);
        $conn->rollback(); // No changes needed
        exit();
    }

    // Authorization:
    // User can close their own chat.
    // Admin can close a chat they are assigned to, or any chat if they have global close rights (current logic focuses on assigned).
    $can_close = false;
    if ($is_admin_requesting) {
        // Admin can close a chat they are assigned to, or any active/waiting chat.
        // For simplicity now, an admin can close any chat if needed for cleanup.
        // A more refined logic might check if $chat_data['admin_id'] == $current_user_id or if the chat is 'waiting'.
        $can_close = true;
    } elseif ($chat_data['user_identifier'] == (string)$current_user_id) { // Ensure types match for comparison
        $can_close = true;
    }

    if (!$can_close) {
        error_log("Unauthorized attempt to close chat ID {$chat_id} by User ID {$current_user_id}. Chat owner: {$chat_data['user_identifier']}, Assigned admin: {$chat_data['admin_id']}");
        throw new Exception("You are not authorized to close this chat session.");
    }

    // Delete messages associated with the chat
    $stmt_delete_messages = $conn->prepare("DELETE FROM live_chat_messages WHERE chat_id = ?");
    if (!$stmt_delete_messages) throw new Exception("Prepare delete messages failed: " . $conn->error);
    $stmt_delete_messages->bind_param("i", $chat_id);
    if (!$stmt_delete_messages->execute()) {
        error_log("Error deleting messages for chat_id {$chat_id}: " . $stmt_delete_messages->error);
        // Potentially continue to delete the chat session itself to avoid orphaned sessions.
    }
    $stmt_delete_messages->close();

    // Delete the chat session itself
    $stmt_delete_chat = $conn->prepare("DELETE FROM live_chats WHERE id = ?");
    if (!$stmt_delete_chat) throw new Exception("Prepare delete chat session failed: " . $conn->error);
    $stmt_delete_chat->bind_param("i", $chat_id);
    if (!$stmt_delete_chat->execute()) throw new Exception("Execute delete chat session failed: " . $stmt_delete_chat->error);

    $affected_rows_chat = $stmt_delete_chat->affected_rows;
    $stmt_delete_chat->close();

    $conn->commit();
    if ($affected_rows_chat > 0) {
        error_log("Chat session ID {$chat_id} closed and deleted by {$closed_by_role} ID {$current_user_id}.");
        echo json_encode(['success' => true, 'message' => 'Chat session closed and deleted.']);
    } else {
        // This could happen if another process deleted it just before this commit.
        error_log("Chat session ID {$chat_id} was already deleted when trying to finalize close by {$closed_by_role} ID {$current_user_id}.");
        echo json_encode(['success' => true, 'message' => 'Chat session already closed.']);
    }


} catch (Exception $e) {
    $conn->rollback();
    error_log("Chat close error: " . $e->getMessage() . " ChatID: {$chat_id}, ClosedByRole: {$closed_by_role}, RequestingUserID: {$current_user_id}");
    echo json_encode(['success' => false, 'message' => 'Could not close chat session. ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')]);
}

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>