<?php
$page_title = "My Referrals";
require_once 'config.php';
require_once 'db.php';
require_once 'includes/auth.php';
require_login();

$user_id = get_current_user_id();
$user_referral_data = null;
$referrals_list = [];
$total_referrals = 0;
$total_commission_earned_from_referrals = 0;

if ($user_id && isset($conn)) {
    // Fetch user's referral code and current commission balance
    $stmt_user = $conn->prepare("SELECT referral_code, commission_balance FROM users WHERE id = ?");
    if ($stmt_user) {
        $stmt_user->bind_param("i", $user_id);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        $user_referral_data = $result_user->fetch_assoc();
        $stmt_user->close();
    } else {
        error_log("Failed to prepare statement for user referral data: " . $conn->error);
    }

    // Fetch users referred by the current user
    $stmt_referrals = $conn->prepare("SELECT email, created_at, total_spent FROM users WHERE referred_by_user_id = ? ORDER BY created_at DESC");
    if ($stmt_referrals) {
        $stmt_referrals->bind_param("i", $user_id);
        $stmt_referrals->execute();
        $result_referrals = $stmt_referrals->get_result();
        while ($row = $result_referrals->fetch_assoc()) {
            $referrals_list[] = $row;
        }
        $total_referrals = count($referrals_list);
        $stmt_referrals->close();
    } else {
        error_log("Failed to prepare statement for referrals list: " . $conn->error);
    }

    // Calculate total commission earned from referral type transactions
    $stmt_commission = $conn->prepare("SELECT SUM(amount) as total_commission FROM transactions WHERE user_id = ? AND type = 'commission_earned' AND status = 'completed'"); // only completed
    if($stmt_commission){
        $stmt_commission->bind_param("i", $user_id);
        $stmt_commission->execute();
        $result_commission = $stmt_commission->get_result()->fetch_assoc();
        $total_commission_earned_from_referrals = $result_commission['total_commission'] ?? 0;
        $stmt_commission->close();
    } else {
        error_log("Failed to prepare statement for total commission: " . $conn->error);
    }
}

$referral_code = $user_referral_data['referral_code'] ?? 'N/A';
$referral_link = BASE_URL . 'signup.php?ref=' . urlencode($referral_code);
$commission_rate_display = defined('REFERRAL_COMMISSION_RATE') ? (REFERRAL_COMMISSION_RATE * 100) . '%' : 'N/A';

require_once 'includes/header.php';
?>

<div class="container">
    <h1 class="mb-4">My Referrals</h1>
    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title">Your Unique Referral Link</h5>
            <p class="text-muted">Share this link with your friends. When they sign up and rent a mining plan, you earn <?php echo $commission_rate_display; ?> commission!</p>
            <?php if ($referral_code !== 'N/A'): ?>
            <div class="input-group mb-3">
                <input type="text" class="form-control" id="referralLinkInput" value="<?php echo htmlspecialchars($referral_link); ?>" readonly>
                <div class="input-group-append">
                    <button class="btn btn-outline-primary copy-btn" type="button" data-clipboard-target="#referralLinkInput" id="copyReferralLinkBtnReferrals">
                        <i class="fas fa-copy mr-1"></i> Copy Link
                    </button>
                </div>
            </div>
            <small id="copyMessageReferrals" class="form-text text-success copy-feedback" style="display: none;">Referral link copied to clipboard!</small>
            <p class="mt-2">Your referral code: <strong class="text-primary"><?php echo htmlspecialchars($referral_code); ?></strong></p>
            <?php else: ?>
            <p class="text-danger">Your referral code is not available. Please contact support if this is an error.</p>
            <?php endif; ?>
            <p class="mt-3 small text-muted">
                Commission Rate: <?php echo $commission_rate_display; ?> on their first eligible plan rental fee (or as per site policy).
                <a href="<?php echo BASE_URL; ?>policies.php#commission_hold">Learn more about commission eligibility</a>.
            </p>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <i class="fas fa-users fa-2x text-info mb-2"></i>
                    <h5 class="card-title text-muted">Total Referrals</h5>
                    <p class="display-4 font-weight-bold"><?php echo number_format($total_referrals); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <i class="fas fa-hand-holding-usd fa-2x text-success mb-2"></i>
                    <h5 class="card-title text-muted">Total Commission Earned (Spendable)</h5>
                    <p class="display-4 font-weight-bold">Ksh <?php echo number_format($total_commission_earned_from_referrals, 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">Referred Users List</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($referrals_list)): ?>
                <div class="text-center p-5">
                    <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                    <p class="text-muted">You haven't referred anyone yet. Share your link to start earning!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>User Email (Masked)</th>
                                <th>Date Joined</th>
                                <th class="text-right">Total Spent on Rentals (Ksh)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($referrals_list as $ref_user):
                                // Basic email masking for privacy
                                $email_parts = explode('@', $ref_user['email']);
                                $masked_email = substr($email_parts[0], 0, 2) . str_repeat('*', max(0, strlen($email_parts[0]) - 4)) . substr($email_parts[0], -2) . '@' . $email_parts[1];
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($masked_email); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($ref_user['created_at'])); ?></td>
                                    <td class="text-right"><?php echo number_format($ref_user['total_spent'] ?? 0, 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!empty($referrals_list)): ?>
        <div class="card-footer text-muted small">
            Displaying <?php echo count($referrals_list); ?> referred user(s).
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
// No $conn->close() here
require_once 'includes/footer.php'; // ClipboardJS is loaded in footer via main.js
?>