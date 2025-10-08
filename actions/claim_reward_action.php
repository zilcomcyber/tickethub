<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['purchased_ticket_id'])) {
    $user_id = get_current_user_id();
    $purchased_ticket_id = trim($_POST['purchased_ticket_id']);

    // Server-side check for weekday
    $current_day_of_week = date('N'); // 1 (Monday) to 7 (Sunday)
    if ($current_day_of_week >= 6) { // 6 is Saturday, 7 is Sunday
        $_SESSION['error_message'] = "Profits can only be claimed on weekdays (Monday - Friday).";
        header('Location: ' . BASE_URL . 'rewards.php');
        exit();
    }

    if (empty($purchased_ticket_id) || !is_numeric($purchased_ticket_id)) {
        $_SESSION['error_message'] = "Invalid rental ID for claim.";
        header('Location: ' . BASE_URL . 'rewards.php');
        exit();
    }

    $conn->begin_transaction();
    try {
        // Fetch daily_profit_percentage_at_purchase along with other details
        $stmt_rental = $conn->prepare("
            SELECT amount_paid, daily_profit_percentage_at_purchase, days_coins_claimed, total_coin_days, ticket_level_name, last_claim_date, status
            FROM purchased_tickets
            WHERE id = ? AND user_id = ? AND status = 'active' AND is_active_for_coins = 1 AND coin_reward_end_date > NOW() AND days_coins_claimed < total_coin_days
            FOR UPDATE
        ");
        if (!$stmt_rental) throw new Exception("Prepare rental details fetch failed: " . $conn->error);
        $stmt_rental->bind_param("ii", $purchased_ticket_id, $user_id);
        $stmt_rental->execute();
        $result_rental = $stmt_rental->get_result();

        if ($rental = $result_rental->fetch_assoc()) {
            $rental_fee = (float)$rental['amount_paid'];
            $plan_profit_percentage = (float)$rental['daily_profit_percentage_at_purchase']; // Use stored percentage
            $days_profit_claimed_before = (int)$rental['days_coins_claimed'];
            $total_rental_days = (int)$rental['total_coin_days'];
            $plan_name = $rental['ticket_level_name'];
            $last_claim_date_db = $rental['last_claim_date'];
            $current_rental_status = $rental['status'];
            $stmt_rental->close();

            $current_date_str = date('Y-m-d');
            if ($last_claim_date_db) {
                $last_claim_date_str = date('Y-m-d', strtotime($last_claim_date_db));
                if ($last_claim_date_str === $current_date_str) {
                    throw new Exception("You have already claimed the profit for plan '" . htmlspecialchars($plan_name) . "' today.");
                }
            }

            if ($plan_profit_percentage <= 0) {
                throw new Exception("Profit percentage for this plan is not set correctly. Cannot claim.");
            }

            $claimable_amount_ksh = $rental_fee * $plan_profit_percentage;
            $days_profit_claimed_after = $days_profit_claimed_before + 1;
            $new_rental_status = $current_rental_status;

            if ($days_profit_claimed_after >= $total_rental_days) {
                $new_rental_status = 'expired';
            }

            $stmt_update_rental = $conn->prepare("UPDATE purchased_tickets SET days_coins_claimed = days_coins_claimed + 1, last_claim_date = NOW(), status = ? WHERE id = ? AND user_id = ?");
            if (!$stmt_update_rental) throw new Exception("Prepare update rental record failed: " . $conn->error);
            $stmt_update_rental->bind_param("sii", $new_rental_status, $purchased_ticket_id, $user_id);
            if (!$stmt_update_rental->execute() || $stmt_update_rental->affected_rows === 0) {
                 throw new Exception("Failed to update the rental record for claiming. Please try again.");
            }
            $stmt_update_rental->close();

            $stmt_update_user = $conn->prepare("UPDATE users SET coin_balance = coin_balance + ? WHERE id = ?");
            if (!$stmt_update_user) throw new Exception("Prepare update user profit balance failed: " . $conn->error);
            $stmt_update_user->bind_param("di", $claimable_amount_ksh, $user_id);
            if (!$stmt_update_user->execute() || $stmt_update_user->affected_rows === 0) {
                 throw new Exception("Failed to update user profit balance. User not found?");
            }
            $stmt_update_user->close();

            $transaction_date = date('Y-m-d H:i:s');
            $transaction_description = "Daily mining profit claim for " . $plan_name . " (Rental ID: #" . $purchased_ticket_id . ")";
            $transaction_type = 'coin_reward_claimed';
            $transaction_status = 'completed';
            $stmt_transaction = $conn->prepare("INSERT INTO transactions (user_id, type, amount, date, description, status, related_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt_transaction) throw new Exception("Prepare transaction record failed: " . $conn->error);
            $stmt_transaction->bind_param("isdsssi", $user_id, $transaction_type, $claimable_amount_ksh, $transaction_date, $transaction_description, $transaction_status, $purchased_ticket_id);
            if (!$stmt_transaction->execute()) throw new Exception("Execute transaction record failed: " . $stmt_transaction->error);
            $stmt_transaction->close();

            $conn->commit();
            $_SESSION['success_message'] = "Successfully claimed Ksh " . number_format($claimable_amount_ksh, 2) . " profit for your " . htmlspecialchars($plan_name) . " plan!";
            if ($new_rental_status === 'expired') {
                 $_SESSION['success_message'] .= " This plan has now expired as all profits have been claimed.";
            }
        } else {
            if(isset($stmt_rental) && $stmt_rental instanceof mysqli_stmt) $stmt_rental->close();
            $_SESSION['error_message'] = "Could not claim profit. Plan not eligible, already claimed today, or all profits claimed.";
            $conn->rollback();
        }
    } catch (Exception $e) {
        $conn->rollback();
        if (strpos($e->getMessage(), "already claimed") !== false) {
            $_SESSION['error_message'] = $e->getMessage();
        } else {
            $_SESSION['error_message'] = "An error occurred while claiming your profit: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }

    $conn->close();
    header('Location: ' . BASE_URL . 'rewards.php');
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request method for claiming profit.";
    header('Location: ' . BASE_URL . 'rewards.php');
    exit();
}
?>
    
