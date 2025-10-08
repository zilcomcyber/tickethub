<?php
$page_title = "Confirm Wallet Payments";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$searched_code = ''; // Can be M-Pesa or Wallet Ref
$found_rental_data = null;
$search_error_message = '';
$search_info_message = '';
$search_success_message = '';
$result_count = 0;
$is_wallet_purchase_search = false;
$original_plan_price_for_display = 0; // To compare with admin input for M-Pesa

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search_code'])) {
    $searched_code = strtoupper(trim($_GET['search_code']));

    if (empty($searched_code)) {
        $search_error_message = "Transaction/Reference code to search cannot be empty.";
    } elseif (!preg_match('/^[A-Z0-9_]{10,40}$/', $searched_code)) { 
        $search_error_message = "Invalid Transaction/Reference Code format for search: " . htmlspecialchars($searched_code, ENT_QUOTES, 'UTF-8') . ". Expected format e.g., RG823ABCDE or WLTXXXXXXX.";
    } else {
        $is_wallet_purchase_search = (strpos($searched_code, 'WLT') === 0 && strlen($searched_code) === 10);

        // Fetch associated plan's default price for comparison if it's an M-Pesa search
        // And also fetch the stored daily_profit_percentage_at_purchase for context
        $sql_search = "SELECT pt.*, u.email as user_email, tl.price as ticket_level_default_price
                       FROM purchased_tickets pt 
                       JOIN users u ON pt.user_id = u.id 
                       LEFT JOIN ticket_levels tl ON pt.ticket_level_id = tl.id
                       WHERE pt.mpesa_transaction_code = ? AND pt.status = 'awaiting' 
                       LIMIT 1";
        $stmt_search = $conn->prepare($sql_search);
        
        if ($stmt_search) {
            $stmt_search->bind_param("s", $searched_code);
            if ($stmt_search->execute()) {
                $result_search = $stmt_search->get_result();
                if ($rental = $result_search->fetch_assoc()) {
                    $found_rental_data = $rental;
                    $result_count = 1;
                    $purchase_type_display = $is_wallet_purchase_search ? "Wallet Purchase Request" : "M-Pesa Payment";
                    $search_success_message = "1 matching 'awaiting' record ($purchase_type_display) found for code <strong>" . htmlspecialchars($searched_code, ENT_QUOTES, 'UTF-8') . "</strong>.";
                    $original_plan_price_for_display = $found_rental_data['ticket_level_default_price'] ?? $found_rental_data['amount_paid']; // Fallback if join fails
                } else {
                    $stmt_check_other_status = $conn->prepare("SELECT id, status FROM purchased_tickets WHERE mpesa_transaction_code = ? LIMIT 1");
                    if ($stmt_check_other_status) {
                        $stmt_check_other_status->bind_param("s", $searched_code);
                        $stmt_check_other_status->execute();
                        $other_status_result = $stmt_check_other_status->get_result()->fetch_assoc();
                        $stmt_check_other_status->close();

                        if ($other_status_result) {
                            $search_info_message = "A rental record (ID: " . htmlspecialchars($other_status_result['id'], ENT_QUOTES, 'UTF-8') . ") with code '" . htmlspecialchars($searched_code, ENT_QUOTES, 'UTF-8') . "' was found, but its status is '" . htmlspecialchars($other_status_result['status'] ?: 'Not Set', ENT_QUOTES, 'UTF-8') . "'. Only 'awaiting' rentals can be confirmed here.";
                        } else {
                            $search_info_message = "No rental record found at all for code '" . htmlspecialchars($searched_code, ENT_QUOTES, 'UTF-8') . "'. Please verify the code.";
                        }
                    } else {
                         $search_error_message = "Database error during status check: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8');
                    }
                }
            } else {
                 $search_error_message = "Database error executing search: " . htmlspecialchars($stmt_search->error, ENT_QUOTES, 'UTF-8');
            }
            $stmt_search->close();
        } else {
            $search_error_message = "Database error preparing search: " . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3">Confirm Wallet Payments</h1>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Search by Wallet Reference</h5>
        </div>
        <div class="card-body">
             <p class="text-muted small">
               Enter the Wallet Purchase Reference (e.g., WLTXXXXXXX) to find the 'awaiting' record. M-Pesa direct payments are automatically confirmed.
            </p>
            <form method="GET" action="" id="searchForm">
                <div class="form-group">
                    <label for="search_code_input" class="sr-only">Transaction Code / Wallet Reference:</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="search_code_input" name="search_code" value="<?php echo htmlspecialchars($searched_code, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter WLTXXXXXXX" required pattern="^WLT[A-Z0-9]{7}$" title="Enter Wallet Reference (e.g., WLTXXXXXXX)">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary" id="clearSearchForm" title="Clear Search Field">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-2"></i>Search
                </button>
            </form>
            
            <?php if ($search_error_message): ?><div class="alert alert-danger mt-3"><?php echo $search_error_message; ?></div><?php endif; ?>
            <?php if ($search_info_message && !$search_success_message): ?><div class="alert alert-info mt-3"><?php echo $search_info_message; ?></div><?php endif; ?>
            <?php if ($search_success_message): ?><div class="alert alert-success mt-3"><?php echo $search_success_message; ?></div><?php endif; ?>

        </div>
    </div>

    <?php if ($found_rental_data):
        $is_wallet_confirm = (strpos($found_rental_data['mpesa_transaction_code'], 'WLT') === 0);
    ?>
    <div class="card shadow-sm">
        <div class="card-header <?php echo $is_wallet_confirm ? 'bg-info text-white' : 'bg-success text-white'; ?>">
            <h5 class="card-title mb-0">Matching 'Awaiting' <?php echo $is_wallet_confirm ? "Wallet Purchase" : "M-Pesa Payment"; ?> Found</h5>
        </div>
        <div class="card-body">
            <p><strong>Rental ID:</strong> #<?php echo htmlspecialchars($found_rental_data['id'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>User Email:</strong> <?php echo htmlspecialchars($found_rental_data['user_email'], ENT_QUOTES, 'UTF-8'); ?> (User ID: <?php echo htmlspecialchars($found_rental_data['user_id'], ENT_QUOTES, 'UTF-8'); ?>)</p>
            <p><strong>Plan Name:</strong> <?php echo htmlspecialchars($found_rental_data['ticket_level_name'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>Plan Price (at time of request):</strong> Ksh <?php echo number_format($found_rental_data['amount_paid'], 2); ?></p>
            <?php if (!$is_wallet_confirm && abs((float)$found_rental_data['amount_paid'] - (float)$original_plan_price_for_display) > 0.01 ): ?>
                <p class="text-warning"><small>Note: Plan's current default price is Ksh <?php echo number_format($original_plan_price_for_display, 2); ?>, but user requested with Ksh <?php echo number_format($found_rental_data['amount_paid'], 2); ?>.</small></p>
            <?php endif; ?>
            <p><strong>Reference Code:</strong> <span class="badge badge-secondary"><?php echo htmlspecialchars($found_rental_data['mpesa_transaction_code'], ENT_QUOTES, 'UTF-8'); ?></span></p>
            <p><strong>Rental Request Date:</strong> <?php echo date('M d, Y H:i', strtotime($found_rental_data['purchase_date'])); ?></p>
            <p><strong>Current Status:</strong> <span class="badge badge-warning text-dark"><?php echo htmlspecialchars($found_rental_data['status'], ENT_QUOTES, 'UTF-8'); ?></span></p>
            <p><strong>Stored Profit % (at purchase time):</strong> <?php echo number_format((float)($found_rental_data['daily_profit_percentage_at_purchase'] ?? 0) * 100, 1); ?>%</p>

            <hr/>
             <?php if ($is_wallet_confirm): ?>
                <p class="text-info font-weight-bold">This is a wallet purchase request. Confirming will deduct the plan price (Ksh <?php echo number_format($found_rental_data['amount_paid'], 2); ?>) from the user's wallet balance and activate the plan.</p>
            <?php else: // M-Pesa ?>
                <p class="text-danger font-weight-bold">For M-Pesa: Please verify that the M-Pesa code you received matches the code submitted by the user and that the amount is correct before confirming.</p>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/admin_confirm_deposit_action.php" method="POST" id="confirmDepositForm" onsubmit="return confirm('Are you sure you want to confirm this <?php echo $is_wallet_confirm ? "wallet purchase" : "payment"; ?>? This will activate the rental plan and enable earnings.');">
                <?php generate_csrf_token_field(); ?>
                <input type="hidden" name="purchased_ticket_id" value="<?php echo htmlspecialchars($found_rental_data['id'], ENT_QUOTES, 'UTF-8'); ?>">
                
                <?php if (!$is_wallet_confirm): // Only show amount override for M-Pesa ?>
                <div class="form-group">
                    <label for="actual_amount_received"><strong>Actual Amount Received (Ksh):</strong></label>
                    <input type="number" step="0.01" class="form-control form-control-sm" id="actual_amount_received" name="actual_amount_received" value="<?php echo htmlspecialchars($found_rental_data['amount_paid'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    <small class="form-text text-muted">Default is plan price at time of user request. Modify if the user sent a different amount. This will be the new base for profit calculations.</small>
                </div>
                <div class="form-group" id="discrepancy_rate_group" style="display:none;">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="apply_discrepancy_rate" name="apply_discrepancy_rate">
                        <label class="form-check-label" for="apply_discrepancy_rate">
                            Apply Discrepancy Profit Rate (2%) due to payment shortfall?
                        </label>
                         <small class="form-text text-muted">Check this if the amount received is less than the original plan price and you want to apply a lower profit rate for this specific rental.</small>
                    </div>
                </div>
                <?php endif; ?>

                <div class="form-group">
                     <label for="admin_notes">Admin Notes (Optional):</label>
                     <textarea name="admin_notes" id="admin_notes" class="form-control form-control-sm" rows="2" placeholder="e.g., Verified payment. Amount confirmed."></textarea>
                </div>
                <button type="submit" class="btn <?php echo $is_wallet_confirm ? 'btn-info' : 'btn-success'; ?> btn-lg">
                    <i class="fas fa-check-circle mr-2"></i>Confirm This <?php echo $is_wallet_confirm ? "Wallet Purchase" : "Payment"; ?>
                </button>
                 <a href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/confirm_deposit_search.php" class="btn btn-secondary ml-2">Cancel / New Search</a>
            </form>
        </div>
    </div>
    <?php elseif ($searched_code && !$search_error_message && !$search_info_message && !$search_success_message): ?>
         <div class="alert alert-warning mt-3">
            <i class="fas fa-exclamation-triangle mr-2"></i>No 'awaiting' rental records found matching the code: <strong><?php echo htmlspecialchars($searched_code, ENT_QUOTES, 'UTF-8'); ?></strong>. Please double-check the code and ensure the purchase was submitted correctly with 'awaiting' status.
        </div>
    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
   const searchInput = document.getElementById('search_code_input');
    const clearButton = document.getElementById('clearSearchForm');
    const searchForm = document.getElementById('searchForm');

    if (clearButton && searchInput) {
        clearButton.addEventListener('click', function() {
            searchInput.value = '';
            searchInput.focus();
            window.location.href = '<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/confirm_deposit_search.php';
        });
    }
    if(searchForm && searchInput){
        searchForm.addEventListener('submit', function(event){
            const pattern = /^WLT[A-Z0-9]{7}$/; 
            if(!searchInput.checkValidity() || !pattern.test(searchInput.value)){
                 if(searchInput.reportValidity){
                    searchInput.reportValidity();
                 }
                 event.preventDefault(); 
            } else {
                 searchInput.value = searchInput.value.toUpperCase(); 
            }
        });
    }

    <?php if ($found_rental_data && !$is_wallet_confirm): ?>
    const actualAmountInput = document.getElementById('actual_amount_received');
    const discrepancyRateGroup = document.getElementById('discrepancy_rate_group');
    const originalPlanPrice = parseFloat(<?php echo json_encode($original_plan_price_for_display); ?>) || 0;

    function toggleDiscrepancyCheckbox() {
        if (actualAmountInput && discrepancyRateGroup && originalPlanPrice > 0) {
            const actualAmount = parseFloat(actualAmountInput.value);
            if (!isNaN(actualAmount) && actualAmount < originalPlanPrice) {
                discrepancyRateGroup.style.display = 'block';
            } else {
                discrepancyRateGroup.style.display = 'none';
                document.getElementById('apply_discrepancy_rate').checked = false; // Uncheck if not applicable
            }
        }
    }

    if (actualAmountInput) {
        actualAmountInput.addEventListener('input', toggleDiscrepancyCheckbox);
        actualAmountInput.addEventListener('change', toggleDiscrepancyCheckbox);
        toggleDiscrepancyCheckbox(); // Initial check on page load
    }
    <?php endif; ?>

});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>