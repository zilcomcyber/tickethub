<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = "Invalid request method.";
    header('Location: ' . BASE_URL . 'admin/rewards_manager.php');
    exit();
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $_SESSION['error_message'] = "Invalid CSRF token. Please try again.";
    header('Location: ' . BASE_URL . 'admin/rewards_manager.php');
    exit();
}

$reward_criteria = trim($_POST['reward_criteria'] ?? '');
$reward_amount = filter_input(INPUT_POST, 'reward_amount', FILTER_VALIDATE_FLOAT);
$reward_description_input = trim($_POST['reward_description'] ?? '');
$admin_user_id = get_current_user_id();
$user_ids_to_reward = [];
$criteria_display_name = ''; // For success/info messages

if (empty($reward_criteria) || $reward_amount === false || $reward_amount <= 0) {
    $_SESSION['error_message'] = "Reward criteria and a valid positive reward amount are required.";
    header('Location: ' . BASE_URL . 'admin/rewards_manager.php');
    exit();
}

$conn->begin_transaction();
try {
    // Determine users to reward based on criteria
    switch ($reward_criteria) {
        case 'min_referrals':
            $min_referrals_count = filter_input(INPUT_POST, 'min_referrals_count', FILTER_VALIDATE_INT);
            if ($min_referrals_count === false || $min_referrals_count < 1) {
                throw new Exception("Invalid minimum referrals count.");
            }
            $criteria_display_name = "having at least {$min_referrals_count} referral(s)";
            // Fetches users who ARE referrers and have at least X referred users
            $stmt_users = $conn->prepare("SELECT referred_by_user_id as user_id FROM users WHERE referred_by_user_id IS NOT NULL GROUP BY referred_by_user_id HAVING COUNT(id) >= ?");
            if (!$stmt_users) throw new Exception("DB Error (prepare min_referrals): " . $conn->error);
            $stmt_users->bind_param("i", $min_referrals_count);
            break;

        case 'active_plan':
            $ticket_level_id_criteria = filter_input(INPUT_POST, 'ticket_level_id_criteria', FILTER_VALIDATE_INT);
            if ($ticket_level_id_criteria === false || $ticket_level_id_criteria <= 0) {
                throw new Exception("Invalid mining plan selected for criteria.");
            }
            // Get plan name for description
            $stmt_plan_name = $conn->prepare("SELECT name FROM ticket_levels WHERE id = ?");
            $plan_name_for_desc = "Plan ID #{$ticket_level_id_criteria}";
            if($stmt_plan_name){
                $stmt_plan_name->bind_param("i", $ticket_level_id_criteria);
                $stmt_plan_name->execute();
                $res_plan_name = $stmt_plan_name->get_result()->fetch_assoc();
                if($res_plan_name) $plan_name_for_desc = $res_plan_name['name'];
                $stmt_plan_name->close();
            }
            $criteria_display_name = "having active plan '" . htmlspecialchars($plan_name_for_desc) . "'";
            $stmt_users = $conn->prepare("SELECT DISTINCT user_id FROM purchased_tickets WHERE ticket_level_id = ? AND status = 'active'");
            if (!$stmt_users) throw new Exception("DB Error (prepare active_plan): " . $conn->error);
            $stmt_users->bind_param("i", $ticket_level_id_criteria);
            break;

        case 'specific_user':
            $user_identifier_criteria = trim($_POST['user_identifier_criteria'] ?? '');
            if (empty($user_identifier_criteria)) {
                throw new Exception("User email or referral code cannot be empty for specific user criteria.");
            }
            $criteria_display_name = "specific user ('" . htmlspecialchars($user_identifier_criteria) . "')";
            $stmt_users = $conn->prepare("SELECT id as user_id FROM users WHERE email = ? OR referral_code = ? LIMIT 1");
            if (!$stmt_users) throw new Exception("DB Error (prepare specific_user): " . $conn->error);
            $stmt_users->bind_param("ss", $user_identifier_criteria, $user_identifier_criteria);
            break;

        case 'all_users':
            $criteria_display_name = "all registered users (role: USER)";
            $stmt_users = $conn->prepare("SELECT id as user_id FROM users WHERE role = 'USER'");
            if (!$stmt_users) throw new Exception("DB Error (prepare all_users): " . $conn->error);
            // No parameters to bind for this query
            break;

        case 'all_active_investors':
            $criteria_display_name = "all users with any active plan";
            $stmt_users = $conn->prepare("SELECT DISTINCT user_id FROM purchased_tickets WHERE status = 'active'");
            if (!$stmt_users) throw new Exception("DB Error (prepare all_active_investors): " . $conn->error);
            // No parameters to bind for this query
            break;

        default:
            throw new Exception("Invalid reward criteria selected.");
    }

    if (!$stmt_users->execute()) {
        throw new Exception("DB Error (execute criteria query): " . $stmt_users->error);
    }
    $result_users = $stmt_users->get_result();
    while ($row = $result_users->fetch_assoc()) {
        $user_ids_to_reward[] = $row['user_id'];
    }
    $stmt_users->close();

    if (empty($user_ids_to_reward)) {
        $_SESSION['info_message'] = "No users found matching the selected criteria '{$criteria_display_name}'. No rewards were made available for claim.";
        $conn->rollback(); // No changes made, but good practice
        header('Location: ' . BASE_URL . 'admin/rewards_manager.php');
        exit();
    }

    $successful_rewards_made_available = 0;
    // Default description if admin leaves it blank
    $final_reward_description = $reward_description_input ?: "Admin Bonus for {$criteria_display_name}";

    // Prepare statement for inserting into user_rewards
    $stmt_insert_user_reward = $conn->prepare("INSERT INTO user_rewards (user_id, reward_type, amount, description, status, issued_by_admin_id) VALUES (?, 'admin_bonus', ?, ?, 'unclaimed', ?)");
    if (!$stmt_insert_user_reward) {
        throw new Exception("DB Error (prepare insert user_reward): " . $conn->error);
    }

    foreach ($user_ids_to_reward as $user_id) {
        $stmt_insert_user_reward->bind_param("idsi", $user_id, $reward_amount, $final_reward_description, $admin_user_id);
        if (!$stmt_insert_user_reward->execute()) {
            error_log("Failed to insert user_reward for user ID {$user_id}: " . $stmt_insert_user_reward->error);
            // Decide if to continue or rollback all; for now, continue and log
            continue;
        }
        $successful_rewards_made_available++;
    }
    $stmt_insert_user_reward->close();

    if ($successful_rewards_made_available > 0) {
        $conn->commit();
        $_SESSION['success_message'] = "Successfully made Ksh " . number_format($reward_amount, 2) . " reward available for claim to " . $successful_rewards_made_available . " user(s) matching criteria '{$criteria_display_name}'.";
    } else {
        $conn->rollback();
        $_SESSION['error_message'] = "No rewards were made available. This might be due to an internal error or no users matching the criteria could be processed.";
    }

} catch (Exception $e) {
    $conn->rollback();
    error_log("Admin manage rewards action failed: " . $e->getMessage());
    $_SESSION['error_message'] = "An error occurred: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}

header('Location: ' . BASE_URL . 'admin/rewards_manager.php');
exit();
?>
