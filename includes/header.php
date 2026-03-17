<?php
/**
 * header.php
 * 
 * Main header file for the website.
 * Has the top menu, navigation and basic HTML structure.
 * 
 * Features:
 * 1. Session handling
 * 2. CSRF protection
 * 3. Basic HTML structure
 * 4. Responsive menu
 * 5. Dynamic menu items based on login status
 */

// Start output buffering
ob_start();

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config file
require_once __DIR__ . '/../config.php';

/**
 * Make CSRF token for form security
 * Create new token if none exists
 */
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Check user login status
 * $isLoggedIn: Shows if user is logged in
 * $currentUserId: Stores logged in user's ID
 */
$isLoggedIn = isset($_SESSION['user_id']);
$currentUserId = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Basic meta tags -->
    <meta charset="UTF-8">
    <!-- Mobile view settings -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Page title -->
    <title><?php echo isset($pageTitle) ? h($pageTitle) : 'AlbumRanker'; ?></title>
    <!-- Site favicon -->
    <link rel="icon" href="img/core-img/favicon.ico">
    <!-- Main style file -->
    <link rel="stylesheet" href="style.css">
    <!-- JavaScript file - loads after page -->
    <script src="js/main.js" defer></script>
</head>
<body>
<!-- Top Menu Start -->
<header class="header-area">
    <!-- Main menu container -->
    <div class="oneMusic-main-menu">
        <!-- Responsive design settings -->
        <div class="classy-nav-container breakpoint-off">
            <div class="container">
                <!-- Navigation bar - has logo and menu items -->
                <nav class="classy-navbar justify-content-between" id="oneMusicNav">
                    <!-- Site logo and title -->
                    <a href="index.php" class="nav-brand"><span style="font-size:2rem;font-weight:bold;color:#fff;letter-spacing:2px;">AlbumRanker</span></a>
                    <!-- Mobile menu button -->
                    <div class="classy-navbar-toggler">
                        <span class="navbarToggler"><span></span><span></span><span></span></span>
                    </div>
                    <!-- Main menu content -->
                    <div class="classy-menu">
                        <!-- Mobile menu close button -->
                        <div class="classycloseIcon">
                            <div class="cross-wrap"><span class="top"></span><span class="bottom"></span></div>
                        </div>
                        <!-- Menu items -->
                        <div class="classynav">
                            <ul>
                                <!-- Home page link -->
                                <li><a href="index.php">Home</a></li>
                                <!-- Album discovery page link -->
                                <li><a href="albums-store.php">Discover</a></li>
                                <!-- Show upload link if logged in -->
                                <?php if ($isLoggedIn): ?>
                                <li><a href="album-upload.php">Upload Album</a></li>
                                <?php endif; ?>
                            </ul>
                            <!-- Login/register buttons -->
                            <div class="login-register-cart-button d-flex align-items-center">
                                <div class="login-register-btn" id="userMenu">
                                    <?php if ($isLoggedIn): ?>
                                        <!-- Profile and logout buttons for logged in user -->
                                        <a href="profile.php" class="btn btn-primary">My Profile</a>
                                        <a href="#" onclick="handleLogout(event)" class="btn btn-outline-primary ml-2">Logout</a>
                                    <?php else: ?>
                                        <!-- Login/register button for guest -->
                                        <a href="login.php" class="btn btn-primary">Login / Register</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</header>
<!-- Top Menu End --> 