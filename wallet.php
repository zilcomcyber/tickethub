<?php
$page_title = "My Wallet";
require_once 'config.php';
require_once 'db.php';
require_once 'includes/auth.php';
require_login();

$user_id = get_current_user_id();
$user_wallet_data = null;
$pending_withdrawals_list = [];
$awaiting_wallet_purchases = []; 

$sum_pending_approved_commission_from_wd = 0;
$sum_pending_approved_profit_ksh_from_wd = 0;
$sum_awaiting_wallet_purchases_total = 0;

// For "All-Time Earnings" section
$all_time_total_commission_generated = 0;
$all_time_mining_profits_ksh = 0;

if ($user_id && isset($conn)) {
    // Fetch user's current actual balances (commission_balance, commission_on_hold, coin_balance)
    $stmt_wallet = $conn->prepare("SELECT commission_balance, commission_on_hold, coin_balance FROM users WHERE id = ?");
    if ($stmt_wallet) {
        $stmt_wallet->bind_param("i", $user_id);
        $stmt_wallet->execute();
        $user_wallet_data = $stmt_wallet->get_result()->fetch_assoc();
        $stmt_wallet->close();
    }

    // Calculate all-time total commission generated (gross)
    $stmt_all_time_comm_gross = $conn->prepare("SELECT SUM(amount) as total_generated FROM transactions WHERE user_id = ? AND type = 'commission_earned' AND status = 'completed'");
    if ($stmt_all_time_comm_gross) {
        $stmt_all_time_comm_gross->bind_param("i", $user_id);
        $stmt_all_time_comm_gross->execute();
        $all_time_total_commission_generated = (float)($stmt_all_time_comm_gross->get_result()->fetch_assoc()['total_generated'] ?? 0);
        $stmt_all_time_comm_gross->close();
    }

    // Calculate all-time mining profits earned
    $stmt_all_time_profit = $conn->prepare("SELECT SUM(amount) as total_earned_ksh FROM transactions WHERE user_id = ? AND type IN ('coin_reward_claimed', 'admin_reward_claimed') AND status = 'completed'");
    if ($stmt_all_time_profit) {
        $stmt_all_time_profit->bind_param("i", $user_id);
        $stmt_all_time_profit->execute();
        $all_time_mining_profits_ksh = (float)($stmt_all_time_profit->get_result()->fetch_assoc()['total_earned_ksh'] ?? 0);
        $stmt_all_time_profit->close();
    }

    // Fetch sum of 'pending' or 'approved' withdrawal requests for this user (amounts already allocated from wallets)
    $stmt_sum_pending_wd = $conn->prepare("SELECT SUM(amount_from_commission_wallet) as total_pending_commission, SUM(amount_from_coin_wallet) as total_pending_profit_ksh FROM withdrawal_requests WHERE user_id = ? AND status IN ('pending', 'approved')");
    if ($stmt_sum_pending_wd) {
        $stmt_sum_pending_wd->bind_param("i", $user_id);
        $stmt_sum_pending_wd->execute();
        $result_sum_pending_wd = $stmt_sum_pending_wd->get_result()->fetch_assoc();
        $sum_pending_approved_commission_from_wd = (float)($result_sum_pending_wd['total_pending_commission'] ?? 0);
        $sum_pending_approved_profit_ksh_from_wd = (float)($result_sum_pending_wd['total_pending_profit_ksh'] ?? 0);
        $stmt_sum_pending_wd->close();
    }

    // Fetch sum of 'awaiting' wallet purchases for this user
    $stmt_awaiting_wallet_sum = $conn->prepare("SELECT SUM(amount_paid) as total FROM purchased_tickets WHERE user_id = ? AND status = 'awaiting' AND mpesa_transaction_code LIKE 'WLT%'");
    if ($stmt_awaiting_wallet_sum) {
        $stmt_awaiting_wallet_sum->bind_param("i", $user_id);
        $stmt_awaiting_wallet_sum->execute();
        $sum_awaiting_wallet_purchases_total = (float)($stmt_awaiting_wallet_sum->get_result()->fetch_assoc()['total'] ?? 0);
        $stmt_awaiting_wallet_sum->close();
    }
    
    // Fetch list of awaiting wallet purchases
    $stmt_awaiting_list = $conn->prepare("SELECT id, ticket_level_name, amount_paid, purchase_date, mpesa_transaction_code FROM purchased_tickets WHERE user_id = ? AND status = 'awaiting' AND mpesa_transaction_code LIKE 'WLT%' ORDER BY purchase_date DESC");
    if ($stmt_awaiting_list) {
        $stmt_awaiting_list->bind_param("i", $user_id);
        $stmt_awaiting_list->execute();
        $result_awaiting_list = $stmt_awaiting_list->get_result();
        while ($row = $result_awaiting_list->fetch_assoc()) {
            $awaiting_wallet_purchases[] = $row;
        }
        $stmt_awaiting_list->close();
    }

    // Fetch list of pending/approved withdrawals
    $stmt_pending_list_wd = $conn->prepare("SELECT id, total_amount, request_date, status, amount_from_commission_wallet, amount_from_coin_wallet FROM withdrawal_requests WHERE user_id = ? AND status IN ('pending', 'approved') ORDER BY request_date DESC");
    if ($stmt_pending_list_wd) {
        $stmt_pending_list_wd->bind_param("i", $user_id);
        $stmt_pending_list_wd->execute();
        $result_pending_list_wd = $stmt_pending_list_wd->get_result();
        while ($row = $result_pending_list_wd->fetch_assoc()) {
            $pending_withdrawals_list[] = $row;
        }
        $stmt_pending_list_wd->close();
    }
}

