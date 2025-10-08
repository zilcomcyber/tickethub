<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php'; // For is_logged_in, get_current_user_id

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['message'])) {
    error_log("Chat Initiate: Invalid request method or missing message.");
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    error_log("Chat Initiate: CSRF token mismatch.");
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit();
}

if (!is_logged_in()) {
    error_log("Chat Initiate: User not logged in.");
    echo json_encode(['success' => false, 'message' => 'You must be logged in to start a chat.']);
    exit();
}

$first_message = trim($_POST['message']);
if (empty($first_message)) {
    error_log("Chat Initiate: Empty first message.");
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty.']);
    exit();
}

$user_id_str = (string)get_current_user_id(); // Ensure it's a string for user_identifier consistency
$is_guest = 0; // Chat restricted to logged-in users

$conn->begin_transaction();
try {
    // Check if this user_id already has an active/waiting chat
    $stmt_check_existing = $conn->prepare("SELECT id FROM live_chats WHERE user_identifier = ? AND status IN ('waiting', 'active') AND is_guest = 0 LIMIT 1");
    if (!$stmt_check_existing) {
        throw new Exception("Database error (prepare check existing chat): " . $conn->error);
    }
    $stmt_check_existing->bind_param("s", $user_id_str);
    $stmt_check_existing->execute();
    $existing_chat_result = $stmt_check_existing->get_result();
    if ($existing_chat_data = $existing_chat_result->fetch_assoc()) {
        $stmt_check_existing->close();
        error_log("Chat Initiate: Existing chat session (ID: {$existing_chat_data['id']}) found for user {$user_id_str}.");
        echo json_encode(['success' => true, 'chat_id' => $existing_chat_data['id'], 'message' => 'Existing chat session found.', 'existing' => true]);
        $conn->rollback(); // No new chat created
        exit();
    }
    $stmt_check_existing->close();

    // Create the chat session
    $stmt_create_chat = $conn->prepare("INSERT INTO live_chats (user_identifier, is_guest, first_message_preview, status, last_user_activity) VALUES (?, ?, ?, 'waiting', NOW())");
    if (!$stmt_create_chat) throw new Exception("Prepare create chat failed: " . $conn->error);

    $preview_message = mb_substr($first_message, 0, 100); // Store a preview
    $stmt_create_chat->bind_param("sis", $user_id_str, $is_guest, $preview_message);
    if (!$stmt_create_chat->execute()) throw new Exception("Execute create chat failed: " . $stmt_create_chat->error);

    $chat_id = $conn->insert_id;
    $stmt_create_chat->close();

    // Store the user's first message
    $stmt_insert_message = $conn->prepare("INSERT INTO live_chat_messages (chat_id, sender_id, sender_type, message_text) VALUES (?, ?, 'user', ?)");
    if (!$stmt_insert_message) throw new Exception("Prepare insert user message failed: " . $conn->error);

    $stmt_insert_message->bind_param("iss", $chat_id, $user_id_str, $first_message);
    if (!$stmt_insert_message->execute()) throw new Exception("Execute insert user message failed: " . $stmt_insert_message->error);
    $first_message_id = $conn->insert_id;
    $stmt_insert_message->close();

    // Insert the automated reply
    $faq_page_link = BASE_URL . 'faq.php';
    $auto_reply_text = "Thank you for reaching out to " . APP_NAME . " Support! Our team is available to assist you. Please allow us a few moments to connect you with an agent. In the meantime, you might find quick answers to common questions on our FAQ page: " . $faq_page_link . ". We appreciate your patience!";
    
    $stmt_auto_reply = $conn->prepare("INSERT INTO live_chat_messages (chat_id, sender_id, sender_type, message_text) VALUES (?, '0', 'admin', ?)");
    if (!$stmt_auto_reply) throw new Exception("Prepare insert auto-reply failed: " . $conn->error);
    
    $stmt_auto_reply->bind_param("is", $chat_id, $auto_reply_text);
    if (!$stmt_auto_reply->execute()) throw new Exception("Execute insert auto-reply failed: " . $stmt_auto_reply->error);
    $stmt_auto_reply->close();

    $conn->commit();
    error_log("Chat initiated successfully: ChatID={$chat_id}, UserID={$user_id_str}, IsGuest={$is_guest}, Status=waiting. Auto-reply sent.");
    echo json_encode(['success' => true, 'chat_id' => $chat_id, 'message_id' => $first_message_id, 'message' => 'Chat initiated.']);

} catch (Exception $e) {
    $conn->rollback();
    error_log("Chat initiation error for User ID {$user_id_str}: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not start chat session. ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')]);
}

// $conn->close(); // Connection might be needed by other AJAX calls
?>
