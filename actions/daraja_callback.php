
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';

// Get the callback data
$callback_data = file_get_contents('php://input');
$callback = json_decode($callback_data, true);

// Log the callback for debugging
error_log("Daraja Callback Received: " . $callback_data);

if (isset($callback['Body']['stkCallback'])) {
    $stk_callback = $callback['Body']['stkCallback'];
    $checkout_request_id = $stk_callback['CheckoutRequestID'];
    $result_code = $stk_callback['ResultCode'];
    
    try {
        // Find the pending transaction by checkout_request_id
        $stmt = $conn->prepare("SELECT * FROM purchased_tickets WHERE mpesa_transaction_code = ? AND status = 'awaiting'");
        $stmt->bind_param("s", $checkout_request_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $transaction = $result->fetch_assoc();
        $stmt->close();
        
        if ($transaction) {
            if ($result_code == 0) {
                // Payment successful
                $metadata = $stk_callback['CallbackMetadata']['Item'] ?? [];
                $mpesa_receipt_number = '';
                $phone_number = '';
                $amount_paid = 0;
                
                foreach ($metadata as $item) {
                    switch ($item['Name']) {
                        case 'MpesaReceiptNumber':
                            $mpesa_receipt_number = $item['Value'];
                            break;
                        case 'PhoneNumber':
                            $phone_number = $item['Value'];
                            break;
                        case 'Amount':
                            $amount_paid = $item['Value'];
                            break;
                    }
                }
                
                // Auto-confirm the payment
                $conn->begin_transaction();
                try {
                    // Update the transaction
                    $confirmed_at = date('Y-m-d H:i:s');
                    $stmt_update = $conn->prepare("
                        UPDATE purchased_tickets 
                        SET status = 'confirmed', 
                            confirmed_at = ?, 
                            is_active_for_coins = 1,
                            mpesa_transaction_code = ?
                        WHERE id = ?
                    ");
                    $stmt_update->bind_param("ssi", $confirmed_at, $mpesa_receipt_number, $transaction['id']);
                    $stmt_update->execute();
                    $stmt_update->close();
                    
                    // Log the successful transaction
                    $stmt_trans = $conn->prepare("
                        INSERT INTO transactions (user_id, type, amount, date, description, status, related_id, notes) 
                        VALUES (?, 'purchase_confirmed', ?, ?, ?, 'completed', ?, ?)
                    ");
                    $description = "Auto-confirmed: " . $transaction['ticket_level_name'] . " plan activated";
                    $notes = "Auto-confirmed via Daraja API. M-Pesa Receipt: " . $mpesa_receipt_number . ", Phone: " . $phone_number;
                    $stmt_trans->bind_param("idssiss", 
                        $transaction['user_id'], 
                        $amount_paid, 
                        $confirmed_at, 
                        $description, 
                        $transaction['id'], 
                        $notes
                    );
                    $stmt_trans->execute();
                    $stmt_trans->close();
                    
                    $conn->commit();
                    
                    error_log("Auto-confirmed purchase ID: " . $transaction['id'] . " with M-Pesa receipt: " . $mpesa_receipt_number);
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    error_log("Failed to auto-confirm purchase ID: " . $transaction['id'] . ". Error: " . $e->getMessage());
                }
                
            } else {
                // Payment failed or cancelled
                $result_desc = $stk_callback['ResultDesc'] ?? 'Payment failed';
                
                // Update the transaction status to cancelled
                $stmt_update = $conn->prepare("UPDATE purchased_tickets SET status = 'cancelled' WHERE id = ?");
                $stmt_update->bind_param("i", $transaction['id']);
                $stmt_update->execute();
                $stmt_update->close();
                
                error_log("Payment failed for purchase ID: " . $transaction['id'] . ". Reason: " . $result_desc);
            }
        } else {
            error_log("No matching transaction found for CheckoutRequestID: " . $checkout_request_id);
        }
        
    } catch (Exception $e) {
        error_log("Error processing Daraja callback: " . $e->getMessage());
    }
}

// Return success response
http_response_code(200);
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
?>
