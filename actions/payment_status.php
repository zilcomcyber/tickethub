
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = get_current_user_id();

// Get recent transactions
$stmt = $conn->prepare("
    SELECT id, status, ticket_level_name, amount_paid, purchase_date, confirmed_at,
           mpesa_transaction_code as reference_code
    FROM purchased_tickets 
    WHERE user_id = ? 
    ORDER BY purchase_date DESC 
    LIMIT 5
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$transactions = [];
while ($row = $result->fetch_assoc()) {
    $transactions[] = [
        'id' => $row['id'],
        'status' => $row['status'],
        'plan_name' => $row['ticket_level_name'],
        'amount' => $row['amount_paid'],
        'date' => $row['purchase_date'],
        'confirmed_at' => $row['confirmed_at'],
        'reference' => $row['reference_code'],
        'is_wallet' => strpos($row['reference_code'], 'WLT') === 0
    ];
}

$stmt->close();

echo json_encode([
    'success' => true,
    'transactions' => $transactions
]);
?>
