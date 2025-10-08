<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['chat_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    exit();
}

if (!is_logged_in() || get_user_role() !== 'ADMIN') {
    echo json_encode(['success' => false, 'message' => 'Admin not authorized.']);
    exit();
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit();
}

$chat_id_to_pickup = (int)$_POST['chat_id'];
$admin_id = get_current_user_id(); // ID of the admin picking up the chat

if ($chat_id_to_pickup <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid chat ID.']);
    exit();
}

$conn->begin_transaction();
try {
    // Check if chat is still waiting (and from a logged-in user) and not taken by another admin
    // Use FOR UPDATE to lock the row and prevent race conditions
    $stmt_check = $conn->prepare("SELECT id, status, user_identifier FROM live_chats WHERE id = ? AND status = 'waiting' AND is_guest = 0 AND admin_id IS NULL FOR UPDATE");
    if (!$stmt_check) {
        throw new Exception("Prepare check chat status failed: " . $conn->error);
    }
    $stmt_check->bind_param("i", $chat_id_to_pickup);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $chat_to_pickup_data = $result_check->fetch_assoc();
    $stmt_check->close();

    if (!$chat_to_pickup_data) {
        throw new Exception("Chat not found, is no longer waiting, or already picked up by another admin.");
    }

    // Assign admin and change status to active
    $stmt_pickup = $conn->prepare("UPDATE live_chats SET admin_id = ?, status = 'active', last_admin_activity = NOW() WHERE id = ? AND status = 'waiting' AND admin_id IS NULL");
    if (!$stmt_pickup) {
        throw new Exception("Prepare pickup chat failed: " . $conn->error);
    }
    
    $stmt_pickup->bind_param("ii", $admin_id, $chat_id_to_pickup);
    if (!$stmt_pickup->execute()) {
        throw new Exception("Execute pickup chat failed: " . $stmt_pickup->error);
    }

    if ($stmt_pickup->affected_rows === 0) {
        // Should not happen if FOR UPDATE worked correctly, but as a safeguard
        throw new Exception("Failed to update chat status. It might have been picked up concurrently by another admin.");
    }
    $stmt_pickup->close();
    
    // Get user's email for display on admin dashboard
    $user_display_identifier = 'User ' . $chat_to_pickup_data['user_identifier']; // Fallback
    $stmt_user_email = $conn->prepare("SELECT email FROM users WHERE id = ?");
    if($stmt_user_email){
        $stmt_user_email->bind_param("s", $chat_to_pickup_data['user_identifier']); // user_identifier is user_id as string
        $stmt_user_email->execute();
        $user_email_res = $stmt_user_email->get_result()->fetch_assoc();
        if($user_email_res && !empty($user_email_res['email'])){
            $user_display_identifier = $user_email_res['email'];
        }
        $stmt_user_email->close();
    }


    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Chat picked up successfully.', 'user_identifier_display' => $user_display_identifier]);

} catch (Exception $e) {
    $conn->rollback();
    error_log("Admin pickup chat error: " . $e->getMessage() . " ChatID: {$chat_id_to_pickup}, AdminID: {$admin_id}");
    echo json_encode(['success' => false, 'message' => 'Could not pick up chat. ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')]);
}

// $conn->close();
?>
