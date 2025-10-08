<?php
$page_title = "Claim Earnings";
require_once 'config.php';
require_once 'includes/auth.php';
require_login();
require_once 'db.php';

$user_id = get_current_user_id();
$daily_profit_earnings = [];
$admin_issued_rewards = [];

$is_weekday = (date('N') >= 1 && date('N') <= 5); // 1 (Mon) to 5 (Fri)

if ($user_id && isset($conn)) {
    // Fetch active rentals for daily profit claims
    $stmt_daily_profits = $conn->prepare("
        SELECT
            pt.id AS purchased_ticket_id,
            pt.ticket_level_name AS plan_name,
            pt.amount_paid AS rental_fee,
            pt.daily_profit_percentage_at_purchase,
            pt.last_claim_date,
            pt.days_coins_claimed AS days_profit_claimed,
            pt.total_coin_days AS total_rental_days
        FROM purchased_tickets pt
        WHERE pt.user_id = ?
          AND pt.status = 'active'
          AND pt.is_active_for_coins = 1
          AND pt.coin_reward_end_date > NOW()
          AND pt.days_coins_claimed < pt.total_coin_days
          AND (pt.last_claim_date IS NULL OR DATE(pt.last_claim_date) < CURDATE())
        ORDER BY pt.purchase_date DESC
    ");

    if ($stmt_daily_profits) {
        $stmt_daily_profits->bind_param("i", $user_id);
        $stmt_daily_profits->execute();
        $result_daily_profits = $stmt_daily_profits->get_result();

        while ($rental_data = $result_daily_profits->fetch_assoc()) {
            $plan_specific_profit_percentage = (float)($rental_data['daily_profit_percentage_at_purchase'] ?? 0);
            $claimable_amount_profit = $rental_data['rental_fee'] * $plan_specific_profit_percentage;
            $days_remaining = $rental_data['total_rental_days'] - $rental_data['days_profit_claimed'];
            
            $can_claim_today_based_on_date = true; // Assume true, SQL already filters for this
            $can_claim_today_based_on_weekday = $is_weekday;

            $daily_profit_earnings[] = [
                'purchased_ticket_id' => $rental_data['purchased_ticket_id'],
                'plan_name'           => $rental_data['plan_name'],
                'claimable_amount'    => $claimable_amount_profit,
                'is_claimed_today'    => false,
                'days_remaining'      => max(0, $days_remaining),
                'last_claim_date'     => $rental_data['last_claim_date'],
                'total_rental_days'   => $rental_data['total_rental_days'],
                'can_claim_now'       => $can_claim_today_based_on_date && $can_claim_today_based_on_weekday,
                'daily_profit_percentage' => $plan_specific_profit_percentage * 100
            ];
        }
        $stmt_daily_profits->close();
    } else {
        error_log("Rewards page: Failed to prepare statement for daily profits: " . $conn->error);
        $_SESSION['error_message'] = "Could not load daily profit earnings.";
    }

    // Fetch unclaimed admin-issued rewards
    $stmt_admin_rewards = $conn->prepare("
        SELECT id, reward_type, amount, description, issued_at
        FROM user_rewards
        WHERE user_id = ? AND status = 'unclaimed'
        ORDER BY issued_at DESC
    ");
    if ($stmt_admin_rewards) {
        $stmt_admin_rewards->bind_param("i", $user_id);
        $stmt_admin_rewards->execute();
        $result_admin_rewards = $stmt_admin_rewards->get_result();
        while ($reward_data = $result_admin_rewards->fetch_assoc()) {
            $admin_issued_rewards[] = $reward_data;
        }
        $stmt_admin_rewards->close();
    } else {
        error_log("Rewards page: Failed to prepare statement for admin rewards: " . $conn->error);
        if (!isset($_SESSION['error_message'])) $_SESSION['error_message'] = "Could not load admin-issued rewards.";
        else $_SESSION['error_message'] .= " Also, could not load admin-issued rewards.";
    }

} elseif (!$user_id) {
    $_SESSION['error_message'] = "User not identified. Please login again.";
} elseif (!isset($conn)) {
    $_SESSION['error_message'] = "Database connection error. Earnings cannot be loaded.";
    error_log("Rewards page: Database connection not available.");
}

$rental_days_display = defined('RENTAL_DURATION_DAYS') ? RENTAL_DURATION_DAYS : 'the plan duration';

require_once 'includes/header.php';
?>

<div class="container">
    <h1 class="mb-3">Claim Your Earnings</h1>
    
    <?php display_session_message('error_message', true); ?>
    <?php display_session_message('success_message', true); ?>

    <!-- Section for Daily Mining Profits -->
    <div class="mb-5">
        <h3 class="mb-3">Daily Mining Profits</h3>
        <p class="text-muted mb-2">
            Earn daily profits from your active mining plans. Each plan has its own profit percentage.
            Profits are claimable for <?php echo $rental_days_display; ?> days.
        </p>
        <?php if (!$is_weekday): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle mr-2"></i>
                Daily profits can only be claimed on weekdays (Monday - Friday). Please check back on a weekday.
            </div>
        <?php else: ?>
             <p class="text-muted mb-4">Claim once per active rental plan per day.</p>
        <?php endif; ?>

        <?php if (empty($daily_profit_earnings)): ?>
            <div class="card text-center py-5 shadow-sm">
                <div class="card-body">
                    <i class="fas fa-hammer fa-3x text-muted mb-3"></i>
                    <h4 class="card-title">No Profits Ready to Claim Today</h4>
                    <p class="text-muted">
                        You currently don't have any active mining plans eligible for daily profit claims today,
                        or you've already claimed today's profits. <?php if ($is_weekday) echo "Check back tomorrow or rent a new plan!"; else echo "Remember, claims are only available on weekdays."; ?>
                    </p>
                    <a href="<?php echo BASE_URL; ?>tickets.php" class="btn btn-primary mt-3">Rent a Mining Plan</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($daily_profit_earnings as $earning): ?>
                <div class="col-md-6 col-lg-4 mb-4 d-flex">
                     <div class="card h-100 shadow <?php echo $earning['can_claim_now'] ? 'border-primary' : 'border-secondary opacity-75'; ?>">
                        <div class="card-header d-flex justify-content-between align-items-center <?php echo !$earning['can_claim_now'] ? 'bg-light-subtle' : ''; ?>">
                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($earning['plan_name']); ?></h5>
                            <i class="fas fa-coins <?php echo $earning['can_claim_now'] ? 'text-primary' : 'text-secondary'; ?>"></i>
                        </div>
                        <div class="card-body text-center d-flex flex-column pt-4">
                            <?php if ($earning['can_claim_now']): ?>
                                <p class="display-4 font-weight-bold text-success mb-0">Ksh <?php echo number_format($earning['claimable_amount'], 2); ?></p>
                                <p class="text-muted mb-2"><small>DAILY PROFIT (<?php echo number_format($earning['daily_profit_percentage'], 1); ?>%)</small></p>
                                <p class="text-muted small">Available to claim now</p>
                             <?php else:
                                 $reason = $is_weekday ? "Already claimed today or not yet eligible." : "Claims paused on weekends.";
                                 echo '<div class="alert alert-info small py-2"><i class="fas fa-info-circle mr-1"></i> Not claimable at this moment. ' . $reason . '</div>';
                             endif; ?>

                            <div class="mt-auto">
                                <p class="text-muted small mb-1">
                                    <?php echo max(0, $earning['days_remaining']); ?> / <?php echo htmlspecialchars($earning['total_rental_days']); ?> day(s) of profits remaining.
                                </p>
                                <p class="text-muted small" style="font-size: 0.8em;">
                                    <i class="fas fa-info-circle mr-1"></i> Last claim: <?php echo $earning['last_claim_date'] ? date('M d, Y H:i', strtotime($earning['last_claim_date'])) : 'Never'; ?>
                                </p>
                                <form action="<?php echo BASE_URL; ?>actions/claim_reward_action.php" method="POST" class="d-grid">
                                    <input type="hidden" name="purchased_ticket_id" value="<?php echo htmlspecialchars($earning['purchased_ticket_id']); ?>">
                                    <?php generate_csrf_token_field(); ?>
                                    <button type="submit" class="btn btn-primary btn-block"
                                            <?php echo !$earning['can_claim_now'] ? 'disabled' : ''; ?>>
                                        <?php
                                        if ($earning['can_claim_now']) echo '<i class="fas fa-hand-holding-usd mr-1"></i> Claim Ksh ' . number_format($earning['claimable_amount'], 2);
                                        else echo 'Claim';
                                        ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <hr class="my-5">

    <!-- Section for Admin-Issued Rewards -->
    <div>
        <h3 class="mb-3">Admin-Issued Rewards & Bonuses</h3>
        <p class="text-muted mb-4">
            Claim special rewards or bonuses issued by the admin.
        </p>
        <?php if (empty($admin_issued_rewards)): ?>
            <div class="card text-center py-5 shadow-sm">
                <div class="card-body">
                    <i class="fas fa-gift fa-3x text-muted mb-3"></i>
                    <h4 class="card-title">No Special Rewards Available</h4>
                    <p class="text-muted">
                        You currently don't have any admin-issued rewards to claim.
                    </p>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($admin_issued_rewards as $reward): ?>
                <div class="col-md-6 col-lg-4 mb-4 d-flex">
                     <div class="card h-100 shadow border-info">
                        <div class="card-header bg-info-light d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0 text-info">
                                <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $reward['reward_type']))); ?>
                            </h5>
                            <i class="fas fa-award text-info"></i>
                        </div>
                        <div class="card-body text-center d-flex flex-column pt-4">
                            <p class="display-4 font-weight-bold text-success mb-0">Ksh <?php echo number_format($reward['amount'], 2); ?></p>
                            <p class="text-muted mb-2"><small><?php echo htmlspecialchars($reward['description']); ?></small></p>
                            <p class="text-muted small">Issued on: <?php echo date('M d, Y', strtotime($reward['issued_at'])); ?></p>
                            
                            <div class="mt-auto">
                                <form action="<?php echo BASE_URL; ?>actions/claim_specific_reward_action.php" method="POST" class="d-grid">
                                    <input type="hidden" name="user_reward_id" value="<?php echo htmlspecialchars($reward['id']); ?>">
                                    <?php generate_csrf_token_field(); ?>
                                    <button type="submit" class="btn btn-info btn-block">
                                        <i class="fas fa-hand-holding-usd mr-1"></i> Claim Reward
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
