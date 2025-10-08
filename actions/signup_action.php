<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Invalid request (CSRF token mismatch). Please try again.";
        header('Location: ' . BASE_URL . 'signup.php');
        exit();
    }

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone_number_raw = trim($_POST['phone_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $referral_code_input = trim($_POST['referral_code'] ?? '');

    if (empty($full_name) || empty($email) || empty($phone_number_raw) || empty($password) || empty($confirm_password)) {
        $_SESSION['error_message'] = "All fields (full name, email, phone, password, confirm password) are required.";
        header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Invalid email format.";
        header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
        exit();
    }

    if (!preg_match('/^\+?\d{10,15}$/', $phone_number_raw)) {
         $_SESSION['error_message'] = "Invalid phone number format. Please use a valid format (e.g. 07..., +254...).";
         header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
         exit();
    }
    $phone_number = preg_replace('/[^0-9+]/', '', $phone_number_raw);

    if (strlen($password) < 6) {
        $_SESSION['error_message'] = "Password must be at least 6 characters long.";
        header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['error_message'] = "Passwords do not match.";
        header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
        exit();
    }

    $stmt_check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
    if ($stmt_check_email === false) {
        error_log("MySQL prepare error (check email): " . $conn->error);
        $_SESSION['error_message'] = "An error occurred. Please try again.";
        header('Location: ' . BASE_URL . 'signup.php'); exit();
    }
    $stmt_check_email->bind_param("s", $email);
    $stmt_check_email->execute();
    $result_check_email = $stmt_check_email->get_result();
    if ($result_check_email->num_rows > 0) {
        $_SESSION['error_message'] = "An account with this email already exists.";
        $stmt_check_email->close();
        header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
        exit();
    }
    $stmt_check_email->close();

     $stmt_check_phone = $conn->prepare("SELECT id FROM users WHERE phone_number = ?");
     if ($stmt_check_phone === false) {
         error_log("MySQL prepare error (check phone): " . $conn->error);
     } else {
        $stmt_check_phone->bind_param("s", $phone_number);
        $stmt_check_phone->execute();
        $result_check_phone = $stmt_check_phone->get_result();
        if ($result_check_phone->num_rows > 0) {
            $_SESSION['error_message'] = "An account with this phone number already exists.";
            $stmt_check_phone->close();
            header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
            exit();
        }
        $stmt_check_phone->close();
     }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $new_user_referral_code = strtoupper(substr(md5(uniqid($email, true)), 0, 8));
    $referred_by_user_id = null;
    if (!empty($referral_code_input)) {
        $stmt_ref = $conn->prepare("SELECT id FROM users WHERE referral_code = ?");
        if ($stmt_ref === false) {
            error_log("MySQL prepare error (check referral code): " . $conn->error);
        } else {
            $stmt_ref->bind_param("s", $referral_code_input);
            $stmt_ref->execute();
            $result_ref = $stmt_ref->get_result();
            if ($ref_user = $result_ref->fetch_assoc()) {
                $referred_by_user_id = $ref_user['id'];
            }
            $stmt_ref->close();
        }
    }

    $sql_insert_user = "INSERT INTO users (full_name, email, phone_number, password_hash, role, referral_code, referred_by_user_id, commission_balance, commission_on_hold, coin_balance, total_spent, created_at, updated_at) VALUES (?, ?, ?, ?, 'USER', ?, ?, 0.00, 0.00, 0.00, 0.00, NOW(), NOW())";
    $stmt_insert = $conn->prepare($sql_insert_user);
    
    if ($stmt_insert === false) {
        error_log("MySQL prepare error (insert user): " . $conn->error . " SQL: " . $sql_insert_user);
        $_SESSION['error_message'] = "An error occurred during registration preparation. Please try again.";
        header('Location: ' . BASE_URL . 'signup.php'); exit();
    }
    
    $stmt_insert->bind_param("sssssi", $full_name, $email, $phone_number, $password_hash, $new_user_referral_code, $referred_by_user_id);

    if ($stmt_insert->execute()) {
        $_SESSION['success_message'] = "Registration successful! Please login.";
        header('Location: ' . BASE_URL . 'login.php');
    } else {
        error_log("MySQL execute error (insert user): " . $stmt_insert->error . " (Errno: " . $conn->errno . ")");
         if ($conn->errno == 1062) { 
             $_SESSION['error_message'] = "Registration failed. Email, phone number, or referral code might already be registered or conflict.";
         } else {
             $_SESSION['error_message'] = "Registration failed. Please try again. If the problem persists, contact support. Error Code: " . $conn->errno;
         }
        header('Location: ' . BASE_URL . 'signup.php' . ($referral_code_input ? '?ref='.urlencode($referral_code_input) : ''));
    }

    $stmt_insert->close();
    if (isset($conn) && $conn instanceof mysqli) { $conn->close(); }
    exit();

} else {
    header('Location: ' . BASE_URL . 'signup.php');
    exit();
}
// NO CLOSING PHP TAG
