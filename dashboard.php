<?php
$page_title = "Dashboard";
require_once 'config.php';
require_once 'includes/auth.php';
require_login(); // Ensure user is logged in
require_once 'db.php'; // Ensure DB connection

// Fetch user-specific data from DB
$user_id = get_current_user_id();
$user_data = null;
$active_rentals_for_claim_count = 0; 

if ($user_id && isset($conn)) {
    // Fetch core user data including commission_on_hold
    $stmt = $conn->prepare("SELECT email, commission_balance, commission_on_hold, coin_balance, total_spent, referral_code FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();
    } else {
        error_log("Failed to prepare statement for user data: " . $conn->error);
    }

    // Count active rentals eligible for claim today
    $stmt_claimable = $conn->prepare("
        SELECT COUNT(id) as active_rentals
        FROM purchased_tickets
        WHERE user_id = ?
          AND status = 'active'
          AND is_active_for_coins = 1
          AND coin_reward_end_date > NOW()
          AND days_coins_claimed < total_coin_days
          AND (last_claim_date IS NULL OR DATE(last_claim_date) < CURDATE())
    ");
    if ($stmt_claimable) {
        $stmt_claimable->bind_param("i", $user_id);
        $stmt_claimable->execute();
        $res_claimable = $stmt_claimable->get_result()->fetch_assoc();
        $active_rentals_for_claim_count = $res_claimable['active_rentals'] ?? 0;
        $stmt_claimable->close();
    } else {
         error_log("Dashboard: Failed to prepare statement for claimable rentals count: " . $conn->error);
    }
}

$referral_code = $user_data['referral_code'] ?? 'N/A';
$referral_link = BASE_URL . 'signup.php?ref=' . urlencode($referral_code);
$commission_balance_display = number_format($user_data['commission_balance'] ?? 0, 2);
$commission_on_hold_value = (float)($user_data['commission_on_hold'] ?? 0);
$commission_on_hold_display = number_format($commission_on_hold_value, 2);
$mining_profit_balance_display = number_format($user_data['coin_balance'] ?? 0, 2);

require_once 'includes/header.php';
?>

<div class="container-fluid"> 
    <div class="row">
        <!-- Spendable Commission Balance -->
        <div class="col-md-6 col-xl-4 mb-4">
            <div class="card dashboard-card shadow h-100">
                <div class="card-body d-flex flex-column">
                     <div class="d-flex justify-content-between align-items-center mb-2">
                         <h5 class="card-title text-muted mb-0">Spendable Commission</h5>
                         <i class="fas fa-user-friends fa-2x text-light"></i>
                     </div>
                     <span class="display-4 text-primary font-weight-bold">Ksh <?php echo $commission_balance_display; ?></span>
                     <a href="<?php echo BASE_URL; ?>wallet.php" class="btn btn-sm btn-outline-primary mt-auto">Withdraw</a>
                </div>
            </div>
        </div>

        <!-- Commission On Hold (if any) -->
        <?php if ($commission_on_hold_value > 0): ?>
        <div class="col-md-6 col-xl-4 mb-4">
            <div class="card dashboard-card shadow border-warning h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="card-title text-warning mb-0">Commission On Hold</h5>
                        <i class="fas fa-pause-circle fa-2x text-light"></i>
                    </div>
                    <span class="display-4 text-warning font-weight-bold">Ksh <?php echo $commission_on_hold_display; ?></span>
                    <small class="text-muted mt-2">This commission will be available once you have an active rental plan. <a href="<?php echo BASE_URL; ?>policies.php#referral_commission_policy" class="text-warning">Learn more</a>.</small>
                </div>
            </div>
        </div>
        <?php endif; ?>


        <!-- Mining Profit Balance -->
        <div class="col-md-6 col-xl-4 mb-4">
            <div class="card dashboard-card shadow h-100">
                 <div class="card-body d-flex flex-column">
                     <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="card-title text-muted mb-0">Mining Profit Balance</h5>
                        <i class="fas fa-coins fa-2x text-light"></i>
                     </div>
                    <span class="display-4 text-primary font-weight-bold">Ksh <?php echo $mining_profit_balance_display; ?></span>
                     <a href="<?php echo BASE_URL; ?>wallet.php" class="btn btn-sm btn-outline-primary mt-auto">Withdraw</a>
                </div>
            </div>
        </div>
        
        <!-- Referral Code -->
        <div class="col-md-6 col-xl-4 mb-4">
            <div class="card dashboard-card shadow h-100">
                 <div class="card-body d-flex flex-column">
                     <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="card-title text-muted mb-0">Referral Code</h5>
                         <i class="fas fa-share-alt fa-2x text-light"></i>
                     </div>
                    <span class="h4 text-primary font-weight-bold"><?php echo htmlspecialchars($referral_code); ?></span>
                     <?php if ($referral_code !== 'N/A'): ?>
                    <div class="mt-2 input-group">
                        <input type="text" class="form-control form-control-sm" id="referralLinkInput" value="<?php echo htmlspecialchars($referral_link); ?>" readonly>
                        <div class="input-group-append">
                            <button class="btn btn-sm btn-outline-secondary copy-btn" type="button" id="copyReferralLinkBtnDashboard" title="Copy link" data-clipboard-target="#referralLinkInput">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                     <small id="copyMessageDashboard" class="form-text text-success copy-feedback" style="display: none; font-size: 0.8em;">Link copied!</small>
                     <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-sm btn-outline-info mt-auto">View Referrals</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <!-- Quick Actions Card -->
        <div class="col-lg-6 mb-4 order-lg-1 order-sm-1"> 
            <div class="card shadow h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <a href="<?php echo BASE_URL; ?>tickets.php" class="btn btn-outline-primary btn-block mb-2"><i class="fas fa-server mr-2"></i>Rent New Mining Plan</a>
                    <a href="<?php echo BASE_URL; ?>wallet.php" class="btn btn-outline-success btn-block mb-2"><i class="fas fa-wallet mr-2"></i>Manage Wallet & Withdraw</a>
                    <a href="<?php echo BASE_URL; ?>referrals.php" class="btn btn-outline-info btn-block"><i class="fas fa-share-alt mr-2"></i>View Referrals</a>
                     <a href="<?php echo BASE_URL; ?>history.php" class="btn btn-outline-secondary btn-block mt-2"><i class="fas fa-history mr-2"></i>Transaction History</a>
                </div>
            </div>
        </div>
        <!-- Claim Daily Profits Card -->
        <div class="col-lg-6 mb-4 order-lg-2 order-sm-2">
            <div class="card shadow bg-primary-light border-primary h-100">
                <div class="card-header bg-transparent border-0">
                    <h5 class="card-title mb-0 text-primary">Claim Your Daily Mining Profits!</h5>
                </div>
                <div class="card-body">
                    <p>You have <strong class="text-primary"><?php echo $active_rentals_for_claim_count; ?> active plan(s)</strong> eligible for profit claims today.</p>
                    <a href="<?php echo BASE_URL; ?>rewards.php" class="btn btn-primary btn-block mt-3"><i class="fas fa-coins mr-2"></i>Go to Earnings Page</a>
                </div>
            </div>
        </div>
    </div>

</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dashboardCopyButton = document.getElementById('copyReferralLinkBtnDashboard');
    const dashboardCopyMessage = document.getElementById('copyMessageDashboard');

    if (dashboardCopyButton && typeof ClipboardJS !== 'undefined') {
        var clipboardDashboard = new ClipboardJS(dashboardCopyButton); 

        clipboardDashboard.on('success', function(e) {
            if (dashboardCopyMessage) {
                dashboardCopyMessage.textContent = 'Link copied!';
                dashboardCopyMessage.className = 'form-text text-success copy-feedback';
                dashboardCopyMessage.style.display = 'block';
                setTimeout(function() {
                    dashboardCopyMessage.style.display = 'none';
                }, 2000);
            }
            e.clearSelection();
        });

        clipboardDashboard.on('error', function(e) {
            console.error('Dashboard: Failed to copy referral link');
            if (dashboardCopyMessage) {
                 dashboardCopyMessage.textContent = 'Failed to copy!';
                 dashboardCopyMessage.className = 'form-text text-danger copy-feedback';
                 dashboardCopyMessage.style.display = 'block';
                setTimeout(function() {
                    dashboardCopyMessage.style.display = 'none';
                    // Reset to original success message text if needed, or just hide
                    // dashboardCopyMessage.textContent = 'Link copied!'; 
                    // dashboardCopyMessage.className = 'form-text text-success copy-feedback';
                }, 3000);
            } else {
                if (window.showCustomMessage) {
                    window.showCustomMessage("Failed to copy link. Please copy manually.", "error");
                } else {
                    alert('Failed to copy link. Please copy manually.');
                }
            }
        });
    }
});
</script>
<?php
require_once 'includes/footer.php';
?>