// These are the balances shown as "Current" at the top of the wallet summary
$current_commission_balance = (float)($user_wallet_data['commission_balance'] ?? 0);
$current_commission_on_hold = (float)($user_wallet_data['commission_on_hold'] ?? 0);
$current_mining_profit_balance_ksh = (float)($user_wallet_data['coin_balance'] ?? 0);

// Calculate NET available for a NEW withdrawal request
// Start with current actual balances
$effective_commission_for_new_request = $current_commission_balance;
$effective_profit_for_new_request_ksh = $current_mining_profit_balance_ksh;

// Subtract amounts committed to OTHER pending/approved withdrawals
$effective_commission_for_new_request -= $sum_pending_approved_commission_from_wd;
$effective_profit_for_new_request_ksh -= $sum_pending_approved_profit_ksh_from_wd;

// Subtract amounts committed to AWAITING wallet purchases (these draw from effective balances)
$temp_remaining_awaiting_wallet_total = $sum_awaiting_wallet_purchases_total;
if ($temp_remaining_awaiting_wallet_total > 0) {
    $commission_for_awaiting_wallet = min(max(0, $effective_commission_for_new_request), $temp_remaining_awaiting_wallet_total);
    $effective_commission_for_new_request -= $commission_for_awaiting_wallet;
    $temp_remaining_awaiting_wallet_total -= $commission_for_awaiting_wallet;
}
if ($temp_remaining_awaiting_wallet_total > 0) {
    $profit_for_awaiting_wallet_ksh = min(max(0, $effective_profit_for_new_request_ksh), $temp_remaining_awaiting_wallet_total);
    $effective_profit_for_new_request_ksh -= $profit_for_awaiting_wallet_ksh;
}

$net_commission_available_for_new_withdrawal = max(0, $effective_commission_for_new_request);
$net_mining_profit_available_ksh_for_new_withdrawal = max(0, $effective_profit_for_new_request_ksh);
$total_available_for_new_withdrawal = $net_commission_available_for_new_withdrawal + $net_mining_profit_available_ksh_for_new_withdrawal;

$can_withdraw = $total_available_for_new_withdrawal >= MIN_WITHDRAWAL_AMOUNT;

require_once 'includes/header.php';
?>

