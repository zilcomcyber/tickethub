<?php
$page_title = "Manage Users";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$users = [];
$search_term = trim($_GET['search_term'] ?? '');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15; // Users per page
$offset = ($page - 1) * $limit;

$sql = "SELECT id, email, role, commission_balance, commission_on_hold, coin_balance AS mining_profit_balance_ksh, total_spent, referral_code, created_at, phone_number FROM users";
$count_sql = "SELECT COUNT(*) as total FROM users";
$params = [];
$types = "";

if (!empty($search_term)) {
    // Search by email, referral code, or phone number
    $sql .= " WHERE email LIKE ? OR referral_code LIKE ? OR phone_number LIKE ?";
    $count_sql .= " WHERE email LIKE ? OR referral_code LIKE ? OR phone_number LIKE ?";
    $search_like = "%" . $search_term . "%";
    $params[] = $search_like;
    $params[] = $search_like;
    $params[] = $search_like;
    $types .= "sss";
}

$sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error fetching users: " . $conn->error;
}

// Get total users for pagination
$total_users = 0;
$stmt_count = $conn->prepare($count_sql);
if ($stmt_count) {
    if (strpos($count_sql, "WHERE") !== false) {
        // Re-bind search params for count
        $search_param_for_count = "%" . $search_term . "%";
        $stmt_count->bind_param("sss", $search_param_for_count, $search_param_for_count, $search_param_for_count);
    }
    $stmt_count->execute();
    $result_count = $stmt_count->get_result()->fetch_assoc();
    $total_users = $result_count['total'] ?? 0;
    $stmt_count->close();
}
$total_pages = ceil($total_users / $limit);


require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1 class="mb-4">Manage Users</h1>
    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h5 class="card-title mb-0 mr-auto">User List</h5>
            <form method="GET" action="" class="form-inline my-2 my-lg-0">
                <input class="form-control form-control-sm mr-sm-2" type="search" name="search_term" placeholder="Search by email, ref code, phone..." aria-label="Search" value="<?php echo htmlspecialchars($search_term); ?>">
                <button class="btn btn-sm btn-outline-primary my-2 my-sm-0" type="submit"><i class="fas fa-search"></i> Search</button>
                 <?php if (!empty($search_term)): ?>
                    <a href="<?php echo BASE_URL; ?>admin/users.php" class="btn btn-sm btn-outline-secondary ml-2">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Referral Code</th>
                            <th class="text-right">Commissions (Ksh)</th>
                            <th class="text-right">Comms. On Hold (Ksh)</th>
                            <th class="text-right">Mining Profits (Ksh)</th> 
                            <th class="text-right">Total Rental Spent (Ksh)</th> 
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="11" class="text-center text-muted">
                                    <?php if (!empty($search_term)): ?>
                                        No users found matching "<?php echo htmlspecialchars($search_term); ?>".
                                    <?php else: ?>
                                        No users found.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else:
                            foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['id']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone_number'] ?? '-'); ?></td>
                                <td><span class="badge badge-<?php echo $user['role'] === 'ADMIN' ? 'danger' : 'secondary'; ?>"><?php echo htmlspecialchars($user['role']); ?></span></td>
                                <td><?php echo htmlspecialchars($user['referral_code'] ?? '-'); ?></td>
                                <td class="text-right"><?php echo number_format($user['commission_balance'], 2); ?></td>
                                <td class="text-right text-warning"><?php echo number_format($user['commission_on_hold'], 2); ?></td>
                                <td class="text-right"><?php echo number_format($user['mining_profit_balance_ksh'], 2); ?></td> 
                                <td class="text-right"><?php echo number_format($user['total_spent'], 2); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <a href="user_transaction_history.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-info" title="View Transaction History">
                                        <i class="fas fa-history"></i>
                                    </a>
                                    <!-- Add other actions like Edit User, etc. here if needed -->
                                </td>
                            </tr>
                        <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mt-3">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search_term=<?php echo urlencode($search_term); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
        <div class="card-footer text-muted small">
            <?php
            $start_user = ($page - 1) * $limit + 1;
            $end_user = min($page * $limit, $total_users);
            if ($total_users > 0) {
                echo "Showing $start_user - $end_user of $total_users users.";
            } else {
                echo "No users to display.";
            }
            ?>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
