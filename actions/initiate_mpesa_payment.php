<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/daraja_api.php';

require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit();
    }
    
    $user_id = get_current_user_id();
    $ticket_level_id = trim($_POST['ticket_level_id'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    
    // Validate inputs
    if (empty($ticket_level_id) || !is_numeric($ticket_level_id) || $amount <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid plan information or amount']);
        exit();
    }
    
    if (!preg_match('/^0[71]\d{8}$/', $phone_number)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid phone number format. Use 07xxxxxxxx or 01xxxxxxxx']);
        exit();
    }
    
    // Get plan details
    $stmt_plan = $conn->prepare("SELECT name, price, daily_profit_percentage FROM ticket_levels WHERE id = ? AND is_active = 1");
    $stmt_plan->bind_param("i", $ticket_level_id);
    $stmt_plan->execute();
    $plan = $stmt_plan->get_result()->fetch_assoc();
    $stmt_plan->close();
    
    if (!$plan) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Plan not found or inactive']);
        exit();
    }
    
    // Verify amount matches plan price
    if (abs($amount - $plan['price']) > 0.01) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Amount does not match plan price']);
        exit();
    }
    
    try {
        $conn->begin_transaction();
        
        // Create pending transaction record
        $purchase_date = date('Y-m-d H:i:s');
        $coin_reward_end_date = null;
        $num_days = defined('RENTAL_DURATION_DAYS') ? (int)RENTAL_DURATION_DAYS : 20;
        
        if ($num_days > 0) {
            $end_date_obj = new DateTime($purchase_date);
            $end_date_obj->modify("+" . $num_days . " days");
            $coin_reward_end_date = $end_date_obj->format('Y-m-d H:i:s');
        }
        
        // Initialize Daraja API and check connectivity
        $daraja = new DarajaAPI();
        
        // Check if network is available for direct STK push
        if (!$daraja->isNetworkAvailable()) {
            // Network failure - suggest manual payment
            echo json_encode([
                'success' => false,
                'message' => 'Automatic payment is currently unavailable due to network issues. Please use Manual M-Pesa Payment option instead.',
                'error_code' => 'NETWORK_UNAVAILABLE',
                'fallback_required' => true
            ]);
            exit();
        }
        
        // Create a temporary checkout request ID for tracking
        $temp_checkout_id = 'TEMP_' . uniqid();
        
        $stmt_insert = $conn->prepare("
            INSERT INTO purchased_tickets 
            (user_id, ticket_level_id, ticket_level_name, purchase_date, amount_paid, daily_profit_percentage_at_purchase, 
             mpesa_transaction_code, status, is_active_for_coins, coin_reward_end_date, total_coin_days, confirmed_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'awaiting', 0, ?, ?, NULL)
        ");
        
        $stmt_insert->bind_param("iissdsssi", 
            $user_id, 
            $ticket_level_id, 
            $plan['name'], 
            $purchase_date, 
            $amount, 
            $plan['daily_profit_percentage'],
            $temp_checkout_id,
            $coin_reward_end_date,
            $num_days
        );
        
        $stmt_insert->execute();
        $purchase_id = $stmt_insert->insert_id;
        $stmt_insert->close();
        
        // Initiate STK push
        $account_reference = 'PLAN_' . $purchase_id;
        $transaction_desc = 'Payment for ' . $plan['name'] . ' mining plan';
        
        $stk_result = $daraja->initiateSTKPush($phone_number, $amount, $account_reference, $transaction_desc);
        
        if ($stk_result['success']) {
            // Update with actual checkout request ID
            $stmt_update = $conn->prepare("UPDATE purchased_tickets SET mpesa_transaction_code = ? WHERE id = ?");
            $stmt_update->bind_param("si", $stk_result['checkout_request_id'], $purchase_id);
            $stmt_update->execute();
            $stmt_update->close();
            
            // Log transaction
            $stmt_trans = $conn->prepare("
                INSERT INTO transactions (user_id, type, amount, date, description, status, related_id, notes) 
                VALUES (?, 'stk_push_initiated', ?, ?, ?, 'pending', ?, ?)
            ");
            $description = "STK Push initiated for " . $plan['name'];
            $notes = "CheckoutRequestID: " . $stk_result['checkout_request_id'];
            $stmt_trans->bind_param("idssiss", $user_id, $amount, $purchase_date, $description, $purchase_id, $notes);
            $stmt_trans->execute();
            $stmt_trans->close();
            
            $conn->commit();
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment request sent to your phone. Please check your phone and enter your M-Pesa PIN.',
                'checkout_request_id' => $stk_result['checkout_request_id'],
                'purchase_id' => $purchase_id
            ]);
        } else {
            $conn->rollback();
            echo json_encode([
                'success' => false,
                'message' => $stk_result['message']
            ]);
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("STK Push Error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Failed to initiate payment request'
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
