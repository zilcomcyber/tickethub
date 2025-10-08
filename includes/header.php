<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Make sure config is loaded *before* output starts
if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
} else {
    die("Configuration file not found. Please ensure config.php exists in the root directory.");
}
require_once __DIR__ . '/auth.php';      // For is_logged_in() and get_user_role()

$current_user_role = get_user_role();
$is_admin_page = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
$is_homepage = (basename($_SERVER['PHP_SELF']) == 'index.php');
$is_auth_page = in_array(basename($_SERVER['PHP_SELF']), ['login.php', 'signup.php']);
$has_sidebar = !$is_homepage && !$is_auth_page && is_logged_in(); 

$page_body_class = '';
if ($is_admin_page) $page_body_class .= ' admin-body';
if ($is_homepage) $page_body_class .= ' homepage';
if ($has_sidebar) $page_body_class .= ' has-sidebar'; 

$header_classes = 'site-header ';
if ($is_homepage) {
    $header_classes .= 'homepage-header navbar navbar-expand-lg';
} else {
    $header_classes .= 'navbar navbar-expand-lg navbar-light bg-light shadow-sm sticky-top'; 
}

$container_class = $is_homepage ? 'header-container container' : 'container-fluid'; 

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') . ' - ' . htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') : htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') . ' - Bitcoin Mining Rentals'; ?></title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"/>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>"/>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>assets/css/live_chat.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/live_chat.css'); ?>"/>
</head>
<body class="<?php echo trim(htmlspecialchars($page_body_class, ENT_QUOTES, 'UTF-8')); ?>">

    <div class="container fixed-top-message-container" id="globalMessageContainer">
        <?php
        // Display PHP-set session messages directly as Bootstrap alerts.
        if (function_exists('display_session_message')) {
            display_session_message('success_message', true);
            display_session_message('error_message', true);
            display_session_message('login_success_message', true); 
            display_session_message('info_message', true);
        }
        ?>
    </div>


    <header class="<?php echo htmlspecialchars($header_classes, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="<?php echo htmlspecialchars($container_class, ENT_QUOTES, 'UTF-8'); ?> d-flex align-items-center">

            <?php if ($has_sidebar): ?>
            <button class="btn btn-outline-primary d-lg-none mr-3" type="button" data-toggle="offcanvas" aria-label="Toggle sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <?php endif; ?>

            <a class="<?php echo $is_homepage ? 'logo-link navbar-brand mr-auto' : 'navbar-brand'; ?> <?php echo ($is_admin_page && !$is_homepage) ? 'admin-navbar-brand' : ''; ?> <?php echo (!$is_homepage && ($is_auth_page || !is_logged_in())) ? 'mx-auto' : '' ; ?> <?php echo ($has_sidebar && !$is_homepage) ? 'mr-auto mr-lg-0 ml-lg-0' : 'ml-md-0 ml-lg-3' ; ?> <?php echo ($is_homepage) ? 'ml-0' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>index.php">
                 <span class="logo-e-container"><span class="logo-e-circle">E</span></span><span class="app-name-header"><?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?></span>
            </a>

            <?php if (!$has_sidebar || $is_homepage): ?>
             <button class="navbar-toggler ml-auto <?php echo $is_homepage ? 'homepage-toggler' : ''; ?>" type="button" data-toggle="collapse" data-target="#navbarNavContent" aria-controls="navbarNavContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <?php endif; ?>

             <div class="collapse navbar-collapse <?php echo ($is_homepage || !$has_sidebar || ($is_admin_page && $has_sidebar)) ? 'justify-content-end' : ''; ?>" id="navbarNavContent">
                <ul class="navbar-nav <?php echo ($is_homepage || !$has_sidebar || ($is_admin_page && $has_sidebar && is_logged_in())) ? '' : 'ml-auto'; ?> align-items-center">
                     <?php
                        $show_simplified_nav = $is_homepage || $is_auth_page || !is_logged_in();
                     ?>

                     <?php if ($show_simplified_nav): ?>
                        <?php if (!is_logged_in()): ?>
                            <?php if (basename($_SERVER['PHP_SELF']) === 'tickets.php' || basename($_SERVER['PHP_SELF']) === 'faq.php' || basename($_SERVER['PHP_SELF']) === 'policies.php'): ?>
                                <li class="nav-item"><a class="nav-link" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>login.php">Login</a></li>
                                <li class="nav-item"><a class="nav-link btn btn-primary text-white ml-lg-2 px-3 py-2" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>signup.php">Sign Up</a></li>
                            <?php elseif ($is_homepage): ?>
                                <li class="nav-item"><a class="nav-link" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>login.php">Login</a></li>
                                <li class="nav-item"><a class="nav-link btn btn-primary-nav" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>signup.php">Sign Up</a></li>
                            <?php else: // Auth pages ?>
                               <li class="nav-item <?php echo (strpos($_SERVER['PHP_SELF'], 'login.php') !== false) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>login.php">Login</a></li>
                               <li class="nav-item"><a class="nav-link btn btn-primary text-white ml-lg-2 px-3 py-2" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>signup.php">Sign Up</a></li>
                            <?php endif; ?>
                         <?php elseif ($is_homepage): ?>
                                <li class="nav-item d-none d-lg-inline-block mr-3"><span class="nav-link text-white-50">Welcome, <?php echo htmlspecialchars(get_user_email() ?? 'User', ENT_QUOTES, 'UTF-8'); ?></span></li>
                                <li class="nav-item"><a class="nav-link" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>dashboard.php">Dashboard</a></li>
                                <li class="nav-item"><a class="nav-link" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/logout_action.php">Logout</a></li>
                        <?php endif; ?>
                     <?php endif; ?>


                     <?php if ($has_sidebar): ?>
                         <li class="nav-item dropdown d-none d-lg-block ml-auto"> 
                             <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars(get_user_email() ?? 'Account', ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                                 <a class="dropdown-item" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>dashboard.php"><i class="fas fa-tachometer-alt mr-2"></i>Dashboard</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/logout_action.php"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
                            </div>
                        </li>
                     <?php endif; ?>
                </ul>
             </div>
        </div>
    </header>

     <?php if ($has_sidebar): ?>
     <div class="d-flex main-wrapper">
        <nav class="sidebar shadow-sm" id="sidebar">
            <div class="sidebar-sticky">
                <ul class="nav flex-column">
                    <?php if ($current_user_role === 'ADMIN'): ?>
                        <li class="nav-heading px-3 mt-2 mb-1 text-muted"><span>Navigation</span></li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php' && $is_admin_page) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/dashboard.php">
                                <i class="fas fa-tachometer-alt fa-fw mr-2"></i> Admin Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'users.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/users.php">
                                <i class="fas fa-users fa-fw mr-2"></i> Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'tickets.php' && $is_admin_page) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/tickets.php">
                                <i class="fas fa-server fa-fw mr-2"></i> Mining Plans
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'confirm_deposit_search.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/confirm_deposit_search.php">
                                <i class="fas fa-check-circle fa-fw mr-2"></i> Confirm Payments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'withdrawals.php' && $is_admin_page) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/withdrawals.php">
                                <i class="fas fa-hand-holding-usd fa-fw mr-2"></i> Withdrawals
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'rewards_manager.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/rewards_manager.php">
                                <i class="fas fa-gift fa-fw mr-2"></i> Manage Rewards
                            </a>
                        </li>
                        <li class="nav-item">
                             <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'live_chat_dashboard.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>admin/live_chat_dashboard.php">
                                <i class="fas fa-headset fa-fw mr-2"></i> Live Chat
                                <span id="waitingChatsBadge" class="badge badge-danger ml-1" style="display:none;">0</span>
                            </a>
                        </li>
                         <li class="nav-heading px-3 mt-4 mb-1 text-muted"><span>User View</span></li>
                         <li class="nav-item">
                             <a class="nav-link" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>dashboard.php">
                                 <i class="fas fa-user fa-fw mr-2"></i> User Dashboard
                             </a>
                         </li>
                    <?php else: // USER role ?>
                        <li class="nav-heading px-3 mt-2 mb-1 text-muted"><span>Navigation</span></li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php' && !$is_admin_page) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>dashboard.php">
                                <i class="fas fa-tachometer-alt fa-fw mr-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'tickets.php' && !$is_admin_page) ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>tickets.php">
                                <i class="fas fa-server fa-fw mr-2"></i> Rent Plans
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'rewards.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>rewards.php">
                                <i class="fas fa-coins fa-fw mr-2"></i> Claim Earnings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'referrals.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>referrals.php">
                                <i class="fas fa-share-alt fa-fw mr-2"></i> Referrals
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'wallet.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>wallet.php">
                                <i class="fas fa-wallet fa-fw mr-2"></i> Wallet
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'history.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>history.php">
                                <i class="fas fa-history fa-fw mr-2"></i> History
                            </a>
                        </li>
                         <li class="nav-item">
                            <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'faq.php') ? 'active' : ''; ?>" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>faq.php">
                                <i class="fas fa-question-circle fa-fw mr-2"></i> FAQ
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item d-lg-none mt-auto mb-2"> 
                         <a class="nav-link text-danger" href="<?php echo htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>actions/logout_action.php">
                            <i class="fas fa-sign-out-alt fa-fw mr-2"></i> Logout
                         </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div role="main" class="main-content"> <!-- Removed py-4 px-md-4 flex-grow-1 for consistency -->
     <?php else: ?>
     <main role="main" class="<?php echo $is_homepage ? '' : 'py-4'; ?>">
     <?php endif; ?>
     
        <!-- Page content starts here -->
