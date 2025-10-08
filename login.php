<?php
$page_title = "Login";
require_once 'config.php'; 
require_once 'includes/auth.php';

if (is_logged_in()) {
    if (get_user_role() === 'ADMIN') {
        header('Location: ' . BASE_URL . 'admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . 'dashboard.php');
    }
    exit();
}

require_once 'includes/header.php';
?>

<div class="auth-form-container">
    <h2>Login to <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></h2>
    <!-- Session messages are now displayed globally by header.php -->

    <form action="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/login_action.php" method="POST">
        <?php generate_csrf_token_field(); ?>
        <div class="form-group">
            <label for="email">Email address</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-group">
                <input type="password" class="form-control" id="password" name="password" required>
                <div class="input-group-append">
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Login</button>
        <div class="mt-3 text-center">
            <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
            <!-- <p><a href="#">Forgot password?</a></p> -->
        </div>
    </form>
</div>

<?php
require_once 'includes/footer.php';
?>

    