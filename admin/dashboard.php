<?php
$page_title = "Admin Dashboard";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php'; 
require_once __DIR__ . '/../includes/auth.php';
require_admin(); 

$stats = [
    'total_users' => 0,
    'total_active_rentals_count' => 0,
    'total_revenue_from_active_rentals' => 0.00, // Value of currently active rentals
    'pending_withdrawals_count' => 0,
    'pending_withdrawals_amount' => 0.00,
    'awaiting_payment_confirmation_count' => 0,
    'platform_inflows_confirmed_rentals' => 0.00, // Total value of all historically confirmed (now 'active') rentals
    'platform_outflows_paid_withdrawals' => 0.00, // Total value of all paid withdrawals
];

// Fetch Total Users (role = USER)
$result_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'USER'");
if ($result_users) {
    $stats['total_users'] = (int) ($result_users->fetch_assoc()['total'] ?? 0);
    $result_users->free();
} else {
    error_log("Admin Dashboard - Error fetching total users: " . $conn->error);
}

// Fetch Total Active Rentals Count and their current value (status = 'active')
$result_active_rentals_info = $conn->query("SELECT COUNT(*) as total_count, SUM(amount_paid) as total_sum FROM purchased_tickets WHERE status = 'active'");
if ($result_active_rentals_info) {
    $row_active_rentals = $result_active_rentals_info->fetch_assoc();
    $stats['total_active_rentals_count'] = (int) ($row_active_rentals['total_count'] ?? 0);
    $stats['total_revenue_from_active_rentals'] = (float) ($row_active_rentals['total_sum'] ?? 0.00);
    $result_active_rentals_info->free();
} else {
    error_log("Admin Dashboard - Error fetching total active rentals count and revenue: " . $conn->error);
}

// Fetch count of rentals awaiting payment confirmation (status = 'awaiting')
$result_awaiting_payment = $conn->query("SELECT COUNT(*) as total FROM purchased_tickets WHERE status = 'awaiting'");
if ($result_awaiting_payment) {
    $stats['awaiting_payment_confirmation_count'] = (int) ($result_awaiting_payment->fetch_assoc()['total'] ?? 0);
    $result_awaiting_payment->free();
} else {
    error_log("Admin Dashboard - Error fetching awaiting payment confirmation count: " . $conn->error);
}

// Fetch Pending Withdrawals Count & Amount (status 'pending')
$result_pending_withdrawals_info = $conn->query("SELECT COUNT(*) as total_count, SUM(total_amount) as total_sum FROM withdrawal_requests WHERE status = 'pending'");
if ($result_pending_withdrawals_info) {
    $row_pending_withdrawals_info = $result_pending_withdrawals_info->fetch_assoc();
    $stats['pending_withdrawals_count'] = (int)($row_pending_withdrawals_info['total_count'] ?? 0);
    $stats['pending_withdrawals_amount'] = (float)($row_pending_withdrawals_info['total_sum'] ?? 0.00);
    $result_pending_withdrawals_info->free();
} else {
    error_log("Admin Dashboard - Error fetching pending withdrawals info: " . $conn->error);
}

// --- Financial Overview ---
// Platform Inflows: Sum of all rentals that are 'active' or 'expired' (means they were confirmed and paid for)
// This represents total money that came in from confirmed plan purchases.
$stmt_inflows = $conn->prepare("SELECT SUM(amount_paid) as total_inflows FROM purchased_tickets WHERE status IN ('active', 'expired')");
if ($stmt_inflows) {
    $stmt_inflows->execute();
    $result_inflows_fetch = $stmt_inflows->get_result();
    $result_inflows_data = $result_inflows_fetch->fetch_assoc();
    $stats['platform_inflows_confirmed_rentals'] = (float) ($result_inflows_data['total_inflows'] ?? 0.00);
    $stmt_inflows->close();
} else {
    error_log("Admin Dashboard - Error preparing statement for platform inflows (confirmed rentals): " . $conn->error);
}

// Platform Outflows: Sum of paid withdrawals (from transactions type='withdrawal_paid', status='paid')
$stmt_outflows = $conn->prepare("SELECT SUM(amount) as total_outflows FROM transactions WHERE type = 'withdrawal_paid' AND status = 'paid'");
if ($stmt_outflows) {
    $stmt_outflows->execute();
    $result_outflows_fetch = $stmt_outflows->get_result();
    $result_outflows_data = $result_outflows_fetch->fetch_assoc();
    $stats['platform_outflows_paid_withdrawals'] = (float) ($result_outflows_data['total_outflows'] ?? 0.00);
    $stmt_outflows->close();
} else {
    error_log("Admin Dashboard - Error preparing statement for platform outflows: " . $conn->error);
}

$profit_loss = $stats['platform_inflows_confirmed_rentals'] - $stats['platform_outflows_paid_withdrawals'];

