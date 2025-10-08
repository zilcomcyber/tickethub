<?php
$page_title = "Sign Up";
require_once 'config.php'; 
require_once 'includes/auth.php'; 

if (is_logged_in()) {
    $role = get_user_role();
     if ($role === 'ADMIN') {
         header('Location: ' . BASE_URL . 'admin/dashboard.php');
     } else {
         header('Location: ' . BASE_URL . 'dashboard.php');
     }
     exit();
}

require_once 'includes/header.php';

$referral_code = isset($_GET['ref']) ? htmlspecialchars(trim($_GET['ref']), ENT_QUOTES, 'UTF-8') : '';
?>

<div class="auth-form-container">
    <h2>Create a <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> Account</h2>
    
    <form action="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/signup_action.php" method="POST">
        <?php generate_csrf_token_field(); ?>
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" class="form-control" id="full_name" name="full_name" required>
        </div>
        <div class="form-group">
            <label for="email">Email address</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
         <div class="form-group">
            <label for="phone_number">Phone Number</label>
            <input type="tel" class="form-control" id="phone_number" name="phone_number" placeholder="e.g. 0712345678 or +254712345678" pattern="^\+?\d{10,15}$" title="Enter a valid phone number (10-15 digits, optional '+')" required>
            <small class="form-text text-muted">Used for account verification or communication.</small>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
             <div class="input-group">
                <input type="password" class="form-control" id="password" name="password" required minlength="6">
                <div class="input-group-append">
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            <small class="form-text text-muted">Minimum 6 characters.</small>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
             <div class="input-group">
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                <div class="input-group-append">
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirm_password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label for="referral_code">Referral Code (Optional)</label>
            <input type="text" class="form-control" id="referral_code" name="referral_code" value="<?php echo $referral_code; ?>" <?php echo !empty($referral_code) ? 'readonly' : ''; ?>>
            <?php if ($referral_code): ?>
                <small class="form-text text-success">Referral code applied!</small>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Sign Up</button>
        <div class="mt-3 text-center">
            <p>Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const referralCodeInput = document.getElementById('referral_code');
    if (referralCodeInput && referralCodeInput.value.trim() !== '') {
        referralCodeInput.readOnly = true;
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>
