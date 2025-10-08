<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
} else {
    // Fallback if config isn't found from this specific path, though it should be.
    // This might happen if auth.php is included from an unexpected location.
    if (defined('BASE_URL')) { // Check if config constants are already loaded
        // Potentially log an error or handle as appropriate
    } else {
        die("Critical Error: Configuration file not loaded in auth.php.");
    }
}


// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Function to get current user's ID
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Function to get current user's role
function get_user_role() {
    return $_SESSION['user_role'] ?? null;
}

// Function to get current user's email
function get_user_email() {
    return $_SESSION['user_email'] ?? null;
}


// Redirect if not logged in
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['error_message'] = "You must be logged in to access this page.";
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

// Redirect if not admin
function require_admin() {
    require_login(); 
    if (get_user_role() !== 'ADMIN') {
        $_SESSION['error_message'] = "You do not have permission to access this page.";
        header('Location: ' . BASE_URL . 'dashboard.php');
        exit();
    }
}

// Function to log in a user
function login_user($user_id, $email, $role) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role'] = $role;
    // Use a distinct session variable for the welcome message
    $_SESSION['login_success_message'] = "Login successful. Welcome back, " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "!";

}

// Function to log out a user
function logout_user() {
    if (isset($_SESSION['csrf_token'])) { // Clear CSRF token on logout
        unset($_SESSION['csrf_token']);
    }
    session_unset();
    session_destroy();
}

// CSRF Token Functions
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        // Token is valid, can unset it for one-time use or keep for session duration
        // unset($_SESSION['csrf_token']); // Uncomment for one-time use per form
        return true;
    }
    return false;
}

function generate_csrf_token_field() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}


// Helper to display and clear session messages (flash messages)
if (!function_exists('display_session_message')) {
    function display_session_message($type = 'message', $is_bootstrap_alert = true) {
        if (isset($_SESSION[$type])) {
            $message_class = '';
            if ($type === 'error_message') {
                $message_class = 'alert-danger';
            } elseif ($type === 'success_message' || $type === 'login_success_message') {
                $message_class = 'alert-success';
            } elseif ($type === 'warning_message') {
                $message_class = 'alert-warning';
            } else {
                $message_class = 'alert-info';
            }

            if ($is_bootstrap_alert) {
                echo '<div class="alert ' . htmlspecialchars($message_class, ENT_QUOTES, 'UTF-8') . ' alert-dismissible fade show" role="alert">';
                echo htmlspecialchars($_SESSION[$type], ENT_QUOTES, 'UTF-8');
                echo '<button type="button" class="close" data-dismiss="alert" aria-label="Close">';
                echo '<span aria-hidden="true">&times;</span>';
                echo '</button>';
                echo '</div>';
            } else {
                // Fallback for non-bootstrap display or if you want a different style
                echo '<div class="session-message ' . htmlspecialchars($message_class, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($_SESSION[$type], ENT_QUOTES, 'UTF-8') . '</div>';
            }
            unset($_SESSION[$type]); // Clear the message after displaying
        }
    }
}


    