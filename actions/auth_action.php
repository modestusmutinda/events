<?php
session_start();
require __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'participant';

        if (!in_array($role, ['admin', 'participant'])) {
            $role = 'participant';
        }

        if (empty($name) || empty($email) || empty($password)) {
            $_SESSION['error'] = "All fields are required.";
            header("Location: " . BASE_URL . "/login.php");
            exit;
        }

        // Password Policy Validation
        $uppercase = preg_match('@[A-Z]@', $password);
        $lowercase = preg_match('@[a-z]@', $password);
        $number    = preg_match('@[0-9]@', $password);
        $special   = preg_match('@[^\w]@', $password);

        if (!$uppercase || !$lowercase || !$number || !$special || strlen($password) < 8) {
            $_SESSION['error'] = "Password does not meet requirements: Min 8 chars, including uppercase, lowercase, number, and special character.";
            header("Location: " . BASE_URL . "/login.php");
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Email already registered.";
            header("Location: " . BASE_URL . "/login.php");
            exit;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$name, $email, $hashed, $role])) {
            $_SESSION['success'] = "Registration successful! You can now log in.";
        } else {
            $_SESSION['error'] = "Registration failed.";
        }
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: " . BASE_URL . "/admin/admin.php");
            } else {
                header("Location: " . BASE_URL . "/participant/participant.php");
            }
            exit;
        } else {
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: " . BASE_URL . "/login.php");
            exit;
        }
    }
}
