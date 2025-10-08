<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$redirect_url = BASE_URL . 'admin/confirm_deposit_search.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['purchased_ticket_id'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Invalid request (CSRF token mismatch). Please try again.";
        header('Location: ' . $redirect_url);
        exit();
    }

    $purchased_ticket_id_to_confirm = trim($_POST['purchased_ticket_id']);
    $admin_user_id = get_current_user_id();
    $admin_notes_input = trim($_POST['admin_notes'] ?? '');
    $actual_amount_received_input = filter_input(INPUT_POST, 'actual_amount_received', FILTER_VALIDATE_FLOAT);
    $apply_discrepancy_rate = isset($_POST['apply_discrepancy_rate']) ? 1 : 0;

    $search_code_for_redirect = '';

    if (empty($purchased_ticket_id_to_confirm) || !is_numeric($purchased_ticket_id_to_confirm)) {
        $_SESSION['error_message'] = "Invalid Rental ID for confirmation.";
        error_log("Admin Confirm Deposit: Invalid Rental ID '{$purchased_ticket_id_to_confirm}'.");
        header('Location: ' . $redirect_url);
        exit();
    }

    $conn->begin_transaction();
    try {
        // Fetch the original plan details, including its default daily_profit_percentage
        $stmt_rental = $conn->prepare("
            SELECT pt.id, pt.user_id, pt.ticket_level_name, pt.amount_paid AS original_plan_price, pt.status,
                   pt.mpesa_transaction_code, pt.admin_notes AS existing_admin_notes,
                   pt.daily_profit_percentage_at_purchase AS stored_profit_percentage,
                   tl.price as ticket_level_default_price_for_comparison,
                   tl.daily_profit_percentage as ticket_level_default_profit_percentage -- Fetch plan's default profit %
            FROM purchased_tickets pt
            LEFT JOIN ticket_levels tl ON pt.ticket_level_id = tl.id
            WHERE pt.id = ? AND pt.status = 'awaiting'
            LIMIT 1 FOR UPDATE
        ");
        if (!$stmt_rental) {
            throw new Exception("Prepare find rental record failed: " . $conn->error);
        }
        $stmt_rental->bind_param("i", $purchased_ticket_id_to_confirm);
        if (!$stmt_rental->execute()) {
            throw new Exception("Execute find rental record failed: " . $stmt_rental->error);
        }
        $result_rental = $stmt_rental->get_result();
        $rental_data = $result_rental->fetch_assoc();
        $stmt_rental->close();

        if (!$rental_data) {
            $stmt_check_status = $conn->prepare("SELECT status, mpesa_transaction_code FROM purchased_tickets WHERE id = ?");
            $current_rental_status_details = "Unknown error or ID does not exist.";
            if ($stmt_check_status) {
                $stmt_check_status->bind_param("i", $purchased_ticket_id_to_confirm);
                $stmt_check_status->execute();
                $current_rental_status_res = $stmt_check_status->get_result()->fetch_assoc();
                $stmt_check_status->close();
                if ($current_rental_status_res) {
                    $search_code_for_redirect = $current_rental_status_res['mpesa_transaction_code'] ?? '';
                    $current_rental_status_details = "Its current status is '" . htmlspecialchars($current_rental_status_res['status'] ?: 'Not Set', ENT_QUOTES, 'UTF-8') . "', not 'awaiting'. It may have already been processed or is invalid.";
                } else {
                    $current_rental_status_details = "No rental record found for ID #{$purchased_ticket_id_to_confirm} at all.";
                }
            }
            throw new Exception("Cannot confirm Rental ID #{$purchased_ticket_id_to_confirm}. " . $current_rental_status_details);
        }

        $search_code_for_redirect = $rental_data['mpesa_transaction_code'];
        $user_id_customer = $rental_data['user_id'];
        $original_plan_price_from_db = (float)$rental_data['original_plan_price'];
        $plan_name = $rental_data['ticket_level_name'];
        $mpesa_or_wallet_ref_code = $rental_data['mpesa_transaction_code'];
        $current_admin_notes = $rental_data['existing_admin_notes'] ?? '';
        $is_wallet_purchase = (strpos($mpesa_or_wallet_ref_code, 'WLT') === 0);
        
        // Default to the profit percentage stored at purchase time, or fallback to plan's current default
        $profit_percentage_for_this_purchase = (float)($rental_data['stored_profit_percentage'] ?? $rental_data['ticket_level_default_profit_percentage'] ?? 0.02);
        $ticket_level_original_price_compare = (float)($rental_data['ticket_level_default_price_for_comparison'] ?? $original_plan_price_from_db);


        $final_amount_paid = $original_plan_price_from_db;

        if (!$is_wallet_purchase && $actual_amount_received_input !== false && $actual_amount_received_input > 0) {
            $final_amount_paid = $actual_amount_received_input;
            $amount_difference_note = "";
            if (abs($final_amount_paid - $original_plan_price_from_db) > 0.01) {
                 $amount_difference_note = "Amount adjusted by admin from Ksh " . number_format($original_plan_price_from_db, 2) . " to Ksh " . number_format($final_amount_paid, 2) . ".";
                 $admin_notes_input .= (empty($admin_notes_input) ? '' : "\n") . $amount_difference_note;
            }
            // If M-Pesa, amount paid is less than plan price, and admin chose to apply discrepancy rate
            if ($final_amount_paid < $ticket_level_original_price_compare && $apply_discrepancy_rate) {
                $profit_percentage_for_this_purchase = 0.02; // Apply 2% discrepancy rate
                $admin_notes_input .= (empty($admin_notes_input) ? '' : "\n") . "Discrepancy profit rate (2%) applied due to payment shortfall.";
                error_log("Admin Confirm: Discrepancy rate 2% applied for Purchase ID {$purchased_ticket_id_to_confirm}. Original Plan Price: {$ticket_level_original_price_compare}, Actual Paid: {$final_amount_paid}.");
            }
        } elseif ($is_wallet_purchase) {
            // For wallet purchase, final_amount_paid is the original plan price from db.
            // Deduct from user's wallet now.
            $stmt_user_balance = $conn->prepare("SELECT commission_balance, coin_balance FROM users WHERE id = ? FOR UPDATE");
            if (!$stmt_user_balance) throw new Exception("DB Error (prepare user balance for wallet deduction): " . $conn->error);
            $stmt_user_balance->bind_param("i", $user_id_customer);
            $stmt_user_balance->execute();
            $user_balances = $stmt_user_balance->get_result()->fetch_assoc();
            $stmt_user_balance->close();

            if (!$user_balances) throw new Exception("User not found for wallet balance deduction.");

            $current_commission_balance = (float)$user_balances['commission_balance'];
            $current_coin_balance = (float)$user_balances['coin_balance'];

            $deduct_from_commission = 0;
            $deduct_from_coin = 0;
            $amount_to_cover = $final_amount_paid; // This is the plan price for wallet purchases

            if ($amount_to_cover <= $current_commission_balance) {
                $deduct_from_commission = $amount_to_cover;
            } else {
                $deduct_from_commission = $current_commission_balance;
                $remaining_to_cover_from_coin = $amount_to_cover - $current_commission_balance;
                if ($remaining_to_cover_from_coin > ($current_coin_balance + 0.001)) { // Add tolerance
                    throw new Exception("User ID {$user_id_customer} has insufficient net wallet balance (Ksh ".number_format($current_commission_balance + $current_coin_balance, 2).") to cover plan price Ksh ".number_format($final_amount_paid, 2)." at time of confirmation. This might be due to concurrent transactions or other commitments.");
                }
                $deduct_from_coin = $remaining_to_cover_from_coin;
            }

            if (abs(($deduct_from_commission + $deduct_from_coin) - $final_amount_paid) > 0.001) { // Sanity check with tolerance
                 throw new Exception("Wallet deduction calculation error for user {$user_id_customer}. Please re-verify balances. Expected to deduct Ksh ".number_format($final_amount_paid,2)." but calculated Ksh ".number_format($deduct_from_commission + $deduct_from_coin,2));
            }

            $new_commission_balance = $current_commission_balance - $deduct_from_commission;
            $new_coin_balance = $current_coin_balance - $deduct_from_coin;

            $stmt_update_user_bal = $conn->prepare("UPDATE users SET commission_balance = ?, coin_balance = ? WHERE id = ?");
            if (!$stmt_update_user_bal) throw new Exception("DB Error (prepare update user balance for wallet deduction): " . $conn->error);
            $stmt_update_user_bal->bind_param("ddi", $new_commission_balance, $new_coin_balance, $user_id_customer);
            if (!$stmt_update_user_bal->execute()) throw new Exception("DB Error (execute update user balance for wallet deduction): " . $stmt_update_user_bal->error);
            $stmt_update_user_bal->close();
            error_log("Admin Confirm: Wallet deduction successful for user {$user_id_customer}. Amount: {$final_amount_paid}. Deducted from Comm: {$deduct_from_commission}, from Coin: {$deduct_from_coin}.");
        }

        $new_note_entry = "Confirmed by Admin #{$admin_user_id} on " . date('Y-m-d H:i:s') . ". Ref: {$mpesa_or_wallet_ref_code}. Admin provided notes: " . htmlspecialchars($admin_notes_input, ENT_QUOTES, 'UTF-8');
        $updated_admin_notes = $current_admin_notes ? $current_admin_notes . "\n" . $new_note_entry : $new_note_entry;

        // Update purchased_tickets: set status to 'active', is_active_for_coins = 1, update amount_paid if changed,
        // daily_profit_percentage_at_purchase if discrepancy rate applied.
        // last_claim_date is NOT set here to allow immediate claim.
        $stmt_update_rental = $conn->prepare("UPDATE purchased_tickets SET status = 'active', is_active_for_coins = 1, amount_paid = ?, daily_profit_percentage_at_purchase = ?, admin_notes = ?, confirmed_by_admin_id = ?, confirmed_at = NOW() WHERE id = ? AND status = 'awaiting'");
        if (!$stmt_update_rental) {
            throw new Exception("Prepare update rental to 'active' failed: " . $conn->error);
        }
        $stmt_update_rental->bind_param("ddsii", $final_amount_paid, $profit_percentage_for_this_purchase, $updated_admin_notes, $admin_user_id, $purchased_ticket_id_to_confirm);

        if (!$stmt_update_rental->execute()) {
            throw new Exception("Execute update rental to 'active' failed: " . $stmt_update_rental->error);
        }
        if ($stmt_update_rental->affected_rows === 0) {
            error_log("Admin Confirm Deposit: Failed to update rental ID {$purchased_ticket_id_to_confirm} to 'active'. Affected rows 0. Was status 'awaiting'?");
            throw new Exception("Failed to update rental status to 'active' for ID {$purchased_ticket_id_to_confirm}. It might have been updated by another process or its status was not 'awaiting'.");
        }
        $stmt_update_rental->close();
        error_log("Admin Confirm Deposit: Successfully updated purchased_tickets ID {$purchased_ticket_id_to_confirm} to status 'active'. Final amount_paid set to {$final_amount_paid}. Profit % set to {$profit_percentage_for_this_purchase}.");

        // Update user's total_spent with the final_amount_paid
        $stmt_update_user = $conn->prepare("UPDATE users SET total_spent = total_spent + ? WHERE id = ?");
        if (!$stmt_update_user) {
            throw new Exception("Prepare update user total_spent failed: " . $conn->error);
        }
        $stmt_update_user->bind_param("di", $final_amount_paid, $user_id_customer);
        if (!$stmt_update_user->execute()) {
            throw new Exception("Execute update user total_spent failed: " . $stmt_update_user->error);
        }
        $stmt_update_user->close();

        // Update corresponding transaction log status to 'completed' and amount to $final_amount_paid
        $transaction_type_to_update = $is_wallet_purchase ? 'purchase_wallet_request' : 'purchase_request';
        $stmt_update_trans = $conn->prepare("UPDATE transactions SET status = 'completed', amount = ? WHERE type = ? AND related_id = ? AND status = 'awaiting'");
        if (!$stmt_update_trans) {
            error_log("Admin Confirm Deposit WARNING: Prepare update transaction to 'completed' failed for related_id {$purchased_ticket_id_to_confirm}: " . $conn->error);
        } else {
            $stmt_update_trans->bind_param("dsi", $final_amount_paid, $transaction_type_to_update, $purchased_ticket_id_to_confirm);
            if (!$stmt_update_trans->execute()) {
                error_log("Admin Confirm Deposit WARNING: Execute update transaction to 'completed' failed for related_id {$purchased_ticket_id_to_confirm} (type {$transaction_type_to_update}): " . $stmt_update_trans->error);
            } else {
                 if ($stmt_update_trans->affected_rows === 0) {
                    error_log("Admin Confirm Deposit WARNING: No transaction with 'awaiting' status found for related_id {$purchased_ticket_id_to_confirm} (type {$transaction_type_to_update}) to update to 'completed'. It might have been already processed or an inconsistency exists.");
                 } else {
                    error_log("Admin Confirm Deposit: Successfully updated transaction to 'completed' (amount: {$final_amount_paid}) for related_id {$purchased_ticket_id_to_confirm} (type {$transaction_type_to_update}).");
                 }
            }
            $stmt_update_trans->close();
        }

        // Release any on-hold commission for THIS user (the one whose plan is now active)
        $stmt_check_customer_hold = $conn->prepare("SELECT commission_on_hold FROM users WHERE id = ? AND commission_on_hold > 0 LIMIT 1 FOR UPDATE");
        if (!$stmt_check_customer_hold) throw new Exception("Prepare check customer on_hold commission failed: " . $conn->error);
        $stmt_check_customer_hold->bind_param("i", $user_id_customer);
        $stmt_check_customer_hold->execute();
        $result_customer_hold = $stmt_check_customer_hold->get_result();
        $customer_hold_data = $result_customer_hold->fetch_assoc();
        $stmt_check_customer_hold->close();

        if ($customer_hold_data && (float)$customer_hold_data['commission_on_hold'] > 0) {
            $amount_to_release = (float)$customer_hold_data['commission_on_hold'];

            $stmt_release_commission = $conn->prepare("UPDATE users SET commission_balance = commission_balance + ?, commission_on_hold = 0 WHERE id = ?");
            if (!$stmt_release_commission) throw new Exception("Prepare release on_hold commission failed: " . $conn->error);
            $stmt_release_commission->bind_param("di", $amount_to_release, $user_id_customer);
            if (!$stmt_release_commission->execute()) throw new Exception("Execute release on_hold commission failed: " . $stmt_release_commission->error);
            $stmt_release_commission->close();

            $release_trans_desc = "Commission released from hold after plan activation (Rental ID: #{$purchased_ticket_id_to_confirm}).";
            $transaction_type_release = 'commission_released';
            $transaction_status_release = 'completed';

            $stmt_trans_release = $conn->prepare("INSERT INTO transactions (user_id, type, amount, date, description, status, related_id) VALUES (?, ?, ?, NOW(), ?, ?, ?)");
            if (!$stmt_trans_release) throw new Exception("Prepare commission_released transaction insert failed: " . $conn->error);
            $stmt_trans_release->bind_param("isdsii", $user_id_customer, $transaction_type_release, $amount_to_release, $release_trans_desc, $transaction_status_release, $purchased_ticket_id_to_confirm);
            if (!$stmt_trans_release->execute()) throw new Exception("Execute commission_released transaction insert failed: " . $stmt_trans_release->error);
            $stmt_trans_release->close();
            error_log("Admin Confirm Deposit: Released Ksh {$amount_to_release} from on-hold for customer {$user_id_customer} due to plan activation.");
        }

        // Award referral commission to the referrer
        $stmt_referrer_check = $conn->prepare("SELECT referred_by_user_id FROM users WHERE id = ?");
        if (!$stmt_referrer_check) throw new Exception("Prepare find referrer_id failed: " . $conn->error);
        $stmt_referrer_check->bind_param("i", $user_id_customer);
        $stmt_referrer_check->execute();
        $result_referrer_id = $stmt_referrer_check->get_result();
        $referrer_id_data = $result_referrer_id->fetch_assoc();
        $stmt_referrer_check->close();

        if ($referrer_id_data && !empty($referrer_id_data['referred_by_user_id'])) {
            $referrer_user_id = $referrer_id_data['referred_by_user_id'];
            $commission_rate_config = (defined('REFERRAL_COMMISSION_RATE') && is_numeric(REFERRAL_COMMISSION_RATE)) ? (float)REFERRAL_COMMISSION_RATE : 0.0;

            if ($commission_rate_config > 0) {
                $commission_amount = $final_amount_paid * $commission_rate_config; // Commission based on final_amount_paid
                if ($commission_amount > 0) {
                    $stmt_check_referrer_activity = $conn->prepare("SELECT COUNT(*) as count FROM purchased_tickets WHERE user_id = ? AND status IN ('active', 'expired') LIMIT 1");
                    if (!$stmt_check_referrer_activity) throw new Exception("Prepare check referrer activity failed: " . $conn->error);
                    $stmt_check_referrer_activity->bind_param("i", $referrer_user_id);
                    $stmt_check_referrer_activity->execute();
                    $result_referrer_activity = $stmt_check_referrer_activity->get_result()->fetch_assoc();
                    $referrer_is_active_or_was_active = ($result_referrer_activity['count'] > 0);
                    $stmt_check_referrer_activity->close();

                    $commission_trans_desc = "Referral commission from user #{$user_id_customer} rental (Plan: " . htmlspecialchars($plan_name, ENT_QUOTES, 'UTF-8') . ", Rental ID: #{$purchased_ticket_id_to_confirm}, Ref: " . htmlspecialchars($mpesa_or_wallet_ref_code, ENT_QUOTES, 'UTF-8') . ")";
                    $transaction_type_commission = 'commission_earned';
                    $transaction_status_commission = 'completed';
                    $transaction_notes_commission = "Triggered by rental #{$purchased_ticket_id_to_confirm} activation.";

                    if ($referrer_is_active_or_was_active) {
                        $stmt_update_balance = $conn->prepare("UPDATE users SET commission_balance = commission_balance + ? WHERE id = ?");
                        if (!$stmt_update_balance) throw new Exception("Prepare update commission_balance failed: " . $conn->error);
                        $stmt_update_balance->bind_param("di", $commission_amount, $referrer_user_id);
                        if (!$stmt_update_balance->execute()) throw new Exception("Execute update commission_balance failed: " . $stmt_update_balance->error);
                        $stmt_update_balance->close();
                        $commission_trans_desc .= " Credited to balance.";
                        $transaction_notes_commission .= " Referrer eligible.";
                        error_log("Admin Confirm Deposit: Referral commission awarded to active/eligible referrer {$referrer_user_id}. Amount {$commission_amount}.");
                    } else {
                        $stmt_update_balance_hold = $conn->prepare("UPDATE users SET commission_on_hold = commission_on_hold + ? WHERE id = ?");
                        if (!$stmt_update_balance_hold) throw new Exception("Prepare update commission_on_hold for referrer failed: " . $conn->error);
                        $stmt_update_balance_hold->bind_param("di", $commission_amount, $referrer_user_id);
                        if (!$stmt_update_balance_hold->execute()) throw new Exception("Execute update commission_on_hold for referrer failed: " . $stmt_update_balance_hold->error);
                        $stmt_update_balance_hold->close();
                        $commission_trans_desc .= " Credited to on-hold balance (referrer inactive/ineligible).";
                        $transaction_notes_commission .= " Referrer inactive/ineligible, commission held.";
                        error_log("Admin Confirm Deposit: Referral commission awarded to INACTIVE/INELIGIBLE referrer {$referrer_user_id} (on hold). Amount {$commission_amount}.");
                    }

                    $stmt_trans_commission = $conn->prepare("INSERT INTO transactions (user_id, type, amount, date, description, status, related_id, notes) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)");
                    if (!$stmt_trans_commission) throw new Exception("Prepare commission transaction insert failed: " . $conn->error);
                    $stmt_trans_commission->bind_param("isdsiss", $referrer_user_id, $transaction_type_commission, $commission_amount, $commission_trans_desc, $transaction_status_commission, $purchased_ticket_id_to_confirm, $transaction_notes_commission);
                    if (!$stmt_trans_commission->execute()) throw new Exception("Execute commission transaction insert failed: " . $stmt_trans_commission->error);
                    $stmt_trans_commission->close();
                }
            }
        }

        $conn->commit();
        error_log("Admin Confirm Deposit: COMMIT SUCCESS for Rental ID: {$purchased_ticket_id_to_confirm} (Ref: {$mpesa_or_wallet_ref_code}). purchased_tickets.status set to 'active'. Transaction log for purchase marked 'completed'.");
        $_SESSION['success_message'] = "Payment for Rental ID #{$purchased_ticket_id_to_confirm} (Ref: " . htmlspecialchars($mpesa_or_wallet_ref_code, ENT_QUOTES, 'UTF-8') . ") successfully confirmed. Plan status set to 'active' and earnings enabled.";

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Admin Confirm Deposit: FAILED & ROLLED BACK for Rental ID '{$purchased_ticket_id_to_confirm}': " . $e->getMessage());
        $_SESSION['error_message'] = "An error occurred during confirmation: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }

    header('Location: ' . $redirect_url . ($search_code_for_redirect ? '?search_code=' . urlencode($search_code_for_redirect) : ''));
    exit();

} else {
    $_SESSION['error_message'] = "Invalid request method or missing Rental ID for confirmation.";
    error_log("Admin Confirm Deposit: Invalid request method or missing Rental ID. GET: " . print_r($_GET, true) . " POST: " . print_r($_POST, true));
    header('Location: ' . $redirect_url);
    exit();
}
?>
