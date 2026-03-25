<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventMaster - Manage Your Events</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/style.css">
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
</head>
<body>
    <header class="main-header">
        <nav class="navbar">
            <a href="<?php echo BASE_URL; ?>/index.php" class="logo">Event<span>Master</span></a>
            <div class="nav-links">
                <a href="<?php echo BASE_URL; ?>/index.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/events/index.php') !== false || $_SERVER['REQUEST_URI'] == '/events/' ? 'active' : ''; ?>">Home</a>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="<?php echo BASE_URL; ?>/admin/admin.php" class="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/admin.php') !== false || strpos($_SERVER['REQUEST_URI'], '/admin/view_participants.php') !== false) ? 'active' : ''; ?>">Dashboard</a>
                        <a href="<?php echo BASE_URL; ?>/admin/admin_reports.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/admin/admin_reports.php') !== false ? 'active' : ''; ?>">Reports</a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/participant/participant.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/participant/participant.php') !== false ? 'active' : ''; ?>">Events & Calendar</a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>/actions/logout.php" class="btn btn-login" style="background:#ef4444;">Logout (<?php echo htmlspecialchars($_SESSION['name']); ?>)</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-login">Login / Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
