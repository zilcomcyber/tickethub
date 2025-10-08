<?php
$page_title = "Mining Plans";
require_once 'config.php';
require_once 'includes/auth.php';
require_once 'db.php';
require_once 'includes/header.php';

$all_plans_by_category = [];
// Fetch all active mining plans, ordered by category then price
$stmt = $conn->prepare("SELECT id, name, price, daily_profit_percentage, description, features_json, icon_class, category FROM ticket_levels WHERE is_active = 1 ORDER BY 
    CASE category 
        WHEN 'Starter' THEN 1
        WHEN 'Pro' THEN 2
        WHEN 'Elite' THEN 3
        WHEN 'Managed' THEN 4
        ELSE 5
    END, price ASC");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row['features'] = json_decode($row['features_json'] ?? '[]', true);
        if (!is_array($row['features'])) $row['features'] = [];
        // $name_parts = explode(' ', $row['name']); // Tag text will now come from category
        $row['tag_text'] = strtoupper($row['category'] ?? 'PLAN');
        $all_plans_by_category[$row['category']][] = $row;
    }
    $stmt->close();
} else {
    error_log("Plans page: Failed to prepare statement for mining plans: " . $conn->error);
}

$current_user_net_wallet_balance = 0; // This will be the net available balance
if (is_logged_in()) {
    $current_user_id_for_balance = get_current_user_id();
    
    // Fetch current balances
    $stmt_bal = $conn->prepare("SELECT commission_balance, coin_balance FROM users WHERE id = ?");
    $current_commission_balance_calc = 0;
    $current_coin_balance_calc = 0;
    if ($stmt_bal) {
        $stmt_bal->bind_param("i", $current_user_id_for_balance);
        $stmt_bal->execute();
        $res_bal = $stmt_bal->get_result()->fetch_assoc();
        if ($res_bal) {
            $current_commission_balance_calc = (float)$res_bal['commission_balance'];
            $current_coin_balance_calc = (float)$res_bal['coin_balance'];
        }
        $stmt_bal->close();
    }

    // Fetch sum of pending/approved withdrawals
    $sum_pending_approved_withdrawals_calc = 0;
    $stmt_sum_pending_wd = $conn->prepare("SELECT SUM(total_amount) as total FROM withdrawal_requests WHERE user_id = ? AND status IN ('pending', 'approved')");
    if ($stmt_sum_pending_wd) {
        $stmt_sum_pending_wd->bind_param("i", $current_user_id_for_balance);
        $stmt_sum_pending_wd->execute();
        $sum_pending_wd_res = $stmt_sum_pending_wd->get_result()->fetch_assoc();
        $sum_pending_approved_withdrawals_calc = (float)($sum_pending_wd_res['total'] ?? 0);
        $stmt_sum_pending_wd->close();
    }

    // Fetch sum of awaiting wallet purchases
    $sum_awaiting_wallet_purchases_calc = 0;
    $stmt_sum_awaiting_wallet = $conn->prepare("SELECT SUM(amount_paid) as total FROM purchased_tickets WHERE user_id = ? AND status = 'awaiting' AND mpesa_transaction_code LIKE 'WLT%'");
    if ($stmt_sum_awaiting_wallet) {
        $stmt_sum_awaiting_wallet->bind_param("i", $current_user_id_for_balance);
        $stmt_sum_awaiting_wallet->execute();
        $res_awaiting_wallet = $stmt_sum_awaiting_wallet->get_result()->fetch_assoc();
        $sum_awaiting_wallet_purchases_calc = (float)($res_awaiting_wallet['total'] ?? 0);
        $stmt_sum_awaiting_wallet->close();
    }
    
    $gross_wallet_balance = $current_commission_balance_calc + $current_coin_balance_calc;
    $total_commitments = $sum_pending_approved_withdrawals_calc + $sum_awaiting_wallet_purchases_calc;
    $current_user_net_wallet_balance = max(0, $gross_wallet_balance - $total_commitments);
}


$category_titles = [
    'Starter' => 'Starter Plans - Begin Your Mining Journey',
    'Pro' => 'Pro Plans - For Experienced Miners',
    'Elite' => 'Elite Plans - Maximize Your Mining Potential',
    'Managed' => 'VIP Managed Mining - Exclusive High-Tier Service'
];

?>

