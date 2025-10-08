<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(); // Basic login check for any download

$user_id_to_fetch = get_current_user_id();
$filename_user_suffix = "";
$is_admin_download = false;

// Check if an admin is trying to download a specific user's history
if (get_user_role() === 'ADMIN' && isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $user_id_to_fetch = (int)$_GET['user_id'];
    $is_admin_download = true;
    // Optional: Fetch target user's email or identifier for the filename
    $stmt_target_user = $conn->prepare("SELECT email FROM users WHERE id = ?");
    if ($stmt_target_user) {
        $stmt_target_user->bind_param("i", $user_id_to_fetch);
        $stmt_target_user->execute();
        $result_target_user = $stmt_target_user->get_result();
        if ($target_user_data = $result_target_user->fetch_assoc()) {
            $filename_user_suffix = "_user_" . preg_replace("/[^a-zA-Z0-9]+/", "_", $target_user_data['email']);
        }
        $stmt_target_user->close();
    }
} elseif (get_user_role() !== 'ADMIN' && isset($_GET['user_id'])) {
    // Non-admin trying to specify a user_id - deny
    $_SESSION['error_message'] = "Unauthorized access.";
    header('Location: ' . BASE_URL . 'history.php');
    exit();
}


$transactions = [];
$stmt = $conn->prepare("SELECT date, type, description, amount, status FROM transactions WHERE user_id = ? ORDER BY date DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id_to_fetch);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }
    $stmt->close();
} else {
    error_log("Download history: DB error preparing statement for user " . $user_id_to_fetch . ": " . $conn->error);
    $_SESSION['error_message'] = "Could not retrieve transaction data for download.";
    // Redirect based on who is trying to download
    if ($is_admin_download) {
        header('Location: ' . BASE_URL . 'admin/user_transaction_history.php?user_id=' . $user_id_to_fetch);
    } else {
        header('Location: ' . BASE_URL . 'history.php');
    }
    exit();
}

$user_totals = [
    'total_purchases_value' => 0.00,
    'total_withdrawals_paid_value' => 0.00,
    'net_value' => 0.00
];

if ($is_admin_download) {
    // Calculate totals for the user being downloaded by admin
    $stmt_purchases = $conn->prepare("SELECT SUM(amount_paid) as total FROM purchased_tickets WHERE user_id = ? AND status IN ('active', 'expired')");
    if ($stmt_purchases) {
        $stmt_purchases->bind_param("i", $user_id_to_fetch);
        $stmt_purchases->execute();
        $result_purchases = $stmt_purchases->get_result()->fetch_assoc();
        $user_totals['total_purchases_value'] = (float)($result_purchases['total'] ?? 0.00);
        $stmt_purchases->close();
    }

    $stmt_withdrawals = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND type = 'withdrawal_paid' AND status = 'paid'");
    if ($stmt_withdrawals) {
        $stmt_withdrawals->bind_param("i", $user_id_to_fetch);
        $stmt_withdrawals->execute();
        $result_withdrawals = $stmt_withdrawals->get_result()->fetch_assoc();
        $user_totals['total_withdrawals_paid_value'] = (float)($result_withdrawals['total'] ?? 0.00);
        $stmt_withdrawals->close();
    }
    $user_totals['net_value'] = $user_totals['total_purchases_value'] - $user_totals['total_withdrawals_paid_value'];
}


$conn->close();

$filename = "transaction_history" . $filename_user_suffix . "_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Add CSV Header
fputcsv($output, ['Date', 'Type', 'Description', 'Amount (Ksh)', 'Status']);

// Add Data
if (empty($transactions)) {
    fputcsv($output, ['No transactions found.']);
} else {
    foreach ($transactions as $tx) {
        $type_display = ucfirst(str_replace('_', ' ', $tx['type']));
        // You might want more sophisticated type display logic similar to history.php
        switch ($tx['type']) {
            case 'purchase_request': $type_display = 'Plan Rental Request'; break;
            case 'commission_earned': $type_display = 'Referral Commission'; break;
            case 'coin_reward_claimed': $type_display = 'Mining Profit Claimed'; break;
            case 'withdrawal_request': $type_display = 'Withdrawal Request'; break;
            case 'withdrawal_paid': $type_display = 'Withdrawal Paid'; break;
            case 'admin_reward_claimed': $type_display = 'Admin Reward Claimed'; break;
        }

        $amount_formatted = number_format($tx['amount'], 2);
        if (strpos($tx['type'], 'withdrawal') !== false) {
            $amount_formatted = "- " . $amount_formatted;
        } elseif (in_array($tx['type'], ['commission_earned', 'coin_reward_claimed', 'admin_reward_claimed'])) {
            $amount_formatted = "+ " . $amount_formatted;
        }
        
        $status_text = ucfirst(htmlspecialchars($tx['status']));
         if ($tx['type'] === 'purchase_request') {
            // For transactions table, status 'active' on purchase_request means it was confirmed.
            // 'awaiting' means payment submitted, waiting for admin.
            if ($tx['status'] === 'active') { 
                $status_text = 'Payment Confirmed';
            } elseif ($tx['status'] === 'awaiting') {
                $status_text = 'Awaiting Confirmation';
            }
        }


        fputcsv($output, [
            date('M d, Y H:i', strtotime($tx['date'])),
            $type_display,
            $tx['description'],
            $amount_formatted,
            $status_text
        ]);
    }
}

// Add Totals for Admin Download
if ($is_admin_download) {
    fputcsv($output, []); // Empty row for spacing
    fputcsv($output, ['Summary for User ID: ' . $user_id_to_fetch]);
    fputcsv($output, ['Total Purchases Value (Active/Expired Plans)', 'Ksh ' . number_format($user_totals['total_purchases_value'], 2)]);
    fputcsv($output, ['Total Withdrawals Paid', 'Ksh ' . number_format($user_totals['total_withdrawals_paid_value'], 2)]);
    fputcsv($output, ["User's Net Value (Purchases - Withdrawals)", 'Ksh ' . number_format($user_totals['net_value'], 2)]);
}


fclose($output);
exit();
?>
