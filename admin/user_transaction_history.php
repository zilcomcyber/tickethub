<?php
$page_title = "User Transaction History";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin(); 

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    $_SESSION['error_message'] = "Invalid user ID specified.";
    header('Location: ' . BASE_URL . 'admin/users.php');
    exit();
}

$view_user_id = (int)$_GET['user_id'];
$user_email = 'N/A';
$transactions = [];
$user_totals = [
    'total_purchases_value' => 0.00,
    'total_withdrawals_paid_value' => 0.00,
    'net_value' => 0.00
];

// Pagination variables
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15; // Transactions per page
$offset = ($page - 1) * $limit;
$total_transactions_for_user = 0;


$stmt_user = $conn->prepare("SELECT email FROM users WHERE id = ?");
if ($stmt_user) {
    $stmt_user->bind_param("i", $view_user_id);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    if ($user_data = $result_user->fetch_assoc()) {
        $user_email = $user_data['email'];
    } else {
        $_SESSION['error_message'] = "User not found.";
        header('Location: ' . BASE_URL . 'admin/users.php');
        exit();
    }
    $stmt_user->close();
} else {
    $_SESSION['error_message'] = "Database error fetching user details.";
    header('Location: ' . BASE_URL . 'admin/users.php');
    exit();
}

// Fetch total transactions for this user for pagination
$stmt_count_tx = $conn->prepare("SELECT COUNT(id) as total FROM transactions WHERE user_id = ?");
if ($stmt_count_tx) {
    $stmt_count_tx->bind_param("i", $view_user_id);
    $stmt_count_tx->execute();
    $result_count_tx = $stmt_count_tx->get_result()->fetch_assoc();
    $total_transactions_for_user = $result_count_tx['total'] ?? 0;
    $stmt_count_tx->close();
}
$total_pages = ceil($total_transactions_for_user / $limit);


$stmt_transactions = $conn->prepare("SELECT type, amount, date, description, status, related_id FROM transactions WHERE user_id = ? ORDER BY date DESC LIMIT ? OFFSET ?");
if ($stmt_transactions) {
    $stmt_transactions->bind_param("iii", $view_user_id, $limit, $offset);
    $stmt_transactions->execute();
    $result_transactions = $stmt_transactions->get_result();
    while ($row = $result_transactions->fetch_assoc()) {
        $transactions[] = $row;
    }
    $stmt_transactions->close();
} else {
    $_SESSION['error_message'] = "Could not load transaction history for user ID " . $view_user_id . ".";
}

$stmt_purchases = $conn->prepare("SELECT SUM(amount_paid) as total FROM purchased_tickets WHERE user_id = ? AND status IN ('active', 'expired')");
if ($stmt_purchases) {
    $stmt_purchases->bind_param("i", $view_user_id);
    $stmt_purchases->execute();
    $user_totals['total_purchases_value'] = (float)($stmt_purchases->get_result()->fetch_assoc()['total'] ?? 0.00);
    $stmt_purchases->close();
}

$stmt_withdrawals = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND type = 'withdrawal_paid' AND status = 'paid'");
if ($stmt_withdrawals) {
    $stmt_withdrawals->bind_param("i", $view_user_id);
    $stmt_withdrawals->execute();
    $user_totals['total_withdrawals_paid_value'] = (float)($stmt_withdrawals->get_result()->fetch_assoc()['total'] ?? 0.00);
    $stmt_withdrawals->close();
}
$user_totals['net_value'] = $user_totals['total_purchases_value'] - $user_totals['total_withdrawals_paid_value'];


