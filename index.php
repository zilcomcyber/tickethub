<?php
require_once 'config.php'; // Ensures APP_NAME and other constants are defined first
$page_title = APP_NAME . " - Rent Mining Power & Earn";
require_once 'db.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';

$featured_mining_plans = [];
if (isset($conn)) {
    // Fetch 'Pro' category plans for the homepage
    $stmt_featured = $conn->prepare("SELECT id, name, price, daily_profit_percentage, description, features_json, icon_class, category FROM ticket_levels WHERE is_active = 1 AND category = 'Pro' ORDER BY price ASC LIMIT 4");
    if ($stmt_featured) {
        $stmt_featured->execute();
        $result_featured = $stmt_featured->get_result();
        while ($row = $result_featured->fetch_assoc()) {
            $row['features'] = json_decode($row['features_json'] ?? '[]', true);
            if (!is_array($row['features'])) $row['features'] = [];
            $row['tag_text'] = strtoupper($row['category'] ?? 'PRO'); // Default tag for Pro
            $featured_mining_plans[] = $row;
        }
        $stmt_featured->close();
    } else {
        error_log("Index page: Failed to prepare statement for featured plans: " . $conn->error);
    }
}

$current_user_net_wallet_balance_idx = 0; // This will be the net available balance for modal
if (is_logged_in()) {
    $current_user_id_for_balance_idx = get_current_user_id();
    
    // Fetch current balances
    $stmt_bal_idx = $conn->prepare("SELECT commission_balance, coin_balance FROM users WHERE id = ?");
    $current_commission_balance_idx_calc = 0;
    $current_coin_balance_idx_calc = 0;
    if ($stmt_bal_idx) {
        $stmt_bal_idx->bind_param("i", $current_user_id_for_balance_idx);
        $stmt_bal_idx->execute();
        $res_bal_idx = $stmt_bal_idx->get_result()->fetch_assoc();
        if ($res_bal_idx) {
            $current_commission_balance_idx_calc = (float)$res_bal_idx['commission_balance'];
            $current_coin_balance_idx_calc = (float)$res_bal_idx['coin_balance'];
        }
        $stmt_bal_idx->close();
    }

    // Fetch sum of pending/approved withdrawals
    $sum_pending_approved_withdrawals_idx_calc = 0;
    $stmt_sum_pending_wd_idx = $conn->prepare("SELECT SUM(total_amount) as total FROM withdrawal_requests WHERE user_id = ? AND status IN ('pending', 'approved')");
    if ($stmt_sum_pending_wd_idx) {
        $stmt_sum_pending_wd_idx->bind_param("i", $current_user_id_for_balance_idx);
        $stmt_sum_pending_wd_idx->execute();
        $sum_pending_wd_res_idx = $stmt_sum_pending_wd_idx->get_result()->fetch_assoc();
        $sum_pending_approved_withdrawals_idx_calc = (float)($sum_pending_wd_res_idx['total'] ?? 0);
        $stmt_sum_pending_wd_idx->close();
    }

    // Fetch sum of awaiting wallet purchases
    $sum_awaiting_wallet_purchases_idx_calc = 0;
    $stmt_sum_awaiting_wallet_idx = $conn->prepare("SELECT SUM(amount_paid) as total FROM purchased_tickets WHERE user_id = ? AND status = 'awaiting' AND mpesa_transaction_code LIKE 'WLT%'");
    if ($stmt_sum_awaiting_wallet_idx) {
        $stmt_sum_awaiting_wallet_idx->bind_param("i", $current_user_id_for_balance_idx);
        $stmt_sum_awaiting_wallet_idx->execute();
        $res_awaiting_wallet_idx = $stmt_sum_awaiting_wallet_idx->get_result()->fetch_assoc();
        $sum_awaiting_wallet_purchases_idx_calc = (float)($res_awaiting_wallet_idx['total'] ?? 0);
        $stmt_sum_awaiting_wallet_idx->close();
    }
    
    $gross_wallet_balance_idx = $current_commission_balance_idx_calc + $current_coin_balance_idx_calc;
    $total_commitments_idx = $sum_pending_approved_withdrawals_idx_calc + $sum_awaiting_wallet_purchases_idx_calc;
    $current_user_net_wallet_balance_idx = max(0, $gross_wallet_balance_idx - $total_commitments_idx);
}
?>