<div class="container-fluid"> 
    <h1 class="mb-4">My Wallet</h1>
    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                 <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0"><i class="fas fa-wallet mr-2"></i>Wallet Summary</h5>
                </div>
                <div class="card-body d-flex flex-column">
                     <p class="card-text">Current Spendable Commission: <strong class="text-success">Ksh <?php echo number_format($current_commission_balance, 2); ?></strong></p>
                    <?php if ($current_commission_on_hold > 0): ?>
                     <p class="card-text">Commission On Hold: <strong class="text-warning">Ksh <?php echo number_format($current_commission_on_hold, 2); ?></strong> <small><a href="<?php echo BASE_URL; ?>policies.php#referral_commission_policy" class="text-warning">(Why?)</a></small></p>
                    <?php endif; ?>
                     <p class="card-text">Current Mining Profit Balance: <strong class="text-warning">Ksh <?php echo number_format($current_mining_profit_balance_ksh, 2); ?></strong></p>
                    <hr>
                     <p class="card-text font-weight-bold">Total Available for New Withdrawal:</p>
                     <p class="display-4 text-primary font-weight-bold">Ksh <?php echo number_format($total_available_for_new_withdrawal, 2); ?></p>
                     <small class="text-muted d-block mt-1">
                        (Net Spendable Commission: Ksh <?php echo number_format($net_commission_available_for_new_withdrawal, 2); ?> +
                         Net Mining Profit: Ksh <?php echo number_format($net_mining_profit_available_ksh_for_new_withdrawal, 2); ?>)
                     </small>
                     <?php if($sum_pending_approved_commission_from_wd > 0 || $sum_pending_approved_profit_ksh_from_wd > 0 || $sum_awaiting_wallet_purchases_total > 0): ?>
                        <small class="text-info d-block mt-1">
                            <i class="fas fa-info-circle"></i> This considers:
                            <?php if ($sum_pending_approved_commission_from_wd > 0 || $sum_pending_approved_profit_ksh_from_wd > 0): ?>
                                Ksh <?php echo number_format($sum_pending_approved_commission_from_wd + $sum_pending_approved_profit_ksh_from_wd, 2); ?> in pending/approved withdrawals.
                            <?php endif; ?>
                            <?php if ($sum_awaiting_wallet_purchases_total > 0): ?>
                                <?php echo ($sum_pending_approved_commission_from_wd > 0 || $sum_pending_approved_profit_ksh_from_wd > 0) ? "<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;And " : ""; ?>
                                Ksh <?php echo number_format($sum_awaiting_wallet_purchases_total, 2); ?> in awaiting wallet purchases.
                            <?php endif; ?>
                        </small>
                     <?php endif; ?>
                     <small class="text-muted d-block mt-2">Minimum withdrawal: Ksh <?php echo number_format(MIN_WITHDRAWAL_AMOUNT, 2); ?>.</small>

                    <button id="withdrawBtn" class="btn btn-primary btn-lg mt-auto" data-toggle="modal" data-target="#withdrawModal"
                            data-available-total="<?php echo $total_available_for_new_withdrawal; ?>"
                            data-available-comm="<?php echo $net_commission_available_for_new_withdrawal; ?>" 
                            data-available-profit="<?php echo $net_mining_profit_available_ksh_for_new_withdrawal; ?>"
                            data-min-withdrawal="<?php echo MIN_WITHDRAWAL_AMOUNT; ?>"
                            <?php echo $can_withdraw ? '' : 'disabled'; ?>>
                        <i class="fas fa-paper-plane mr-2"></i>Request Withdrawal
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
             <div class="card shadow-sm h-100">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0"><i class="fas fa-chart-line mr-2"></i>All-Time Earnings</h5>
                </div>
                <div class="card-body">
                     <p class="card-text">Total Commission Generated (Gross): <strong class="text-success">Ksh <?php echo number_format($all_time_total_commission_generated, 2); ?></strong></p>
                     <p class="card-text">Total Mining Profits Claimed: <strong class="text-warning">Ksh <?php echo number_format($all_time_mining_profits_ksh, 2); ?></strong></p>
                     <hr>
                     <p class="h5">Total Lifetime Gross Earnings: <strong class="text-info">Ksh <?php echo number_format($all_time_total_commission_generated + $all_time_mining_profits_ksh, 2); ?></strong></p>
                      <a href="<?php echo BASE_URL; ?>history.php" class="btn btn-outline-secondary mt-3"><i class="fas fa-history mr-1"></i> View Full History</a>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($awaiting_wallet_purchases)): ?>
    <div class="card shadow-sm mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0"><i class="fas fa-shopping-cart mr-2 text-info"></i>Awaiting Wallet Purchase Confirmations</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Date Requested</th>
                            <th>Plan Name</th>
                            <th class="text-right">Amount (Ksh)</th>
                            <th>Ref Code</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($awaiting_wallet_purchases as $purchase): ?>
                        <tr>
                            <td><?php echo date('M d, Y H:i', strtotime($purchase['purchase_date'])); ?></td>
                            <td><?php echo htmlspecialchars($purchase['ticket_level_name']); ?></td>
                            <td class="text-right"><?php echo number_format($purchase['amount_paid'], 2); ?></td>
                            <td><span class="badge badge-light"><?php echo htmlspecialchars($purchase['mpesa_transaction_code']); ?></span></td>
                            <td><span class="badge badge-warning text-dark">Awaiting Admin</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
         <div class="card-footer text-muted small">
             These wallet purchases are awaiting confirmation from an administrator. Your balance for these amounts is considered committed.
         </div>
    </div>
    <?php endif; ?>


    <?php if (!empty($pending_withdrawals_list)): ?>
    <div class="card shadow-sm mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0"><i class="fas fa-hourglass-half mr-2"></i>Your Pending/Approved Withdrawal Requests</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th class="text-right">Total (Ksh)</th>
                            <th class="text-right">From Comm (Ksh)</th>
                            <th class="text-right">From Profit (Ksh)</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_withdrawals_list as $request): ?>
                        <tr>
                            <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                            <td class="text-right"><?php echo number_format($request['total_amount'], 2); ?></td>
                            <td class="text-right"><?php echo number_format($request['amount_from_commission_wallet'], 2); ?></td>
                            <td class="text-right"><?php echo number_format($request['amount_from_coin_wallet'], 2); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $request['status'] === 'approved' ? 'info' : ($request['status'] === 'pending' ? 'warning text-dark' : 'secondary'); ?>">
                                    <?php echo ucfirst(htmlspecialchars($request['status'])); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
         <div class="card-footer text-muted small">
             Withdrawals marked 'Approved' are awaiting final payment processing by admin. Your balance for these amounts is considered committed.
         </div>
    </div>
    <?php endif; ?>

</div>

<?php
require_once 'includes/footer.php';
?>
