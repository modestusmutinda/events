<?php
session_start();
require __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '00:00:00';
        $max = (int)($_POST['max_participants'] ?? 100);
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($title) || empty($date) || empty($location)) {
            $_SESSION['error'] = "All required fields must be filled.";
            header("Location: " . BASE_URL . "/admin/admin.php");
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO events (title, description, date, time, location, max_participants, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $description, $date, $time, $location, $max, $_SESSION['user_id']])) {
            $_SESSION['success'] = "Event created successfully!";
        } else {
            $_SESSION['error'] = "Failed to create event.";
        }
        header("Location: " . BASE_URL . "/admin/admin.php");
        exit;
    }

    if ($action === 'update') {
        $event_id = $_POST['event_id'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '00:00:00';
        $max = (int)($_POST['max_participants'] ?? 100);
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($event_id) || empty($title) || empty($date) || empty($location)) {
            $_SESSION['error'] = "All required fields must be filled.";
            header("Location: " . BASE_URL . "/admin/admin.php");
            exit;
        }

        $stmt = $pdo->prepare("UPDATE events SET title = ?, description = ?, date = ?, time = ?, location = ?, max_participants = ? WHERE id = ?");
        if ($stmt->execute([$title, $description, $date, $time, $location, $max, $event_id])) {
            $_SESSION['success'] = "Event updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to update event.";
        }
        header("Location: " . BASE_URL . "/admin/admin.php");
        exit;
    }

    if ($action === 'remind') {
        require_once __DIR__ . '/../includes/mail_config.php';
        $event_id = $_POST['event_id'] ?? '';
        
        $stmt_ev = $pdo->prepare("SELECT * FROM events WHERE id = ?");
        $stmt_ev->execute([$event_id]);
        $event = $stmt_ev->fetch();

        if ($event) {
            $stmt_users = $pdo->prepare("SELECT u.email, u.name FROM registrations r JOIN users u ON r.user_id = u.id WHERE r.event_id = ?");
            $stmt_users->execute([$event_id]);
            $participants = $stmt_users->fetchAll();
            $sent = 0;
            foreach ($participants as $user) {
                $subject = "Manual Reminder: " . $event['title'];
                $body = "<h2>Hello " . htmlspecialchars($user['name']) . ",</h2>
                         <p>The administrator has sent a manual update/reminder for <strong>" . htmlspecialchars($event['title']) . "</strong>.</p>
                         <p><strong>Date:</strong> " . date('M d, Y', strtotime($event['date'])) . "<br>
                         <strong>Time:</strong> " . date('h:i A', strtotime($event['time'] ?? '00:00:00')) . "<br>
                         <strong>Location:</strong> " . htmlspecialchars($event['location']) . "</p>
                         <p>See you soon!</p>";
                ob_start();
                if (sendEmail($user['email'], $subject, $body)) $sent++;
                ob_end_clean();
            }
            $_SESSION['success'] = "Sent manual reminder to $sent participant(s).";
        } else {
            $_SESSION['error'] = "Event not found.";
        }
        header("Location: " . BASE_URL . "/admin/admin.php");
        exit;
    }

    if ($action === 'delete') {
        $event_id = $_POST['event_id'] ?? '';
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        if ($stmt->execute([$event_id])) {
            $_SESSION['success'] = "Event deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete event.";
        }
        header("Location: " . BASE_URL . "/admin/admin.php");
        exit;
    }
}
header("Location: " . BASE_URL . "/admin/admin.php");
exit;
