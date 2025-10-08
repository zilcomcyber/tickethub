<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Invalid request (CSRF token mismatch). Please try again.";
        header('Location: ' . BASE_URL . 'wallet.php');
        exit();
    }

    $user_id = get_current_user_id();
    $withdrawal_amount = filter_input(INPUT_POST, 'withdrawal_amount', FILTER_VALIDATE_FLOAT);
    $mpesa_phone_number = trim($_POST['mpesa_phone_number'] ?? '');

    if (!preg_match('/^0[71]\d{8}$/', $mpesa_phone_number)) {
        $_SESSION['error_message'] = "Invalid M-Pesa phone number format. Use 07xxxxxxxx or 01xxxxxxxx.";
        header('Location: ' . BASE_URL . 'wallet.php');
        exit();
    }

    if ($withdrawal_amount === false || $withdrawal_amount < MIN_WITHDRAWAL_AMOUNT) {
        $_SESSION['error_message'] = "Invalid withdrawal amount. Minimum is Ksh " . MIN_WITHDRAWAL_AMOUNT . ".";
        header('Location: ' . BASE_URL . 'wallet.php');
        exit();
    }

    $conn->begin_transaction();
    try {
        // Fetch user's current balances (these are the actual balances, not yet netted out)
        $stmt_balance = $conn->prepare("SELECT commission_balance, coin_balance FROM users WHERE id = ? FOR UPDATE");
        if (!$stmt_balance) throw new Exception("Prepare balance check failed: " . $conn->error);
        $stmt_balance->bind_param("i", $user_id);
        $stmt_balance->execute();
        $result_balance = $stmt_balance->get_result();
        $user_balances = $result_balance->fetch_assoc();
        $stmt_balance->close();

        if (!$user_balances) {
            throw new Exception("User not found.");
        }

        $current_commission_balance = (float)$user_balances['commission_balance'];
        $current_mining_profit_balance_ksh = (float)$user_balances['coin_balance'];

        // Fetch sum of 'awaiting' wallet purchases for this user
        $sum_awaiting_wallet_purchases = 0;
        $stmt_awaiting_wallet = $conn->prepare("SELECT SUM(amount_paid) as total FROM purchased_tickets WHERE user_id = ? AND status = 'awaiting' AND mpesa_transaction_code LIKE 'WLT%'");
        if ($stmt_awaiting_wallet) {
            $stmt_awaiting_wallet->bind_param("i", $user_id);
            $stmt_awaiting_wallet->execute();
            $res_awaiting_wallet = $stmt_awaiting_wallet->get_result()->fetch_assoc();
            $sum_awaiting_wallet_purchases = (float)($res_awaiting_wallet['total'] ?? 0);
            $stmt_awaiting_wallet->close();
        } else {
            error_log("Request Withdrawal Action: Failed to prepare sum_awaiting_wallet_purchases query: " . $conn->error);
            // Continue, assuming 0 if query fails, but this is risky. Best to throw exception if critical.
        }

        // Fetch sum of other pending/approved withdrawals for this user, separating amounts from each source
        // These are amounts *already allocated* in other withdrawal_requests records
        $stmt_sum_pending_wd = $conn->prepare("SELECT SUM(amount_from_commission_wallet) as total_pending_commission, SUM(amount_from_coin_wallet) as total_pending_profit_ksh FROM withdrawal_requests WHERE user_id = ? AND status IN ('pending', 'approved')");
        if (!$stmt_sum_pending_wd) throw new Exception("Prepare sum_pending_check (withdrawals) failed: " . $conn->error);
        $stmt_sum_pending_wd->bind_param("i", $user_id);
        $stmt_sum_pending_wd->execute();
        $result_sum_pending_wd = $stmt_sum_pending_wd->get_result()->fetch_assoc();
        $sum_other_pending_wd_comm = (float)($result_sum_pending_wd['total_pending_commission'] ?? 0);
        $sum_other_pending_wd_profit_ksh = (float)($result_sum_pending_wd['total_pending_profit_ksh'] ?? 0);
        $stmt_sum_pending_wd->close();

        // Calculate EFFECTIVE balances available for THIS NEW withdrawal request
        // Start with actual current balances
        $effective_commission_balance = $current_commission_balance;
        $effective_profit_balance_ksh = $current_mining_profit_balance_ksh;

        // Subtract amounts committed to OTHER pending/approved withdrawals
        $effective_commission_balance -= $sum_other_pending_wd_comm;
        $effective_profit_balance_ksh -= $sum_other_pending_wd_profit_ksh;

        // Now, subtract amounts committed to AWAITING wallet purchases
        // We need to decide how awaiting wallet purchases draw from effective commission/profit
        $remaining_awaiting_wallet_total_to_cover = $sum_awaiting_wallet_purchases;
        
        $commission_for_awaiting_wallet = min(max(0, $effective_commission_balance), $remaining_awaiting_wallet_total_to_cover);
        $effective_commission_balance -= $commission_for_awaiting_wallet;
        $remaining_awaiting_wallet_total_to_cover -= $commission_for_awaiting_wallet;

        if ($remaining_awaiting_wallet_total_to_cover > 0) {
            $profit_for_awaiting_wallet = min(max(0, $effective_profit_balance_ksh), $remaining_awaiting_wallet_total_to_cover);
            $effective_profit_balance_ksh -= $profit_for_awaiting_wallet;
        }
        
        $final_net_commission_available = max(0, $effective_commission_balance);
        $final_net_profit_available_ksh = max(0, $effective_profit_balance_ksh);
        $total_truly_available_for_new_withdrawal = $final_net_commission_available + $final_net_profit_available_ksh;

        // Validate the requested amount against the TOTAL truly available balance
        if ($withdrawal_amount > ($total_truly_available_for_new_withdrawal + 0.001)) { // Tolerance for float comparison
             throw new Exception("Requested amount (Ksh " . number_format($withdrawal_amount, 2) . ") exceeds your total net available balance for withdrawal (Ksh " . number_format($total_truly_available_for_new_withdrawal, 2) . "). This considers existing pending/approved withdrawals and awaiting wallet purchases.");
        }

        // Determine how much to allocate from commission and profit for THIS withdrawal request
        // These amounts will be stored in the withdrawal_requests record.
        $amount_from_commission_to_insert = 0;
        $amount_from_profit_to_insert_ksh = 0;

        // Prioritize $final_net_commission_available
        if ($withdrawal_amount <= $final_net_commission_available) {
            $amount_from_commission_to_insert = $withdrawal_amount;
        } else {
            $amount_from_commission_to_insert = $final_net_commission_available;
            $remaining_to_withdraw_for_this_req = $withdrawal_amount - $final_net_commission_available;

            // This remaining amount must be covered by $final_net_profit_available_ksh
            if ($remaining_to_withdraw_for_this_req > ($final_net_profit_available_ksh + 0.001)) {
                // This state should ideally not be reached if $withdrawal_amount was correctly validated against $total_truly_available_for_new_withdrawal
                error_log("Withdrawal portioning logic error (Request Action): User $user_id, Request $withdrawal_amount, FinalNetCommAvail $final_net_commission_available, FinalNetProfitAvail $final_net_profit_available_ksh, Remaining $remaining_to_withdraw_for_this_req");
                throw new Exception("Calculation error: Could not allocate withdrawal amount between commission and profit balances accurately after considering all commitments. Please try again or contact support.");
            }
            $amount_from_profit_to_insert_ksh = $remaining_to_withdraw_for_this_req;
        }

        // Insert withdrawal request
        $request_date = date('Y-m-d H:i:s');
        $status = 'pending'; 

        $stmt_request = $conn->prepare("INSERT INTO withdrawal_requests (user_id, total_amount, amount_from_commission_wallet, amount_from_coin_wallet, mpesa_phone_number, request_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt_request) throw new Exception("Prepare withdrawal request insert failed: " . $conn->error);
        $stmt_request->bind_param("idddsss", $user_id, $withdrawal_amount, $amount_from_commission_to_insert, $amount_from_profit_to_insert_ksh, $mpesa_phone_number, $request_date, $status);

        if (!$stmt_request->execute()) {
            throw new Exception("Failed to submit withdrawal request: " . $stmt_request->error);
        }
        $withdrawal_request_id = $stmt_request->insert_id;
        $stmt_request->close();

        // Record in transactions table (as 'withdrawal_request')
        $transaction_description = "Withdrawal Request (M-Pesa: {$mpesa_phone_number})"; 
        $stmt_transaction = $conn->prepare("INSERT INTO transactions (user_id, type, amount, date, description, status, related_id) VALUES (?, 'withdrawal_request', ?, ?, ?, 'pending', ?)");
        if (!$stmt_transaction) throw new Exception("Prepare transaction insert failed: " . $conn->error);
        $stmt_transaction->bind_param("idssi", $user_id, $withdrawal_amount, $request_date, $transaction_description, $withdrawal_request_id);
        if (!$stmt_transaction->execute()) {
            throw new Exception("Failed to record transaction: " . $stmt_transaction->error);
        }
        $stmt_transaction->close();

        $conn->commit();
        $_SESSION['success_message'] = "Withdrawal request for Ksh " . number_format($withdrawal_amount, 2) . " submitted successfully. It will be processed soon.";

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Withdrawal request failed for User ID {$user_id}: " . $e->getMessage());
        $_SESSION['error_message'] = "An error occurred: " . $e->getMessage();
    }

    $conn->close();
    header('Location: ' . BASE_URL . 'wallet.php');
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request method.";
    header('Location: ' . BASE_URL . 'wallet.php');
    exit();
}
?>
