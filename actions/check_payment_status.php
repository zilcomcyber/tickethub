
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/daraja_api.php';

require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $purchase_id = intval($_GET['purchase_id'] ?? 0);
    $user_id = get_current_user_id();
    
    if ($purchase_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid purchase ID']);
        exit();
    }
    
    // Get transaction details
    $stmt = $conn->prepare("
        SELECT id, status, mpesa_transaction_code, confirmed_at, purchase_date 
        FROM purchased_tickets 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $purchase_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $transaction = $result->fetch_assoc();
    $stmt->close();
    
    if (!$transaction) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Transaction not found']);
        exit();
    }
    
    $response = [
        'success' => true,
        'status' => $transaction['status'],
        'purchase_id' => $transaction['id']
    ];
    
    // If still awaiting and has a checkout request ID, query Daraja for status
    if ($transaction['status'] === 'awaiting' && 
        !empty($transaction['mpesa_transaction_code']) && 
        strpos($transaction['mpesa_transaction_code'], 'TEMP_') !== 0) {
        
        $daraja = new DarajaAPI();
        $stk_status = $daraja->querySTKStatus($transaction['mpesa_transaction_code']);
        
        if (isset($stk_status['ResultCode'])) {
            if ($stk_status['ResultCode'] === '0') {
                $response['message'] = 'Payment completed successfully';
            } elseif ($stk_status['ResultCode'] === '1032') {
                $response['message'] = 'Payment cancelled by user';
            } elseif ($stk_status['ResultCode'] === '1037') {
                $response['message'] = 'Payment timeout - user failed to enter PIN';
            } else {
                $response['message'] = 'Payment pending - please check your phone';
            }
        } else {
            $response['message'] = 'Payment pending - please check your phone';
        }
    } elseif ($transaction['status'] === 'confirmed') {
        $response['message'] = 'Payment confirmed and plan activated';
        $response['confirmed_at'] = $transaction['confirmed_at'];
    } elseif ($transaction['status'] === 'cancelled') {
        $response['message'] = 'Payment was cancelled or failed';
    }
    
    echo json_encode($response);
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
