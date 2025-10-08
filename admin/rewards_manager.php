<?php
$page_title = "Manage User Rewards";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$ticket_levels = [];
$stmt_levels = $conn->prepare("SELECT id, name FROM ticket_levels WHERE is_active = 1 ORDER BY name ASC");
if ($stmt_levels) {
    $stmt_levels->execute();
    $result_levels = $stmt_levels->get_result();
    while ($row = $result_levels->fetch_assoc()) {
        $ticket_levels[] = $row;
    }
    $stmt_levels->close();
} else {
    $_SESSION['error_message'] = "Could not load mining plan levels: " . $conn->error;
}


require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <h1 class="mb-4">Manage User Rewards</h1>
    <p class="text-muted mb-3">Distribute rewards to users based on specific criteria. Rewards are made available for users to claim on their "Claim Earnings" page.</p>

    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">Distribute Rewards</h5>
        </div>
        <div class="card-body">
            <form action="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/admin_manage_rewards_action.php" method="POST" id="rewardsForm">
                <?php generate_csrf_token_field(); ?>

                <div class="form-group">
                    <label for="reward_criteria"><strong>Reward Criteria:</strong></label>
                    <select class="form-control" id="reward_criteria" name="reward_criteria" required>
                        <option value="">-- Select Criteria --</option>
                        <option value="min_referrals">Users with Minimum Referrals</option>
                        <option value="active_plan">Users with Specific Active Mining Plan</option>
                        <option value="specific_user">Specific User</option>
                        <option value="all_users">All Registered Users (Role: USER)</option>
                        <option value="all_active_investors">All Users with Any Active Plan</option>
                    </select>
                </div>

                <div id="criteria_min_referrals_fields" class="criteria-fields" style="display:none;">
                    <div class="form-group">
                        <label for="min_referrals_count">Minimum Referrals Count:</label>
                        <input type="number" class="form-control" id="min_referrals_count" name="min_referrals_count" min="1" value="10">
                    </div>
                </div>

                <div id="criteria_active_plan_fields" class="criteria-fields" style="display:none;">
                    <div class="form-group">
                        <label for="ticket_level_id_criteria">Select Mining Plan:</label>
                        <select class="form-control" id="ticket_level_id_criteria" name="ticket_level_id_criteria">
                            <option value="">-- Select Plan --</option>
                            <?php foreach ($ticket_levels as $level): ?>
                                <option value="<?php echo htmlspecialchars($level['id'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($level['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div id="criteria_specific_user_fields" class="criteria-fields" style="display:none;">
                    <div class="form-group">
                        <label for="user_identifier_criteria">User Email or Referral Code:</label>
                        <input type="text" class="form-control" id="user_identifier_criteria" name="user_identifier_criteria" placeholder="Enter email or referral code">
                    </div>
                </div>

                <!-- No specific fields for all_users or all_active_investors -->
                <div id="criteria_all_users_fields" class="criteria-fields" style="display:none;">
                     <p class="text-info small"><i class="fas fa-info-circle mr-1"></i>This will target all users with the 'USER' role.</p>
                </div>
                <div id="criteria_all_active_investors_fields" class="criteria-fields" style="display:none;">
                     <p class="text-info small"><i class="fas fa-info-circle mr-1"></i>This will target all users who have at least one 'active' mining plan.</p>
                </div>


                <hr>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="reward_amount"><strong>Reward Amount (Ksh):</strong></label>
                        <input type="number" class="form-control" id="reward_amount" name="reward_amount" step="0.01" min="1" required placeholder="e.g., 100">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="reward_description">Reward Description (Optional):</label>
                        <input type="text" class="form-control" id="reward_description" name="reward_description" placeholder="e.g., Bonus for loyal users">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg mt-3" onclick="return confirm('Are you sure you want to distribute these rewards? This action cannot be easily undone.');">
                    <i class="fas fa-gift mr-2"></i>Distribute Rewards
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const criteriaSelect = document.getElementById('reward_criteria');
    const allCriteriaFields = document.querySelectorAll('.criteria-fields');
    const form = document.getElementById('rewardsForm');

    function toggleCriteriaFields() {
        const selectedValue = criteriaSelect.value;
        allCriteriaFields.forEach(fieldDiv => {
            fieldDiv.style.display = 'none';
            // Remove required attribute from all hidden inputs/selects within these divs
            fieldDiv.querySelectorAll('input, select').forEach(input => input.required = false);
        });

        if (selectedValue) {
            const fieldsToShow = document.getElementById(`criteria_${selectedValue}_fields`);
            if (fieldsToShow) {
                fieldsToShow.style.display = 'block';
                // Add required attribute to specific inputs if they are now visible AND part of that criteria
                if (selectedValue === 'min_referrals') {
                    document.getElementById('min_referrals_count').required = true;
                } else if (selectedValue === 'active_plan') {
                    document.getElementById('ticket_level_id_criteria').required = true;
                } else if (selectedValue === 'specific_user') {
                    document.getElementById('user_identifier_criteria').required = true;
                }
                // all_users and all_active_investors don't have specific required inputs in their divs
            }
        }
    }

    criteriaSelect.addEventListener('change', toggleCriteriaFields);
    toggleCriteriaFields(); // Initial call

    form.addEventListener('submit', function(e) {
        const rewardAmountInput = document.getElementById('reward_amount');
        if (parseFloat(rewardAmountInput.value) <= 0) {
            alert('Reward amount must be greater than 0.');
            rewardAmountInput.focus();
            e.preventDefault();
            return false;
        }
        const selectedCriteria = criteriaSelect.value;
        if (!selectedCriteria) {
            alert('Please select a reward criteria.');
            criteriaSelect.focus();
            e.preventDefault();
            return false;
        }
        // Specific validation for required fields based on criteria
        if (selectedCriteria === 'min_referrals' && !document.getElementById('min_referrals_count').value) {
            alert('Please enter the minimum referrals count.');
            document.getElementById('min_referrals_count').focus();
            e.preventDefault(); return false;
        }
        if (selectedCriteria === 'active_plan' && !document.getElementById('ticket_level_id_criteria').value) {
            alert('Please select a mining plan.');
            document.getElementById('ticket_level_id_criteria').focus();
            e.preventDefault(); return false;
        }
        if (selectedCriteria === 'specific_user' && !document.getElementById('user_identifier_criteria').value.trim()) {
            alert('Please enter a user email or referral code.');
            document.getElementById('user_identifier_criteria').focus();
            e.preventDefault(); return false;
        }
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
