<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php'; // For user/admin identification

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['chat_id'], $_GET['last_message_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    exit();
}

$chat_id = (int)$_GET['chat_id'];
$last_message_id_received = (int)$_GET['last_message_id']; // Client sends 0 to get all messages

if ($chat_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid chat ID.']);
    exit();
}

$current_user_id_str = ''; // User's ID as string
$is_current_user_admin = false;

if (is_logged_in()) {
    $current_user_id_str = (string)get_current_user_id();
    if (get_user_role() === 'ADMIN') {
        $is_current_user_admin = true;
    }
} else {
    // Chat is restricted to logged-in users
    echo json_encode(['success' => false, 'message' => 'Authentication required to fetch messages.']);
    exit();
}

try {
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
        echo json_encode(['success' => false, 'chat_closed' => true, 'message' => 'Chat session not found or has been closed.']);
        exit();
    }

    // Authorization check
    $is_participant = false;
    if ($is_current_user_admin) {
        if (($chat_data['admin_id'] !== null && (string)$chat_data['admin_id'] === $current_user_id_str) || $chat_data['status'] === 'waiting') {
            $is_participant = true;
        }
    } elseif ($chat_data['user_identifier'] === $current_user_id_str) {
        $is_participant = true;
    }

    if (!$is_participant) {
        // Fallback check if current user has sent any message in this chat (e.g. admin system message)
        $stmt_check_sender = $conn->prepare("SELECT COUNT(*) as c FROM live_chat_messages WHERE chat_id = ? AND sender_id = ?");
        if($stmt_check_sender){
            $stmt_check_sender->bind_param("is", $chat_id, $current_user_id_str);
            $stmt_check_sender->execute();
            $sender_count_res = $stmt_check_sender->get_result()->fetch_assoc();
            if($sender_count_res && $sender_count_res['c'] > 0){
                $is_participant = true;
            }
            $stmt_check_sender->close();
        }
        if(!$is_participant){
            error_log("Unauthorized attempt to fetch messages. ChatID: {$chat_id}, CurrentUserID: {$current_user_id_str}, ChatUserID: {$chat_data['user_identifier']}, ChatAdminID: {$chat_data['admin_id']}");
            echo json_encode(['success' => false, 'message' => 'Unauthorized to fetch messages for this chat.']);
            exit();
        }
    }


    if (in_array($chat_data['status'], ['closed_by_user', 'closed_by_admin', 'closed_by_timeout'])) {
         echo json_encode(['success' => false, 'chat_closed' => true, 'message' => 'Chat session is closed.']);
         exit();
    }

    $messages = [];
    // Fetch messages newer than last_message_id_received
    // sender_id in live_chat_messages is VARCHAR, stores user_id as string for both user and admin.
    $sql_get_messages = "
        SELECT
            m.id, m.sender_id, m.sender_type, m.message_text, m.timestamp,
            IF(m.sender_type = 'admin',
               (SELECT u_admin.email FROM users u_admin WHERE u_admin.id = CAST(m.sender_id AS UNSIGNED) AND u_admin.role = 'ADMIN'),
               (SELECT u_user.email FROM users u_user WHERE u_user.id = CAST(m.sender_id AS UNSIGNED))
            ) as sender_display_name_raw -- Raw display name (email)
        FROM live_chat_messages m
        WHERE m.chat_id = ? AND m.id > ?
        ORDER BY m.timestamp ASC, m.id ASC
    ";
    $stmt_messages = $conn->prepare($sql_get_messages);
    if (!$stmt_messages) {
        throw new Exception("Prepare get messages failed: " . $conn->error);
    }

    $stmt_messages->bind_param("ii", $chat_id, $last_message_id_received);
    $stmt_messages->execute();
    $result_messages = $stmt_messages->get_result();

    while ($row = $result_messages->fetch_assoc()) {
        // Pass raw email as sender_display_name; JS will handle "Sumo" or "You"
        $row['sender_display_name'] = $row['sender_display_name_raw'];
        $messages[] = $row;
    }
    $stmt_messages->close();

    echo json_encode(['success' => true, 'messages' => $messages]);

} catch (Exception $e) {
    error_log("Chat get messages error: " . $e->getMessage() . " ChatID: {$chat_id}");
    echo json_encode(['success' => false, 'message' => 'Could not fetch messages. ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')]);
}

// $conn->close();
?>
