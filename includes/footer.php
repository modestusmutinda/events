    <footer class="main-footer">
        <div class="footer-grid">
            <div class="footer-col">
                <a href="<?php echo BASE_URL; ?>/index.php" class="logo" style="color:white; font-size:1.5rem; margin-bottom: 1rem; display:inline-block;">Event<span>Master</span></a>
                <p style="margin-top: 1rem; line-height: 1.6;">The ultimate platform for creating, discovering, and managing amazing events around the world.</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <a href="<?php echo BASE_URL; ?>/index.php">Home</a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo BASE_URL; ?>/login.php">Register</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>/<?php echo $_SESSION['role']==='admin' ? 'admin/admin.php' : 'participant/participant.php'; ?>">Dashboard</a>
                <?php endif; ?>
            </div>
            <div class="footer-col">
                <h4>Contact Us</h4>
                <p style="margin-bottom: 0.5rem;"><ion-icon name="mail-outline" style="vertical-align:-2px;"></ion-icon> modestusmutinda034@gmail.com</p>
                <p><ion-icon name="call-outline" style="vertical-align:-2px;"></ion-icon> +254748090285</p>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?php echo date('Y'); ?> EventMaster. All rights reserved.
        </div>
    </footer>
</body>
</html>