require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1>Transaction History</h1>
            <h5 class="text-muted">For User: <?php echo htmlspecialchars($user_email); ?> (ID: <?php echo $view_user_id; ?>)</h5>
        </div>
        <a href="<?php echo BASE_URL; ?>actions/download_history_action.php?user_id=<?php echo $view_user_id; ?>" class="btn btn-outline-primary">
            <i class="fas fa-download mr-2"></i>Download CSV
        </a>
    </div>
    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <h6 class="card-title text-success">Total Purchases Value</h6>
                    <p class="card-text h4">Ksh <?php echo number_format($user_totals['total_purchases_value'], 2); ?></p>
                    <small class="text-muted">(Active/Expired Plans)</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <h6 class="card-title text-danger">Total Withdrawals Paid</h6>
                    <p class="card-text h4">Ksh <?php echo number_format($user_totals['total_withdrawals_paid_value'], 2); ?></p>
                     <small class="text-muted">(Status 'Paid')</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <h6 class="card-title <?php echo $user_totals['net_value'] >= 0 ? 'text-primary' : 'text-warning'; ?>">User's Net Value</h6>
                    <p class="card-text h4 <?php echo $user_totals['net_value'] >= 0 ? '' : 'text-danger'; ?>">Ksh <?php echo number_format($user_totals['net_value'], 2); ?></p>
                    <small class="text-muted">(Purchases - Withdrawals)</small>
                </div>
            </div>
        </div>
    </div>


    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">Recent Transactions</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($transactions)): ?>
                <div class="text-center p-5">
                    <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                    <p class="text-muted">This user has no transactions yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th class="text-right">Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td><?php echo date('M d, Y H:i', strtotime($tx['date'])); ?></td>
                                    <td>
                                        <?php
                                            $type_display = $tx['type'];
                                            $badge_class = 'badge-secondary';
                                            switch ($tx['type']) {
                                                case 'purchase_request': $type_display = 'M-Pesa Rental Req.'; $badge_class = 'badge-info'; break;
                                                case 'purchase_wallet_request': $type_display = 'Wallet Rental Req.'; $badge_class = 'badge-primary'; break;
                                                case 'commission_earned': $type_display = 'Referral Commission'; $badge_class = 'badge-success'; break;
                                                case 'commission_released': $type_display = 'Commission Released'; $badge_class = 'badge-success'; break;
                                                case 'coin_reward_claimed': $type_display = 'Mining Profit Claimed'; $badge_class = 'badge-warning text-dark'; break;
                                                case 'withdrawal_request': $type_display = 'Withdrawal Request'; $badge_class = 'badge-danger'; break;
                                                case 'withdrawal_paid': $type_display = 'Withdrawal Paid'; $badge_class = 'badge-danger'; break;
                                                case 'admin_reward_claimed': $type_display = 'Admin Reward Claimed'; $badge_class = 'badge-primary'; break;
                                                default: $type_display = ucfirst(str_replace('_', ' ', $tx['type']));
                                            }
                                            echo '<span class="badge ' . $badge_class . '">' . htmlspecialchars($type_display) . '</span>';
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($tx['description']); ?></td>
                                    <td class="text-right">
                                        <?php
                                            $amount_display = ''; $amount_class = '';
                                            if (in_array($tx['type'], ['purchase_request', 'purchase_wallet_request'])) {
                                                $amount_display = 'Ksh ' . number_format($tx['amount'], 2);
                                                $amount_class = $tx['type'] === 'purchase_wallet_request' ? 'text-primary' : 'text-info';
                                            } elseif (strpos($tx['type'], 'withdrawal') !== false) {
                                                $amount_display = '- Ksh ' . number_format($tx['amount'], 2);
                                                $amount_class = 'text-danger';
                                            } elseif (in_array($tx['type'], ['commission_earned', 'commission_released', 'coin_reward_claimed', 'admin_reward_claimed'])) {
                                                $amount_display = '+ Ksh ' . number_format($tx['amount'], 2);
                                                $amount_class = ($tx['type'] === 'commission_earned' || $tx['type'] === 'commission_released') ? 'text-success' : (($tx['type'] === 'admin_reward_claimed') ? 'text-primary' : 'text-warning text-dark');
                                            } else { $amount_display = 'Ksh ' . number_format($tx['amount'], 2); }
                                            echo '<span class="' . $amount_class . '">' . $amount_display . '</span>';
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                            $status_badge = 'badge-secondary'; $status_text = ucfirst(htmlspecialchars($tx['status']));
                                            switch (strtolower($tx['status'])) {
                                                case 'completed': case 'paid': case 'active': case 'received': $status_badge = 'badge-success'; break;
                                                case 'pending': case 'awaiting': case 'approved': $status_badge = 'badge-warning text-dark'; break;
                                                case 'failed': case 'rejected': case 'cancelled': $status_badge = 'badge-danger'; break;
                                            }
                                            if ($tx['type'] === 'purchase_request' || $tx['type'] === 'purchase_wallet_request') {
                                                if (strtolower($tx['status']) === 'completed') { $status_text = 'Payment Confirmed'; $status_badge = 'badge-success'; }
                                                elseif (strtolower($tx['status']) === 'awaiting') { $status_text = 'Awaiting Confirmation'; $status_badge = 'badge-warning text-dark';}
                                                elseif (strtolower($tx['status']) === 'rejected') { $status_text = 'Payment Rejected'; $status_badge = 'badge-danger'; }
                                            }
                                            echo '<span class="badge ' . $status_badge . '">' . $status_text . '</span>';
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($total_pages > 1): ?>
        <div class="card-footer">
            <nav aria-label="Transaction History Pagination">
                <ul class="pagination justify-content-center mb-0">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?user_id=<?php echo $view_user_id; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                        </li>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <a class="page-link" href="?user_id=<?php echo $view_user_id; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?user_id=<?php echo $view_user_id; ?>&page=<?php echo $page + 1; ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php elseif (!empty($transactions)): ?>
             <div class="card-footer text-muted small">
                Showing <?php echo count($transactions); ?> of <?php echo $total_transactions_for_user; ?> transaction(s) for this user.
                <a href="<?php echo BASE_URL; ?>admin/users.php" class="ml-2">Back to User List</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
    