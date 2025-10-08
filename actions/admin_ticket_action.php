<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add' || $action === 'edit') {
        $name = trim($_POST['name'] ?? ''); // Plan Name
        $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT); // Rental Fee
        $description = trim($_POST['description'] ?? '');
        $features_str = trim($_POST['features'] ?? '');
        $icon_class = trim($_POST['icon_class'] ?? 'fa-server'); // Default icon for plan
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $ticket_level_id = trim($_POST['ticket_level_id'] ?? ''); // Keep original name (Plan ID) for edit

        if (empty($name) || $price === false || $price < 0) {
            $_SESSION['error_message'] = "Mining plan name and a valid rental fee are required."; // Changed message
            header('Location: ' . BASE_URL . 'admin/tickets.php'); // Redirect to plans page
            exit();
        }
        $features_array = array_map('trim', explode(',', $features_str));
        $features_json = json_encode(array_filter($features_array)); // Filter out empty strings

        // Using 'ticket_levels' table
        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO ticket_levels (name, price, description, features_json, is_active, icon_class) VALUES (?, ?, ?, ?, ?, ?)");
            if (!$stmt) {  $_SESSION['error_message'] = "Database error (prepare add plan): " . $conn->error; header('Location: ' . BASE_URL . 'admin/tickets.php'); exit(); }
            $stmt->bind_param("sdssis", $name, $price, $description, $features_json, $is_active, $icon_class);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Mining plan '" . htmlspecialchars($name) . "' added successfully."; // Changed message
            } else {
                $_SESSION['error_message'] = "Failed to add mining plan: " . $stmt->error; // Changed message
            }
            $stmt->close();
        } elseif ($action === 'edit' && !empty($ticket_level_id)) {
            $stmt = $conn->prepare("UPDATE ticket_levels SET name = ?, price = ?, description = ?, features_json = ?, is_active = ?, icon_class = ? WHERE id = ?");
            if (!$stmt) {  $_SESSION['error_message'] = "Database error (prepare edit plan): " . $conn->error; header('Location: ' . BASE_URL . 'admin/tickets.php'); exit(); }
            $stmt->bind_param("sdssisi", $name, $price, $description, $features_json, $is_active, $icon_class, $ticket_level_id);
             if ($stmt->execute()) {
                $_SESSION['success_message'] = "Mining plan '" . htmlspecialchars($name) . "' updated successfully."; // Changed message
            } else {
                $_SESSION['error_message'] = "Failed to update mining plan: " . $stmt->error; // Changed message
            }
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Invalid action or missing plan ID for edit."; // Changed message
        }

    } elseif ($action === 'delete' && isset($_POST['ticket_level_id'])) {
        $ticket_level_id = trim($_POST['ticket_level_id']); // Plan ID
        if (empty($ticket_level_id)) {
            $_SESSION['error_message'] = "Plan ID is required for deletion."; // Changed message
        } else {
            // Check if any rentals (purchased_tickets) reference this plan ID (ticket_level_id)
            $stmt_check = $conn->prepare("SELECT COUNT(*) as count FROM purchased_tickets WHERE ticket_level_id = ?");
            if (!$stmt_check) {  $_SESSION['error_message'] = "Database error (prepare check rentals): " . $conn->error; header('Location: ' . BASE_URL . 'admin/tickets.php'); exit(); }
            $stmt_check->bind_param("i", $ticket_level_id); // Assuming id is integer
            $stmt_check->execute();
            $result_check = $stmt_check->get_result()->fetch_assoc();
            $stmt_check->close();

            if ($result_check['count'] > 0) {
                 // Changed message
                $_SESSION['error_message'] = "Cannot delete mining plan. It is currently associated with " . $result_check['count'] . " active or past rental(s). Consider deactivating it instead.";
            } else {
                 // Delete from 'ticket_levels' table
                $stmt = $conn->prepare("DELETE FROM ticket_levels WHERE id = ?");
                if (!$stmt) {  $_SESSION['error_message'] = "Database error (prepare delete plan): " . $conn->error; header('Location: ' . BASE_URL . 'admin/tickets.php'); exit(); }
                $stmt->bind_param("i", $ticket_level_id);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Mining plan deleted successfully."; // Changed message
                } else {
                    $_SESSION['error_message'] = "Failed to delete mining plan: " . $stmt->error; // Changed message
                }
                $stmt->close();
            }
        }
    } else {
        $_SESSION['error_message'] = "Invalid action specified.";
    }
    $conn->close();
    header('Location: ' . BASE_URL . 'admin/tickets.php'); // Redirect back to plans page
    exit();
} else {
    $_SESSION['error_message'] = "Invalid request.";
    header('Location: ' . BASE_URL . 'admin/tickets.php'); // Redirect back to plans page
    exit();
}
?>