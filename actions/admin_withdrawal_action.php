<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['action_type'])) {
    $request_id = trim($_POST['request_id']);
    $action_type = trim($_POST['action_type']);
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    $admin_user_id = get_current_user_id();

    // Preserve filters on redirect
    $redirect_url = BASE_URL . 'admin/withdrawals.php';
    $query_params = [];
    if (isset($_GET['status'])) $query_params['status'] = $_GET['status'];
    if (isset($_GET['search_term'])) $query_params['search_term'] = $_GET['search_term'];
    if (isset($_GET['page'])) $query_params['page'] = $_GET['page'];
    if (!empty($query_params)) $redirect_url .= '?' . http_build_query($query_params);


    if (empty($request_id) || !is_numeric($request_id) || !in_array($action_type, ['approve', 'reject', 'mark_paid'])) {
        $_SESSION['error_message'] = "Invalid request ID or action type.";
        header('Location: ' . $redirect_url);
        exit();
    }

    if ($action_type === 'reject' && empty($admin_notes)) {
         $_SESSION['error_message'] = "Admin notes are required for rejecting a withdrawal request.";
        header('Location: ' . $redirect_url);
        exit();
    }


    $conn->begin_transaction();
    try {
        // Fetch withdrawal request details
        // amount_from_coin_wallet stores the KSH value derived from mining profits (formerly coins)
        $stmt_check = $conn->prepare("SELECT user_id, total_amount, amount_from_commission_wallet, amount_from_coin_wallet, status FROM withdrawal_requests WHERE id = ? FOR UPDATE");
        if(!$stmt_check) throw new Exception("Prepare check withdrawal request failed: " . $conn->error);
        $stmt_check->bind_param("i", $request_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if (!($request_data = $result_check->fetch_assoc())) {
             $stmt_check->close(); // Close statement before throwing
            throw new Exception("Withdrawal request #{$request_id} not found.");
        }
        $current_status = $request_data['status'];
        $user_id_requesting = $request_data['user_id'];
        $total_amount_requested = $request_data['total_amount'];
        // These are the specific amounts determined during the withdrawal request
        $commission_to_deduct = (float)$request_data['amount_from_commission_wallet'];
        $profit_value_to_deduct_ksh = (float)$request_data['amount_from_coin_wallet']; // Value from profits

        $stmt_check->close();

        // Note: The user's 'coin_balance' directly stores the KSH value of mining profits.
        // We need to deduct the $profit_value_to_deduct_ksh from the user's 'coin_balance'.

        $new_status = '';
        $success_message = '';
        $log_note_prefix = "Admin Action (ID: {$admin_user_id}, ".date('Y-m-d H:i:s')."): ";


        if ($action_type === 'approve' && $current_status === 'pending') {
            $new_status = 'approved';
            $success_message = "Withdrawal request #{$request_id} approved. Ready for payment.";
            $final_admin_notes = $log_note_prefix . "Approved. Notes: " . $admin_notes;

            // Update status of related 'withdrawal_request' transaction in transactions table
            $stmt_update_trans_status = $conn->prepare("UPDATE transactions SET status = 'approved' WHERE related_id = ? AND type = 'withdrawal_request' AND status = 'pending'");
            if (!$stmt_update_trans_status) throw new Exception("Prepare update transaction status to approved failed: " . $conn->error);
            $stmt_update_trans_status->bind_param("i", $request_id);
            // Log warning on failure, but don't necessarily stop the main process
            if (!$stmt_update_trans_status->execute()) error_log("Warning: Execute update transaction status to approved failed for related_id {$request_id}: " . $stmt_update_trans_status->error);
            $stmt_update_trans_status->close();

        } elseif ($action_type === 'reject' && $current_status === 'pending') {
            $new_status = 'rejected';
            $success_message = "Withdrawal request #{$request_id} rejected.";
            $final_admin_notes = $log_note_prefix . "Rejected. Reason: " . $admin_notes;

            // Update status of related 'withdrawal_request' transaction in transactions table
            $stmt_update_trans_status = $conn->prepare("UPDATE transactions SET status = 'rejected', description = CONCAT(IFNULL(description, ''), ' | Rejected by Admin: {$admin_notes}') WHERE related_id = ? AND type = 'withdrawal_request' AND status = 'pending'");
            if (!$stmt_update_trans_status) throw new Exception("Prepare update transaction status to rejected failed: " . $conn->error);
            $stmt_update_trans_status->bind_param("i", $request_id);
            if (!$stmt_update_trans_status->execute()) error_log("Warning: Execute update transaction status to rejected failed for related_id {$request_id}: " . $stmt_update_trans_status->error);
            $stmt_update_trans_status->close();

             error_log("Withdrawal Rejected: Request ID {$request_id}, User ID {$user_id_requesting}, Reason: {$admin_notes}");


        } elseif ($action_type === 'mark_paid' && $current_status === 'approved') {
            $new_status = 'paid';
            $success_message = "Withdrawal request #{$request_id} marked as paid.";
            $final_admin_notes = $log_note_prefix . "Marked as Paid. Notes: " . $admin_notes;

            // Deduct the specific amounts allocated during the request from the user's balances.
            // commission_to_deduct from commission_balance
            // profit_value_to_deduct_ksh from coin_balance
            $stmt_user_balance = $conn->prepare("UPDATE users SET commission_balance = commission_balance - ?, coin_balance = coin_balance - ? WHERE id = ? AND commission_balance >= ? AND coin_balance >= ?");
            if(!$stmt_user_balance) throw new Exception("Prepare user balance update failed: " . $conn->error);
            // Bind the exact amounts to deduct
            $stmt_user_balance->bind_param("ddidd", $commission_to_deduct, $profit_value_to_deduct_ksh, $user_id_requesting, $commission_to_deduct, $profit_value_to_deduct_ksh);
            if(!$stmt_user_balance->execute()) throw new Exception("Execute user balance update failed: " . $stmt_user_balance->error);
            if($stmt_user_balance->affected_rows === 0) {
                // Check current balances again to provide a more specific error
                 $stmt_recheck = $conn->prepare("SELECT commission_balance, coin_balance FROM users WHERE id = ?");
                 $current_comm = 'N/A';
                 $current_profit = 'N/A';
                 if($stmt_recheck){
                      $stmt_recheck->bind_param("i", $user_id_requesting);
                      $stmt_recheck->execute();
                      $recheck_result = $stmt_recheck->get_result()->fetch_assoc();
                       if($recheck_result){
                           $current_comm = $recheck_result['commission_balance'];
                           $current_profit = $recheck_result['coin_balance'];
                       }
                      $stmt_recheck->close();
                 }
                 // Report the amounts that *should* have been deducted
                throw new Exception("Failed to update user balances for request #{$request_id}. Insufficient balance or amounts mismatch. Current Balances - Comm: {$current_comm}, Profit: {$current_profit}. Required Deduction - Comm: {$commission_to_deduct}, Profit: {$profit_value_to_deduct_ksh}.");
            }
            $stmt_user_balance->close();

            // Update original 'withdrawal_request' transaction to 'paid'
            $stmt_update_orig_trans = $conn->prepare("UPDATE transactions SET status = 'paid' WHERE related_id = ? AND type = 'withdrawal_request' AND status = 'approved'");
            if (!$stmt_update_orig_trans) throw new Exception("Prepare update original transaction to paid failed: " . $conn->error);
            $stmt_update_orig_trans->bind_param("i", $request_id);
            if (!$stmt_update_orig_trans->execute()) error_log("Warning: Execute update original transaction to paid failed for related_id {$request_id}: " . $stmt_update_orig_trans->error);
            $stmt_update_orig_trans->close();


            // Record a NEW transaction of type 'withdrawal_paid' for financial tracking on admin dashboard
            // This transaction stores the total KSH amount that was paid out.
             $transaction_date = date('Y-m-d H:i:s');
             $transaction_description_paid = "Withdrawal Confirmed & Paid (Request ID: {$request_id}). Admin Notes: " . $admin_notes;
             $stmt_paid_transaction = $conn->prepare("INSERT INTO transactions (user_id, type, amount, date, description, status, related_id) VALUES (?, 'withdrawal_paid', ?, ?, ?, 'paid', ?)");
             if (!$stmt_paid_transaction) throw new Exception("Prepare 'withdrawal_paid' transaction insert failed: " . $conn->error);
             // Amount is $total_amount_requested (this is the KSH value paid out)
             $stmt_paid_transaction->bind_param("idssi", $user_id_requesting, $total_amount_requested, $transaction_date, $transaction_description_paid, $request_id);
             if (!$stmt_paid_transaction->execute()) throw new Exception("Execute 'withdrawal_paid' transaction insert failed: " . $stmt_paid_transaction->error);
             $stmt_paid_transaction->close();

             error_log("Withdrawal Paid: Request ID {$request_id}, User ID {$user_id_requesting}, Amount Ksh {$total_amount_requested} (Comm Deducted: {$commission_to_deduct}, Profit Value Deducted: {$profit_value_to_deduct_ksh})");

        } else {
            throw new Exception("Action '{$action_type}' cannot be performed on request #{$request_id} with status '{$current_status}'.");
        }

        // Update withdrawal_requests table status and admin notes
        $stmt_update_wr = $conn->prepare("UPDATE withdrawal_requests SET status = ?, admin_notes = CONCAT(IFNULL(admin_notes, ''), IF(admin_notes IS NULL OR admin_notes = '', '', '\n'), ?), processed_by_admin_id = ?, processed_at = NOW() WHERE id = ? AND status = ?"); // Added status check
        if(!$stmt_update_wr) throw new Exception("Prepare update withdrawal_requests failed: " . $conn->error);
        $stmt_update_wr->bind_param("ssiis", $new_status, $final_admin_notes, $admin_user_id, $request_id, $current_status); // Bind current_status for safety
        if(!$stmt_update_wr->execute()) throw new Exception("Execute update withdrawal_requests failed: " . $stmt_update_wr->error);
         if($stmt_update_wr->affected_rows === 0 && $action_type !== 'reject') { // Allow reject even if status changed concurrently? Maybe not.
            throw new Exception("Failed to update withdrawal request #{$request_id}. Status might have changed since loading.");
        }
        $stmt_update_wr->close();

        $conn->commit();
        $_SESSION['success_message'] = $success_message;

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Admin withdrawal action failed for request #{$request_id}: " . $e->getMessage());
        $_SESSION['error_message'] = "An error occurred: " . $e->getMessage();
    }

    $conn->close();
    header('Location: ' . $redirect_url);
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request method for withdrawal action.";
    // Build redirect URL again in case of GET request
    $redirect_url = BASE_URL . 'admin/withdrawals.php';
    $query_params = [];
    if (isset($_GET['status'])) $query_params['status'] = $_GET['status'];
     if (isset($_GET['search_term'])) $query_params['search_term'] = $_GET['search_term'];
    if (isset($_GET['page'])) $query_params['page'] = $_GET['page'];
    if (!empty($query_params)) $redirect_url .= '?' . http_build_query($query_params);
    header('Location: ' . $redirect_url);
    exit();
}
?>
