<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['chat_id'], $_POST['sender_type'], $_POST['message'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    exit();
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit();
}

$chat_id = (int)$_POST['chat_id'];
$sender_type = $_POST['sender_type']; // 'user' or 'admin'
$message_text = trim($_POST['message']);

if (empty($message_text) || !in_array($sender_type, ['user', 'admin']) || $chat_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit();
}

$sender_id_str = ''; // This will be the user_id (as string) for both logged-in users and admins
if ($sender_type === 'user') {
    if (!is_logged_in()) { // Chat restricted to logged-in users
        echo json_encode(['success' => false, 'message' => 'User not logged in.']);
        exit();
    }
    $sender_id_str = (string)get_current_user_id();
} elseif ($sender_type === 'admin') {
    if (!is_logged_in() || get_user_role() !== 'ADMIN') {
        echo json_encode(['success' => false, 'message' => 'Admin not authorized.']);
        exit();
    }
    $sender_id_str = (string)get_current_user_id(); // Admin's user_id
}

if (empty($sender_id_str)) {
     echo json_encode(['success' => false, 'message' => 'Sender could not be identified.']);
    exit();
}

$conn->begin_transaction();
try {
    // Verify chat session exists and is active or waiting (if user is sending to an unassigned admin)
    // Chat is only for logged-in users (is_guest = 0)
    $stmt_check_chat = $conn->prepare("SELECT status, user_identifier, admin_id FROM live_chats WHERE id = ? AND is_guest = 0");
    if (!$stmt_check_chat) {
        throw new Exception("Prepare check chat failed: " . $conn->error);
    }
    $stmt_check_chat->bind_param("i", $chat_id);
    $stmt_check_chat->execute();
    $result_chat = $stmt_check_chat->get_result();
    $chat_data = $result_chat->fetch_assoc();
    $stmt_check_chat->close();

    if (!$chat_data) {
        throw new Exception("Chat session not found or is invalid.");
    }

    if (in_array($chat_data['status'], ['closed_by_user', 'closed_by_admin', 'closed_by_timeout'])) {
         throw new Exception("Cannot send message. Chat session is closed.");
    }

    // Authorization check: ensure sender matches the role and identifier for the chat
    // user_identifier for live_chats table stores the user_id for logged-in users
    if ($sender_type === 'user' && $chat_data['user_identifier'] !== $sender_id_str) {
        throw new Exception("User unauthorized for this chat.");
    }
    // admin_id for live_chats table stores the admin's user_id (as int)
    if ($sender_type === 'admin' && ($chat_data['admin_id'] === null || (string)$chat_data['admin_id'] !== $sender_id_str)) {
        // If admin is sending and chat was 'waiting', and admin_id is not yet set,
        // this means admin is picking it up by sending the first message. This is less ideal than explicit pickup.
        // Primary pickup is via admin_pickup_chat.php.
        // If admin_id is set but doesn't match, it's an error.
        if ($chat_data['status'] === 'waiting' && $chat_data['admin_id'] === null) {
            // Allow sending message if admin is picking up a waiting chat.
            // The admin_id will be set in the UPDATE query below.
        } else if ((string)$chat_data['admin_id'] !== $sender_id_str) {
             throw new Exception("Admin unauthorized or not assigned to this chat.");
        }
    }


    $stmt_insert_message = $conn->prepare("INSERT INTO live_chat_messages (chat_id, sender_id, sender_type, message_text) VALUES (?, ?, ?, ?)");
    if (!$stmt_insert_message) {
        throw new Exception("Prepare insert message failed: " . $conn->error);
    }

    $stmt_insert_message->bind_param("isss", $chat_id, $sender_id_str, $sender_type, $message_text);
    if (!$stmt_insert_message->execute()) {
        throw new Exception("Execute insert message failed: " . $stmt_insert_message->error);
    }
    $newMessageId = $conn->insert_id;
    $stmt_insert_message->close();

    // Update last activity timestamp on the live_chats table
    $activity_column_update_sql = "";
    $status_update_sql_part = "";
    $admin_id_to_set = ($sender_type === 'admin') ? (int)$sender_id_str : null; // For admin_id column which is INT

    if ($sender_type === 'user') {
        $activity_column_update_sql = "last_user_activity = NOW()";
    } else { // admin
        $activity_column_update_sql = "last_admin_activity = NOW()";
        // If admin is sending and chat was 'waiting' and admin_id was null, it's now 'active' and assign this admin
        if ($chat_data['status'] === 'waiting' && $chat_data['admin_id'] === null) {
            $status_update_sql_part = ", status = 'active', admin_id = " . $admin_id_to_set;
        }
    }

    $stmt_update_activity = $conn->prepare("UPDATE live_chats SET {$activity_column_update_sql} {$status_update_sql_part} WHERE id = ?");
    if (!$stmt_update_activity) {
        throw new Exception("Prepare update activity failed: " . $conn->error);
    }
    $stmt_update_activity->bind_param("i", $chat_id);
    $stmt_update_activity->execute();
    $stmt_update_activity->close();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Message sent.', 'message_id' => $newMessageId]);

} catch (Exception $e) {
    $conn->rollback();
    error_log("Chat send message error: " . $e->getMessage() . " ChatID: {$chat_id}, SenderID: {$sender_id_str}, Type: {$sender_type}");
    echo json_encode(['success' => false, 'message' => 'Could not send message. ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')]);
}

?>
