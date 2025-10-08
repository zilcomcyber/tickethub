<?php
ob_start(); // Start output buffering at the very beginning

require_once __DIR__ . '/../config.php'; // Defines BASE_URL, starts session via config.php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php'; // Defines login_user, verify_csrf_token etc.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Invalid request. Please try again.";
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $_SESSION['error_message'] = "Email and password are required.";
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Invalid email format.";
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }

    $stmt = $conn->prepare("SELECT id, email, password_hash, role FROM users WHERE email = ? LIMIT 1");
    if ($stmt === false) {
        error_log("MySQL prepare error in login_action.php: " . $conn->error);
        $_SESSION['error_message'] = "An error occurred. Please try again later."; // User-friendly
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password_hash'])) {
            // Password is correct
            
            // Regenerate session ID for security *before* setting new session data
            // This was line 43 in your error trace for session_regenerate_id()
            session_regenerate_id(true); 
            
            login_user($user['id'], $user['email'], $user['role']); // Sets session variables
            
            $_SESSION['login_success_message'] = "Login successful. Welcome back, " . htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') . "!";

            // This was line 52 in your error trace for header()
            if ($user['role'] === 'ADMIN') {
                header('Location: ' . BASE_URL . 'admin/dashboard.php');
            } else {
                header('Location: ' . BASE_URL . 'dashboard.php');
            }
            $stmt->close();
            if (isset($conn) && $conn instanceof mysqli) { $conn->close(); }
            ob_end_flush(); // Flush output buffer before exit
            exit();
        } else {
            $_SESSION['error_message'] = "Invalid email or password.";
        }
    } else {
        $_SESSION['error_message'] = "Invalid email or password.";
    }
    $stmt->close();
    if (isset($conn) && $conn instanceof mysqli) { $conn->close(); }
    header('Location: ' . BASE_URL . 'login.php');
    ob_end_flush(); // Flush output buffer before exit
    exit();

} else {
    // Not a POST request, redirect to login page
    header('Location: ' . BASE_URL . 'login.php');
    ob_end_flush(); // Flush output buffer before exit (though less critical here)
    exit();
}
// NO CLOSING PHP TAG
