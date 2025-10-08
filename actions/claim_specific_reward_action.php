<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_reward_id'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Invalid request (CSRF token mismatch). Please try again.";
        header('Location: ' . BASE_URL . 'rewards.php');
        exit();
    }

    $user_id = get_current_user_id();
    $user_reward_id = trim($_POST['user_reward_id']);

    if (empty($user_reward_id) || !is_numeric($user_reward_id)) {
        $_SESSION['error_message'] = "Invalid reward ID for claim.";
        header('Location: ' . BASE_URL . 'rewards.php');
        exit();
    }

    $conn->begin_transaction();
    try {
        // Fetch the specific reward details
        $stmt_reward = $conn->prepare("
            SELECT id, user_id, amount, description, status
            FROM user_rewards
            WHERE id = ? AND user_id = ? AND status = 'unclaimed'
            FOR UPDATE
        ");
        if (!$stmt_reward) throw new Exception("Prepare reward details fetch failed: " . $conn->error);
        
        $stmt_reward->bind_param("ii", $user_reward_id, $user_id);
        $stmt_reward->execute();
        $result_reward = $stmt_reward->get_result();
        $reward_data = $result_reward->fetch_assoc();
        $stmt_reward->close();

        if (!$reward_data) {
            throw new Exception("Reward not found, already claimed, or does not belong to you.");
        }

        $reward_amount = (float)$reward_data['amount'];
        $reward_description = $reward_data['description'] ?: "Admin Issued Reward";

        // Update user's coin_balance
        $stmt_update_user = $conn->prepare("UPDATE users SET coin_balance = coin_balance + ? WHERE id = ?");
        if (!$stmt_update_user) throw new Exception("Prepare update user profit balance failed: " . $conn->error);
        $stmt_update_user->bind_param("di", $reward_amount, $user_id);
        if (!$stmt_update_user->execute()) throw new Exception("Execute update user profit balance failed: " . $stmt_update_user->error);
        if ($stmt_update_user->affected_rows === 0) {
            throw new Exception("Failed to update user profit balance. User not found?");
        }
        $stmt_update_user->close();

        // Update user_rewards status to 'claimed'
        $stmt_update_reward_status = $conn->prepare("UPDATE user_rewards SET status = 'claimed', claimed_at = NOW() WHERE id = ? AND user_id = ? AND status = 'unclaimed'");
        if (!$stmt_update_reward_status) throw new Exception("Prepare update reward status failed: " . $conn->error);
        $stmt_update_reward_status->bind_param("ii", $user_reward_id, $user_id);
        if (!$stmt_update_reward_status->execute()) throw new Exception("Execute update reward status failed: " . $stmt_update_reward_status->error);
        if ($stmt_update_reward_status->affected_rows === 0) {
            throw new Exception("Failed to update reward status. It might have been claimed by another process.");
        }
        $stmt_update_reward_status->close();

        // Insert transaction record
        $transaction_date = date('Y-m-d H:i:s');
        $transaction_type = 'admin_reward_claimed'; 
        $transaction_status = 'completed';
        $transaction_description_final = "Claimed: " . htmlspecialchars($reward_description, ENT_QUOTES, 'UTF-8') . " (Reward ID: #{$user_reward_id})";

        $stmt_transaction = $conn->prepare("INSERT INTO transactions (user_id, type, amount, date, description, status, related_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt_transaction) throw new Exception("Prepare transaction record failed: " . $conn->error);
        $stmt_transaction->bind_param("isdsssi", $user_id, $transaction_type, $reward_amount, $transaction_date, $transaction_description_final, $transaction_status, $user_reward_id);
        if (!$stmt_transaction->execute()) throw new Exception("Execute transaction record failed: " . $stmt_transaction->error);
        $stmt_transaction->close();

        $conn->commit();
        $_SESSION['success_message'] = "Successfully claimed Ksh " . number_format($reward_amount, 2) . " for '" . htmlspecialchars($reward_description, ENT_QUOTES, 'UTF-8') . "'!";
        error_log("Admin Reward Claim SUCCESS: User {$user_id}, Reward ID {$user_reward_id}, Amount Ksh {$reward_amount}");

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Admin reward claim failed for User {$user_id}, Reward ID {$user_reward_id}: " . $e->getMessage());
        $_SESSION['error_message'] = "An error occurred while claiming your reward: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }

    $conn->close();
    header('Location: ' . BASE_URL . 'rewards.php');
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request method for claiming reward.";
    header('Location: ' . BASE_URL . 'rewards.php');
    exit();
}
?>