// Fetch recent activities (example for recent pending withdrawals)
$recent_pending_withdrawals = [];
$stmt_recent_withdrawals = $conn->prepare("SELECT wr.id, wr.total_amount, wr.request_date, u.email as user_email FROM withdrawal_requests wr JOIN users u ON wr.user_id = u.id WHERE wr.status = 'pending' ORDER BY wr.request_date DESC LIMIT 5");
if ($stmt_recent_withdrawals) {
    $stmt_recent_withdrawals->execute();
    $result_recent = $stmt_recent_withdrawals->get_result();
    while ($row = $result_recent->fetch_assoc()) {
        $recent_pending_withdrawals[] = $row;
    }
    $stmt_recent_withdrawals->close();
} else {
    error_log("Admin Dashboard - Error preparing statement for recent pending withdrawals: " . $conn->error);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <h1 class="mb-4">Admin Dashboard</h1>
    <?php display_session_message('success_message'); ?>
    <?php display_session_message('error_message'); ?>

    <h3 class="mb-3">Platform Snapshots</h3>
    <div class="row">
        <div class="col-md-6 col-xl-3 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="fas fa-users fa-3x text-primary mr-3"></i>
                    <div>
                        <h5 class="card-title text-muted mb-1">Total Users</h5>
                        <div class="h4 font-weight-bold"><?php echo number_format($stats['total_users']); ?></div>
                        <a href="users.php" class="small text-muted stretched-link">View Users</a>
                    </div>
                </div>
            </div>
        </div>
         <div class="col-md-6 col-xl-3 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                     <i class="fas fa-server fa-3x text-success mr-3"></i>
                    <div>
                        <h5 class="card-title text-muted mb-1">Currently Active Rentals</h5>
                        <div class="h4 font-weight-bold"><?php echo number_format($stats['total_active_rentals_count']); ?></div>
                        <small class="text-muted">(Value: Ksh <?php echo number_format($stats['total_revenue_from_active_rentals'], 2); ?>)</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 mb-4">
            <div class="card shadow-sm border-warning h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="fas fa-hourglass-start fa-3x text-warning mr-3"></i>
                    <div>
                        <h5 class="card-title text-warning mb-1">Awaiting Payment Confirmation</h5>
                        <div class="h4 font-weight-bold"><?php echo number_format($stats['awaiting_payment_confirmation_count']); ?></div>
                        <a href="confirm_deposit_search.php" class="btn btn-sm btn-outline-warning mt-1 d-block">Confirm Payments</a>
                    </div>
                </div>
            </div>
        </div>
         <div class="col-md-6 col-xl-3 mb-4">
            <div class="card shadow-sm border-danger h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="fas fa-hourglass-half fa-3x text-danger mr-3"></i>
                    <div>
                        <h5 class="card-title text-danger mb-1">Pending Withdrawals</h5>
                        <div class="h4 font-weight-bold"><?php echo number_format($stats['pending_withdrawals_count']); ?></div>
                        <small class="text-muted">Totaling Ksh <?php echo number_format($stats['pending_withdrawals_amount'], 2); ?></small>
                        <a href="withdrawals.php?status=pending" class="btn btn-sm btn-outline-danger mt-1 d-block">View Requests</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <h3 class="mb-3 mt-4">Financial Overview</h3>
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-success-light">
                    <h5 class="card-title mb-0"><i class="fas fa-arrow-down mr-2 text-success"></i>Platform Inflows (Confirmed Rentals)</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Total Value of All Confirmed Rentals:</span>
                        <strong class="h4 text-success">Ksh <?php echo number_format($stats['platform_inflows_confirmed_rentals'], 2); ?></strong>
                    </div>
                    <small class="text-muted d-block mt-2">This reflects the sum of all rental payments that have been confirmed (status 'active' or 'expired').</small>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-danger-light">
                     <h5 class="card-title mb-0"><i class="fas fa-arrow-up mr-2 text-danger"></i>Platform Outflows (Paid Withdrawals)</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Total Value of Paid Out Withdrawals:</span>
                        <strong class="h4 text-danger">Ksh <?php echo number_format($stats['platform_outflows_paid_withdrawals'], 2); ?></strong>
                    </div>
                    <small class="text-muted d-block mt-2">This reflects actual funds paid out to users based on 'withdrawal_paid' transactions marked as 'paid'.</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow-sm">
                <div class="card-header <?php echo ($profit_loss >= 0) ? 'bg-info-light' : 'bg-warning-light'; ?>">
                    <h5 class="card-title mb-0"><i class="fas fa-balance-scale mr-2 <?php echo ($profit_loss >= 0) ? 'text-info' : 'text-warning'; ?>"></i>Platform Financial Position</h5>
                </div>
                <div class="card-body text-center">
                    <h3 class="mb-1">Net <?php echo ($profit_loss >= 0) ? 'Profit' : 'Loss'; ?>:</h3>
                    <p class="display-4 font-weight-bold <?php echo ($profit_loss >= 0) ? 'text-success' : 'text-danger'; ?>">
                        Ksh <?php echo number_format($profit_loss, 2); ?>
                    </p>
                    <p class="text-muted small">
                        (Total Confirmed Inflows: Ksh <?php echo number_format($stats['platform_inflows_confirmed_rentals'], 2); ?> - Total Paid Outflows: Ksh <?php echo number_format($stats['platform_outflows_paid_withdrawals'], 2); ?>)
                    </p>
                     <p class="text-muted small mt-2">Calculation based on confirmed ('active' or 'expired') rentals and 'paid' withdrawal transactions.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Recent Pending Withdrawal Requests (Max 5)</h5>
        </div>
        <div class="card-body">
            <?php if (empty($recent_pending_withdrawals)): ?>
                <p class="text-muted text-center">No pending withdrawal requests at the moment.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>User Email</th>
                                <th class="text-right">Amount (Ksh)</th>
                                <th>Date</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recent_pending_withdrawals as $req): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($req['user_email']); ?></td>
                                <td class="text-right"><?php echo number_format($req['total_amount'], 2); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($req['request_date'])); ?></td>
                                <td class="text-right"><a href="withdrawals.php?search_term=<?php echo urlencode($req['user_email']); ?>&status=pending" class="btn btn-xs btn-outline-primary">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <div class="text-center mt-3">
                <a href="<?php echo BASE_URL; ?>admin/withdrawals.php" class="btn btn-primary">Manage All Withdrawals</a>
            </div>
        </div>
    </div>

</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>

    