<?php
session_start();
require __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'participant') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = $_POST['event_id'] ?? '';
    $user_id = $_SESSION['user_id'];

    if (empty($event_id)) {
        $_SESSION['error'] = "Invalid event.";
        header("Location: " . BASE_URL . "/participant/participant.php");
        exit;
    }

    // Check capacity
    $stmt_cap = $pdo->prepare("SELECT max_participants FROM events WHERE id = ?");
    $stmt_cap->execute([$event_id]);
    $max_cap = $stmt_cap->fetchColumn();

    $stmt_cnt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ?");
    $stmt_cnt->execute([$event_id]);
    $curr_cnt = $stmt_cnt->fetchColumn();

    if ($max_cap && $curr_cnt >= $max_cap) {
        $_SESSION['error'] = "Sorry, this event is already full.";
        header("Location: " . BASE_URL . "/participant/participant.php");
        exit;
    }

    $stmt = $pdo->prepare("INSERT IGNORE INTO registrations (user_id, event_id) VALUES (?, ?)");
    if ($stmt->execute([$user_id, $event_id])) {
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Successfully registered for the event!";
            
            // Send confirmation email
            require_once __DIR__ . '/../includes/mail_config.php';
            
            $stmt_user = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
            $stmt_user->execute([$user_id]);
            $u = $stmt_user->fetch();

            $stmt_ev = $pdo->prepare("SELECT event_type, title, date, location FROM events WHERE id = ?");
            $stmt_ev->execute([$event_id]);
            $e = $stmt_ev->fetch();

            if ($u && $e) {
                $full_title = ($e['event_type'] ?? 'Seminar') . ': ' . $e['title'];
                $subject = "Registration Confirmation - " . $full_title;
                $body = "<h2>Hello " . htmlspecialchars($u['name']) . ",</h2>
                         <p>You have successfully registered for <strong>" . htmlspecialchars($full_title) . "</strong>.</p>
                         <p><strong>Date:</strong> " . date('M d, Y', strtotime($e['date'])) . "<br>
                         <strong>Location:</strong> " . htmlspecialchars($e['location']) . "</p>
                         <p>We look forward to seeing you there!</p>";
                sendEmail($u['email'], $subject, $body);
            }
            
        } else {
            $_SESSION['error'] = "You are already registered for this event.";
        }
    } else {
        $_SESSION['error'] = "Failed to register.";
    }
}

header("Location: " . BASE_URL . "/participant/participant.php");
exit;