<div class="container mt-4 mb-5" id="ticketsPageContainer">
    <div class="text-center mb-5">
        <h1 class="section-title">All Mining Plans</h1>
        <p class="section-subtitle">Explore our range of mining plans tailored for every level of ambition and investment.</p>
    </div>
     <?php display_session_message('error_message', true); ?>
     <?php display_session_message('success_message', true); ?>

    <?php if (empty($all_plans_by_category)): ?>
        <div class="col-12">
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i><br>
                No mining plans are currently available. Please check back later or contact support.
            </div>
        </div>
    <?php else: ?>
        <?php foreach (['Starter', 'Pro', 'Elite', 'Managed'] as $category_key): ?>
            <?php if (isset($all_plans_by_category[$category_key]) && !empty($all_plans_by_category[$category_key])): 
                $category_plans = $all_plans_by_category[$category_key];
                $category_display_title = $category_titles[$category_key] ?? ucfirst($category_key) . ' Plans';
            ?>
            <div class="mb-5 plan-category-section">
                <h2 class="text-center mb-4 section-title-alt"><?php echo htmlspecialchars($category_display_title); ?></h2>
                <div class="row ticket-cards justify-content-center <?php echo $category_key === 'Managed' ? 'managed-plan-row' : ''; ?>">
                    <?php foreach ($category_plans as $plan):
                        $plan_name_lower = strtolower($plan['name']);
                        $header_extra_class = 'plan-default'; // Default class
                        if ($category_key === 'Pro') {
                            if (strpos($plan_name_lower, 'gold') !== false) { $header_extra_class = 'plan-gold'; }
                            elseif (strpos($plan_name_lower, 'silver') !== false) { $header_extra_class = 'plan-silver'; }
                            elseif (strpos($plan_name_lower, 'bronze') !== false) { $header_extra_class = 'plan-bronze'; }
                            elseif (strpos($plan_name_lower, 'platinum') !== false) { $header_extra_class = 'plan-platinum'; }
                        } elseif ($category_key === 'Starter') { $header_extra_class = 'plan-starter'; }
                        elseif ($category_key === 'Elite') { $header_extra_class = 'plan-elite'; }
                        elseif ($category_key === 'Managed') { $header_extra_class = 'plan-managed'; }
                        
                        $col_class = 'col-xl-3 col-lg-4 col-md-6 col-sm-12'; // Default for most plans
                        if ($category_key === 'Managed') {
                             $col_class = 'col-lg-6 col-md-8 col-sm-12'; // Managed plan takes more space
                        }
                    ?>
                    <div class="<?php echo $col_class; ?> mb-4 d-flex ticket-page-col">
                         <div class="card h-100 ticket-card-page shadow-sm w-100 <?php echo $header_extra_class; ?>-card" id="ticket-<?php echo $plan['id']; ?>">
                            <div class="ticket-card-header <?php echo $header_extra_class; ?>">
                                <div class="ticket-name-tag-group">
                                    <h3 class="ticket-title"><?php echo htmlspecialchars($plan['name']); ?></h3>
                                    <span class="ticket-tag"><?php echo htmlspecialchars(strtoupper($plan['category'])); ?></span>
                                </div>
                                <p class="ticket-description-preview"><?php echo htmlspecialchars(substr($plan['description'] ?? '', 0, 70) . (strlen($plan['description'] ?? '') > 70 ? '...' : '')); ?></p>
                            </div>
                            <div class="ticket-card-content">
                                 <div class="ticket-price-display">
                                    <span>KSh <?php echo number_format($plan['price'], 0); ?></span>
                                 </div>
                                 <p class="text-center text-muted small mb-2">Daily Profit: <?php echo number_format($plan['daily_profit_percentage'] * 100, 1); ?>% for <?php echo RENTAL_DURATION_DAYS; ?> days</p>
                                <ul class="ticket-features">
                                    <?php
                                    if (empty($plan['features'])) {
                                        echo '<li><small class="text-muted">Plan details available upon selection.</small></li>';
                                    } else {
                                        foreach ($plan['features'] as $feature): ?>
                                        <li>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="check-icon"><path d="M20 6 9 17l-5-5"></path></svg>
                                            <span><?php echo htmlspecialchars($feature); ?></span>
                                        </li>
                                        <?php endforeach;
                                    }
                                    ?>
                                </ul>
                            </div>
                            <div class="ticket-card-footer">
                                 <button type="button" class="btn btn-purchase-modal w-100"
                                        data-toggle="modal" data-target="#purchaseModal"
                                        data-ticket-id="<?php echo htmlspecialchars($plan['id']); ?>"
                                        data-ticket-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                        data-ticket-price="<?php echo htmlspecialchars($plan['price']); ?>"
                                        data-is-logged-in="<?php echo is_logged_in() ? 'true' : 'false'; ?>"
                                        data-login-url="<?php echo BASE_URL . 'login.php'; ?>"
                                        data-user-wallet-balance="<?php echo is_logged_in() ? $current_user_net_wallet_balance : '0'; ?>">
                                    Rent Plan
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
require_once 'includes/footer.php';
?>
