<?php
$page_title = "Transaction History";
require_once 'config.php';
require_once 'db.php'; // Ensure DB connection for queries
require_once 'includes/auth.php';
require_login(); // Ensure user is logged in

$user_id = get_current_user_id();
$transactions = [];

// Pagination variables
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15; // Transactions per page
$offset = ($page - 1) * $limit;
$total_transactions = 0;

// Fetch total transactions for pagination
if ($user_id && isset($conn)) {
    $stmt_count = $conn->prepare("SELECT COUNT(id) as total FROM transactions WHERE user_id = ?");
    if ($stmt_count) {
        $stmt_count->bind_param("i", $user_id);
        $stmt_count->execute();
        $result_count = $stmt_count->get_result()->fetch_assoc();
        $total_transactions = $result_count['total'] ?? 0;
        $stmt_count->close();
    } else {
        error_log("Failed to prepare statement for transaction count: " . $conn->error);
    }
}
$total_pages = ceil($total_transactions / $limit);

// Fetch transactions for the current user with pagination
if ($user_id && isset($conn)) {
    $stmt = $conn->prepare("SELECT type, amount, date, description, status FROM transactions WHERE user_id = ? ORDER BY date DESC LIMIT ? OFFSET ?");
    if ($stmt) {
        $stmt->bind_param("iii", $user_id, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
        $stmt->close();
    } else {
        error_log("Failed to prepare statement for transactions: " . $conn->error);
        $_SESSION['error_message'] = "Could not load transaction history.";
    }
}

require_once 'includes/header.php';
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Transaction History</h1>
        <a href="<?php echo BASE_URL; ?>actions/download_history_action.php" class="btn btn-outline-primary">
            <i class="fas fa-download mr-2"></i>Download CSV
        </a>
    </div>
    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">Your Recent Transactions</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($transactions)): ?>
                <div class="text-center p-5">
                    <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                    <p class="text-muted">You have no transactions yet.</p>
                    <a href="<?php echo BASE_URL; ?>tickets.php" class="btn btn-primary mt-2">Rent a Mining Plan</a>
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
                                            $badge_class = 'badge-secondary'; // Default
                                            switch ($tx['type']) {
                                                case 'purchase_request':
                                                    $type_display = 'Plan Rental Request';
                                                    $badge_class = 'badge-info';
                                                    break;
                                                case 'commission_earned':
                                                    $type_display = 'Referral Commission';
                                                    $badge_class = 'badge-success';
                                                    break;
                                                case 'commission_released':
                                                    $type_display = 'Commission Released';
                                                    $badge_class = 'badge-primary';
                                                    break;
                                                case 'coin_reward_claimed':
                                                    $type_display = 'Mining Profit Claimed';
                                                    $badge_class = 'badge-warning text-dark';
                                                    break;
                                                case 'withdrawal_request':
                                                    $type_display = 'Withdrawal Request';
                                                    $badge_class = 'badge-danger';
                                                    break;
                                                case 'withdrawal_paid':
                                                    $type_display = 'Withdrawal Paid';
                                                    $badge_class = 'badge-danger';
                                                    break;
                                                case 'admin_reward_claimed':
                                                    $type_display = 'Admin Reward Claimed';
                                                    $badge_class = 'badge-primary';
                                                    break;
                                                default:
                                                    $type_display = ucfirst(str_replace('_', ' ', $tx['type']));
                                            }
                                            echo '<span class="badge ' . $badge_class . '">' . htmlspecialchars($type_display) . '</span>';
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($tx['description']); ?></td>
                                    <td class="text-right">
                                        <?php
                                            $amount_display = '';
                                            $amount_class = '';
                                            if ($tx['type'] === 'purchase_request') {
                                                $amount_display = 'Ksh ' . number_format($tx['amount'], 2);
                                                $amount_class = 'text-info';
                                            } elseif (strpos($tx['type'], 'withdrawal') !== false) {
                                                $amount_display = '- Ksh ' . number_format($tx['amount'], 2);
                                                $amount_class = 'text-danger';
                                            } elseif (in_array($tx['type'], ['commission_earned', 'commission_released', 'coin_reward_claimed', 'admin_reward_claimed'])) {
                                                $amount_display = '+ Ksh ' . number_format($tx['amount'], 2);
                                                $amount_class = ($tx['type'] === 'commission_earned') ? 'text-success' : (($tx['type'] === 'admin_reward_claimed' || $tx['type'] === 'commission_released') ? 'text-primary' : 'text-warning text-dark');
                                            } else {
                                                $amount_display = 'Ksh ' . number_format($tx['amount'], 2);
                                            }
                                            echo '<span class="' . $amount_class . '">' . $amount_display . '</span>';
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                            $status_badge = 'badge-secondary';
                                            $status_text = ucfirst(htmlspecialchars($tx['status']));
                                            switch (strtolower($tx['status'])) { // Use strtolower for case-insensitivity
                                                case 'completed':
                                                case 'paid':
                                                case 'active': // For purchased_tickets, not directly transactions status
                                                case 'received': // For purchase confirmation
                                                    $status_badge = 'badge-success';
                                                    break;
                                                case 'pending':
                                                case 'awaiting': // For purchase request
                                                case 'approved': // For withdrawal request
                                                    $status_badge = 'badge-warning text-dark';
                                                    break;
                                                case 'failed':
                                                case 'rejected':
                                                case 'cancelled':
                                                    $status_badge = 'badge-danger';
                                                    break;
                                            }
                                             // Specific display for purchase_request in transactions table
                                            if ($tx['type'] === 'purchase_request') {
                                                if (strtolower($tx['status']) === 'completed') { 
                                                    $status_text = 'Payment Confirmed'; $status_badge = 'badge-success'; 
                                                } elseif (strtolower($tx['status']) === 'awaiting') {
                                                    $status_text = 'Awaiting Confirmation'; $status_badge = 'badge-warning text-dark';
                                                } elseif (strtolower($tx['status']) === 'rejected') {
                                                    $status_text = 'Payment Rejected'; $status_badge = 'badge-danger';
                                                }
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
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                        </li>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php elseif (!empty($transactions)): ?>
             <div class="card-footer text-muted small">
                Showing <?php echo count($transactions); ?> of <?php echo $total_transactions; ?> transaction(s).
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
