<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$redirect_url = BASE_URL . 'tickets.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_purchase'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Invalid request (CSRF token mismatch). Please try again.";
        header('Location: ' . $redirect_url);
        exit();
    }

    $user_id = get_current_user_id();
    $ticket_level_id = trim($_POST['ticket_level_id'] ?? '');
    $amount_paid_input = trim($_POST['amount_paid'] ?? ''); // This is the plan price
    $payment_method = trim($_POST['payment_method'] ?? 'mpesa_direct');
    $mpesa_transaction_code_input_raw = trim($_POST['mpesa_transaction_code'] ?? '');
    $purchased_ticket_id = null;

    if (empty($ticket_level_id) || !is_numeric($ticket_level_id) || !is_numeric($amount_paid_input) || floatval($amount_paid_input) <= 0) {
        $_SESSION['error_message'] = "Invalid plan information or amount (" . htmlspecialchars($amount_paid_input, ENT_QUOTES, 'UTF-8') . ").";
        error_log("[PURCHASE_ACTION] Validation Failed (Initial empty/numeric): User {$user_id}, PlanID {$ticket_level_id}, Amount '{$amount_paid_input}'");
        header('Location: ' . $redirect_url);
        exit();
    }
    
    $plan_price = floatval($amount_paid_input);
    $mpesa_or_wallet_ref_code = '';

    $ticket_level_name = "Unknown Plan";
    $db_plan_price = 0.00;
    $plan_daily_profit_percentage = 0.00; // Default, will be overwritten by fetched plan data

    $stmt_get_level = $conn->prepare("SELECT name, price, daily_profit_percentage FROM ticket_levels WHERE id = ? AND is_active = 1");
    if ($stmt_get_level) {
        $stmt_get_level->bind_param("i", $ticket_level_id);
        $stmt_get_level->execute();
        $result_level = $stmt_get_level->get_result();
        if ($level_data = $result_level->fetch_assoc()) {
            $ticket_level_name = $level_data['name'];
            $db_plan_price = (float)$level_data['price'];
            $plan_daily_profit_percentage = (float)$level_data['daily_profit_percentage']; // Get specific plan's profit %
        } else {
            $_SESSION['error_message'] = "The selected mining plan is not available or does not exist.";
            error_log("[PURCHASE_ACTION] Plan ID {$ticket_level_id} not found or inactive. User {$user_id}");
            $stmt_get_level->close();
            header('Location: ' . $redirect_url);
            exit();
        }
        $stmt_get_level->close();

        if (abs($plan_price - $db_plan_price) > 0.01) {
            $_SESSION['error_message'] = "The submitted amount (Ksh " . number_format($plan_price, 2) . ") does not match the plan price (Ksh " . number_format($db_plan_price, 2) . ") for '" . htmlspecialchars($ticket_level_name, ENT_QUOTES, 'UTF-8') . "'.";
            error_log("[PURCHASE_ACTION] Price Mismatch: User {$user_id}, PlanID {$ticket_level_id}, Submitted {$plan_price}, DB {$db_plan_price}");
            header('Location: ' . $redirect_url);
            exit();
        }
    } else {
        error_log("[PURCHASE_ACTION] DB Error (Prepare get plan details): " . $conn->error . ". User {$user_id}, PlanID {$ticket_level_id}");
        $_SESSION['error_message'] = "Could not verify plan details. Please try again or contact support.";
        header('Location: ' . $redirect_url);
        exit();
    }
    
    try {
        $purchase_date_obj = new DateTime();
        $purchase_date = $purchase_date_obj->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Internal error creating purchase record date.";
        header('Location: ' . $redirect_url);
        exit();
    }

    $num_days_to_add = defined('RENTAL_DURATION_DAYS') ? (int)RENTAL_DURATION_DAYS : 20;
    $coin_reward_end_date = null;
    if ($num_days_to_add > 0) {
        try {
            $coin_reward_end_date_obj = clone $purchase_date_obj;
            $coin_reward_end_date_obj->modify("+" . $num_days_to_add . " days");
            $coin_reward_end_date = $coin_reward_end_date_obj->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            error_log("Error calculating coin_reward_end_date: " . $e->getMessage());
            $_SESSION['error_message'] = "Internal error calculating rental end date.";
            header('Location: ' . $redirect_url);
            exit();
        }
    }
    $total_coin_days_val = $num_days_to_add;
    $confirmed_at_value = null; 
    $is_active_for_coins = 0; // Initially not active for coins

    $conn->begin_transaction();
    try {
        $purchase_status = 'awaiting'; 
        $transaction_type = '';
        $transaction_status = 'awaiting';
        $transaction_notes = '';

        if ($payment_method === 'mpesa_direct') {
            // Direct M-Pesa payments are handled by initiate_mpesa_payment.php
            // This shouldn't be reached for direct payments
            throw new Exception("Direct M-Pesa payments should be processed through the API endpoint.");
        } elseif ($payment_method === 'mpesa_manual') {
            // Manual M-Pesa payment with transaction code
            $manual_mpesa_code = trim($_POST['manual_mpesa_code'] ?? '');
            
            if (empty($manual_mpesa_code) || !preg_match('/^[A-Z0-9]{10,15}$/', $manual_mpesa_code)) {
                throw new Exception("Please provide a valid M-Pesa transaction code (10-15 characters, uppercase).");
            }
            
            // Check if this transaction code has already been used
            $stmt_check_code = $conn->prepare("SELECT id FROM purchased_tickets WHERE mpesa_transaction_code = ? AND status IN ('confirmed', 'awaiting')");
            if (!$stmt_check_code) throw new Exception("DB Error (prepare code check): " . $conn->error);
            $stmt_check_code->bind_param("s", $manual_mpesa_code);
            $stmt_check_code->execute();
            if ($stmt_check_code->get_result()->num_rows > 0) {
                $stmt_check_code->close();
                throw new Exception("This transaction code has already been used. Please use a unique transaction code.");
            }
            $stmt_check_code->close();
            
            $mpesa_or_wallet_ref_code = $manual_mpesa_code;
            $purchase_status = 'awaiting'; // Manual payments need admin confirmation
        } elseif ($payment_method === 'wallet') {
            $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            $random_string = '';
            for ($i = 0; $i < 7; $i++) {
                $random_string .= $characters[rand(0, strlen($characters) - 1)];
            }
            $mpesa_or_wallet_ref_code = 'WLT' . $random_string;
            
            // Calculate net available balance for this purchase
            $stmt_user_balances = $conn->prepare("SELECT commission_balance, coin_balance FROM users WHERE id = ? FOR UPDATE");
            if (!$stmt_user_balances) throw new Exception("DB Error (prepare user balance check for wallet purchase): " . $conn->error);
            $stmt_user_balances->bind_param("i", $user_id);
            $stmt_user_balances->execute();
            $balances = $stmt_user_balances->get_result()->fetch_assoc();
            $stmt_user_balances->close();

            if (!$balances) throw new Exception("User not found for wallet balance check.");

            $current_commission_balance = (float)$balances['commission_balance'];
            $current_coin_balance = (float)$balances['coin_balance'];
            
            $stmt_sum_pending_wallet = $conn->prepare("SELECT SUM(amount_paid) as total FROM purchased_tickets WHERE user_id = ? AND status = 'awaiting' AND mpesa_transaction_code LIKE 'WLT%'");
            if (!$stmt_sum_pending_wallet) throw new Exception("DB Error (prepare sum pending wallet): " . $conn->error);
            $stmt_sum_pending_wallet->bind_param("i", $user_id);
            $stmt_sum_pending_wallet->execute();
            $sum_pending_wallet_res = $stmt_sum_pending_wallet->get_result()->fetch_assoc();
            $stmt_sum_pending_wallet->close();
            $sum_other_awaiting_wallet_purchases = (float)($sum_pending_wallet_res['total'] ?? 0);

            $stmt_sum_pending_wd = $conn->prepare("SELECT SUM(total_amount) as total FROM withdrawal_requests WHERE user_id = ? AND status IN ('pending', 'approved')");
             if (!$stmt_sum_pending_wd) throw new Exception("DB Error (prepare sum pending withdrawals): " . $conn->error);
            $stmt_sum_pending_wd->bind_param("i", $user_id);
            $stmt_sum_pending_wd->execute();
            $sum_pending_wd_res = $stmt_sum_pending_wd->get_result()->fetch_assoc();
            $stmt_sum_pending_wd->close();
            $sum_pending_approved_withdrawals = (float)($sum_pending_wd_res['total'] ?? 0);

            $gross_wallet_balance = $current_commission_balance + $current_coin_balance;
            $total_commitments = $sum_other_awaiting_wallet_purchases + $sum_pending_approved_withdrawals;
            $net_available_wallet_balance = $gross_wallet_balance - $total_commitments;

            if ($net_available_wallet_balance < $plan_price) {
                throw new Exception("Insufficient net wallet balance (Available for new request: Ksh " . number_format($net_available_wallet_balance, 2) . ", Required: Ksh " . number_format($plan_price, 2) . "). This considers other pending wallet purchases and withdrawals.");
            }
            
            $transaction_type = 'purchase_wallet_request'; 
            $transaction_notes = "Wallet Purchase Request. Ref: " . $mpesa_or_wallet_ref_code;
            // Status remains 'awaiting', balance deduction happens upon admin confirmation.
        } else {
            throw new Exception("Invalid payment method selected.");
        }


        $sql_insert_purchase = "INSERT INTO purchased_tickets
            (user_id, ticket_level_id, ticket_level_name, purchase_date, amount_paid, daily_profit_percentage_at_purchase, mpesa_transaction_code, status, is_active_for_coins, coin_reward_end_date, total_coin_days, confirmed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_purchase = $conn->prepare($sql_insert_purchase);
        if (!$stmt_purchase) throw new Exception("Database error (Prepare purchased_tickets insert): " . $conn->error);
        
        // Corrected bind_param types: user_id(i), ticket_level_id(i), ticket_level_name(s), purchase_date(s), amount_paid(d), daily_profit_percentage(d), mpesa_code(s), status(s), is_active_for_coins(i), coin_reward_end_date(s), total_coin_days(i), confirmed_at(s)
        $stmt_purchase->bind_param("iissddssisis", 
            $user_id, $ticket_level_id, $ticket_level_name, $purchase_date, $plan_price, $plan_daily_profit_percentage,
            $mpesa_or_wallet_ref_code, $purchase_status, $is_active_for_coins, 
            $coin_reward_end_date, $total_coin_days_val, $confirmed_at_value
        );

        if (!$stmt_purchase->execute()) {
            $errno = $conn->errno; $error_msg = $stmt_purchase->error; // Changed $error to $error_msg
            if ($errno == 1062 && $payment_method === 'mpesa') { // Check if it's a duplicate entry for an M-Pesa code
                throw new Exception("Database error during final save: This M-Pesa code '" . htmlspecialchars($mpesa_or_wallet_ref_code, ENT_QUOTES, 'UTF-8') . "' was flagged as a duplicate during the insert operation. This can happen if the code was submitted by another process simultaneously or if there's a database inconsistency. Please double-check the code or contact support if you believe this is an error.");
            } else {
                throw new Exception("Database error (Execute rental record insert): " . $error_msg);
            }
        }
        $purchased_ticket_id = $stmt_purchase->insert_id;
        $stmt_purchase->close();

        $transaction_description = "Mining Plan Rental Request: " . htmlspecialchars($ticket_level_name, ENT_QUOTES, 'UTF-8') . " (Ref: " . htmlspecialchars($mpesa_or_wallet_ref_code, ENT_QUOTES, 'UTF-8') . ")";
        
        $sql_trans = "INSERT INTO transactions (user_id, type, amount, date, description, status, related_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_transaction = $conn->prepare($sql_trans);
        if (!$stmt_transaction) throw new Exception("Failed to prepare transaction log entry for purchase ID {$purchased_ticket_id}. DB Error: " . $conn->error);
        
        $stmt_transaction->bind_param("isdssiss", $user_id, $transaction_type, $plan_price, $purchase_date, $transaction_description, $transaction_status, $purchased_ticket_id, $transaction_notes);

        if (!$stmt_transaction->execute()) {
            throw new Exception("Failed to log transaction details for purchase ID {$purchased_ticket_id}. DB Error: " . $stmt_transaction->error);
        }
        $stmt_transaction->close();

        $conn->commit();
        if ($payment_method === 'wallet') {
            $_SESSION['success_message'] = "Successfully requested rental of '" . htmlspecialchars($ticket_level_name, ENT_QUOTES, 'UTF-8') . "' using your wallet balance (Purchase ID: #{$purchased_ticket_id}). Your Wallet Reference Code is: " . htmlspecialchars($mpesa_or_wallet_ref_code, ENT_QUOTES, 'UTF-8') . ". Please note this code for your records. Your plan will be activated upon admin confirmation.";
        } else { 
            $_SESSION['success_message'] = "Your rental request for '" . htmlspecialchars($ticket_level_name, ENT_QUOTES, 'UTF-8') . "' with M-Pesa code " . htmlspecialchars($mpesa_or_wallet_ref_code, ENT_QUOTES, 'UTF-8') . " has been submitted (Purchase ID: #{$purchased_ticket_id}). It will be activated upon payment confirmation.";
        }
        error_log("[PURCHASE_ACTION] SUCCESS: User {$user_id} requested plan {$ticket_level_name} (ID: {$ticket_level_id}). Price: {$plan_price}. Method: {$payment_method}. Ref: {$mpesa_or_wallet_ref_code}. PurchasedTicketID: {$purchased_ticket_id}. CoinEndDate: {$coin_reward_end_date}");


    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = "An error occurred while processing your rental request: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        error_log("[PURCHASE_ACTION] FAILED & ROLLED BACK for User {$user_id}: " . $e->getMessage());
    }

    header('Location: ' . $redirect_url);
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request.";
    header('Location: ' . $redirect_url);
    exit();
}
?>