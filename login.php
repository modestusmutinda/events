<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') { header("Location: " . BASE_URL . "/admin/admin.php"); } else { header("Location: " . BASE_URL . "/participant/participant.php"); }
    exit;
}
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper" style="min-height: calc(100vh - 400px);">
    <div class="card auth-card" style="margin: 4rem auto; max-width: 450px;">
        <div class="auth-header" style="text-align: center; margin-bottom: 2rem;">
            <h2 id="formTitle" style="font-size: 1.75rem; color: var(--primary); font-weight: 800; margin-bottom: 0.5rem;">Welcome Back</h2>
            <p id="formDesc" style="color: var(--text-muted);">Sign in to your account</p>
        </div>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <form action="actions/auth_action.php" method="POST" id="loginForm">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" required placeholder="Enter Your Email">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Enter Your Password">
            </div>
            <button type="submit" class="btn" style="width: 100%;">Sign In</button>
        </form>

        <form action="actions/auth_action.php" method="POST" id="registerForm" style="display: none;">
            <input type="hidden" name="action" value="register">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" class="form-control" required placeholder="Enter Your Name">
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" required placeholder="Enter Your Email">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Enter Your Password">
                <small style="color:var(--text-muted); font-size: 0.75rem; display: block; margin-top: 0.25rem;">Min 8 chars, must include uppercase, lowercase, number, and symbol.</small>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" class="form-control" required>
                    <option value="participant">Participant</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" class="btn" style="width: 100%;">Create Account</button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.95rem;">
            <span id="switchText">Don't have an account? <a href="#" onclick="toggleForm(event)" style="color:var(--primary); font-weight:600; text-decoration:none;">Sign up</a></span>
        </div>
    </div>
</div>

<script>
    function toggleForm(e) {
        e.preventDefault();
        const loginForm = document.getElementById('loginForm');
        const registerForm = document.getElementById('registerForm');
        const title = document.getElementById('formTitle');
        const desc = document.getElementById('formDesc');
        const switchText = document.getElementById('switchText');

        if (loginForm.style.display === 'none') {
            loginForm.style.display = 'block';
            registerForm.style.display = 'none';
            title.textContent = 'Welcome Back';
            desc.textContent = 'Sign in to your account';
            switchText.innerHTML = 'Don\'t have an account? <a href="#" onclick="toggleForm(event)" style="color:var(--primary); font-weight:600; text-decoration:none;">Sign up</a>';
        } else {
            loginForm.style.display = 'none';
            registerForm.style.display = 'block';
            title.textContent = 'Create Account';
            desc.textContent = 'Join EventMaster today';
            switchText.innerHTML = 'Already have an account? <a href="#" onclick="toggleForm(event)" style="color:var(--primary); font-weight:600; text-decoration:none;">Sign in</a>';
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