<section class="hero">
  <div class="container">
    <h2>Rent Bitcoin Mining Power with <span class="text-yellow"><?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></span> & Earn!</h2>
    <p>Rent mining plans, refer friends, and earn referral commissions plus daily mining profits.</p>
    <div class="buttons">
      <a href="#featured-plans-section" class="btn browse-tickets">Browse Mining Plans</a>
      <a href="<?php echo BASE_URL; ?>signup.php" class="btn join-now">Join Now</a>
    </div>
  </div>
</section>

<section class="how-it-works">
  <div class="container">
    <h2 class="section-title text-center">How It Works</h2>
    <p class="section-subtitle text-center">Simple steps to start earning passive income with <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></p>
    <div class="row steps">
      <div class="col-md-4 mb-4 d-flex">
        <div class="card step-card h-100 shadow-sm">
            <div class="card-body text-center">
                <div class="step-number-circle">1</div>
                <h3 class="step-title">Rent a Plan</h3>
                <p class="step-description">Choose a mining plan that fits your budget and goals from our selection.</p>
            </div>
        </div>
      </div>
      <div class="col-md-4 mb-4 d-flex">
        <div class="card step-card h-100 shadow-sm">
            <div class="card-body text-center">
                 <div class="step-number-circle">2</div>
                <h3 class="step-title">Refer Friends</h3>
                <p class="step-description">Share your unique referral link. Earn <?php echo (defined('REFERRAL_COMMISSION_RATE') ? (REFERRAL_COMMISSION_RATE * 100) . '%' : 'N/A'); ?> when they rent a plan.</p>
            </div>
        </div>
      </div>
      <div class="col-md-4 mb-4 d-flex">
        <div class="card step-card h-100 shadow-sm">
            <div class="card-body text-center">
                <div class="step-number-circle">3</div>
                <h3 class="step-title">Earn Daily</h3>
                <p class="step-description">Receive daily mining profits based on your rented plan and claim referral commissions.</p>
            </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="tickets-section" id="featured-plans-section">
  <div class="container">
    <h2 class="section-title text-center">Featured Pro Mining Plans</h2>
    <p class="section-subtitle text-center">Our most popular plans for experienced miners</p>
    <div class="row ticket-cards justify-content-center">
      <?php if (empty($featured_mining_plans)): ?>
        <div class="col-12">
            <p class="text-center text-muted">No featured mining plans available at the moment. Please check back soon!</p>
        </div>
      <?php else: ?>
        <?php foreach ($featured_mining_plans as $plan):
                $plan_name_lower = strtolower($plan['name']);
                $header_extra_class = 'plan-default'; // Default
                 if (strpos($plan_name_lower, 'gold') !== false) { $header_extra_class = 'plan-gold'; }
                 elseif (strpos($plan_name_lower, 'silver') !== false) { $header_extra_class = 'plan-silver'; }
                 elseif (strpos($plan_name_lower, 'bronze') !== false) { $header_extra_class = 'plan-bronze'; }
                 elseif (strpos($plan_name_lower, 'platinum') !== false) { $header_extra_class = 'plan-platinum'; }
        ?>
        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-4 d-flex featured-ticket-col">
            <div class="card h-100 w-100 ticket-card-homepage <?php echo $header_extra_class; ?>-card">
                <div class="ticket-card-header <?php echo $header_extra_class; ?>">
                    <div class="ticket-name-tag-group">
                        <h3 class="ticket-title"><?php echo htmlspecialchars($plan['name']); ?></h3>
                        <span class="ticket-tag"><?php echo htmlspecialchars($plan['tag_text']); ?></span>
                    </div>
                     <p class="ticket-description-preview"><?php echo htmlspecialchars(substr($plan['description'] ?? '', 0, 60) . (strlen($plan['description'] ?? '') > 60 ? '...' : '')); ?></p>
                </div>
                <div class="ticket-card-content">
                    <div class="ticket-price-display">
                        <span>KSh <?php echo number_format($plan['price'], 0); ?></span>
                    </div>
                    <p class="text-center text-muted small mb-2">Daily Profit: <?php echo number_format($plan['daily_profit_percentage'] * 100, 1); ?>% for <?php echo RENTAL_DURATION_DAYS; ?> days</p>
                    <ul class="ticket-features">
                      <?php
                      if (empty($plan['features'])) {
                           echo '<li><small class="text-muted">Plan details available on selection.</small></li>';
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
                    <button type="button" class="btn btn-buy-ticket homepage-buy-ticket-btn"
                            data-toggle="modal" data-target="#purchaseModal"
                            data-ticket-id="<?php echo htmlspecialchars($plan['id']); ?>"
                            data-ticket-name="<?php echo htmlspecialchars($plan['name']); ?>"
                            data-ticket-price="<?php echo htmlspecialchars($plan['price']); ?>"
                            data-is-logged-in="<?php echo is_logged_in() ? 'true' : 'false'; ?>"
                            data-login-url="<?php echo BASE_URL . 'login.php'; ?>"
                            data-user-wallet-balance="<?php echo is_logged_in() ? $current_user_net_wallet_balance_idx : '0'; ?>">
                        Rent Plan
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="text-center mt-4">
        <a href="<?php echo BASE_URL; ?>tickets.php" class="btn primary view-all-tickets-btn">View All Plans</a>
    </div>
  </div>
</section>

<section class="benefits">
  <div class="container">
    <h2 class="section-title text-center">Benefits of Our Program</h2>
    <p class="section-subtitle text-center">Join our community and enjoy these amazing benefits</p>
    <div class="row">
        <div class="col-md-6 col-lg-3 mb-4 d-flex">
            <div class="benefit-card">
                 <h3 style="color: var(--accent-color-yellow);"><?php echo (defined('REFERRAL_COMMISSION_RATE') ? (REFERRAL_COMMISSION_RATE * 100) . '%' : 'N/A'); ?> Referral Commission</h3>
                 <p>Earn commission on every mining plan rented through your referral link.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4 d-flex">
            <div class="benefit-card">
                 <h3 style="color: var(--accent-color-yellow);">Daily Mining Profits</h3>
                 <p>Receive daily earnings based on your plan's hash power, distributed over <?php echo defined('RENTAL_DURATION_DAYS') ? RENTAL_DURATION_DAYS : 'N/A'; ?> days.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4 d-flex">
            <div class="benefit-card">
                 <h3 style="color: var(--accent-color-yellow);">Easy Withdrawals</h3>
                 <p>Request withdrawals of your commissions and earnings once your balance reaches <?php echo defined('MIN_WITHDRAWAL_AMOUNT') ? 'Ksh '.MIN_WITHDRAWAL_AMOUNT : 'the minimum threshold'; ?>.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3 mb-4 d-flex">
             <div class="benefit-card">
                 <h3 style="color: var(--accent-color-yellow);">Simplified Mining</h3>
                <p>Access Bitcoin mining potential without the complexity of managing hardware.</p>
            </div>
        </div>
    </div>
  </div>
</section>

<section class="cta">
  <div class="container-fluid px-lg-5">
    <div class="cta-content-box">
      <h2 class="section-title">Ready to Start Mining?</h2>
      <p class="section-subtitle">Join <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> today, rent your first mining plan, and start earning passive income through Bitcoin mining and referrals.</p>
      <div class="buttons">
          <a href="<?php echo BASE_URL; ?>signup.php" class="btn btn-cta-create-account">Create Account</a>
          <a href="#featured-plans-section" class="btn btn-cta-browse-tickets">Browse Mining Plans</a>
      </div>
    </div>
  </div>
</section>

<?php
require_once 'includes/footer.php';
?>
