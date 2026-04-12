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
        $event_type = trim($_POST['event_type'] ?? 'Seminar');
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

        // Past Date Validation
        if (strtotime("$date $time") < time()) {
            $_SESSION['error'] = "Cannot create events in the past.";
            header("Location: " . BASE_URL . "/admin/admin.php");
            exit;
        }

        // Conflict Detection
        $stmt_check = $pdo->prepare("SELECT id FROM events WHERE date = ? AND time = ? AND location = ?");
        $stmt_check->execute([$date, $time, $location]);
        if ($stmt_check->fetch()) {
            $_SESSION['error'] = "Conflict detected! An event is already scheduled at this date, time, and location.";
            header("Location: " . BASE_URL . "/admin/admin.php");
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO events (event_type, title, description, date, time, location, max_participants, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$event_type, $title, $description, $date, $time, $location, $max, $_SESSION['user_id']])) {
            $_SESSION['success'] = "Event created successfully!";
        } else {
            $_SESSION['error'] = "Failed to create event.";
        }
        header("Location: " . BASE_URL . "/admin/admin.php");
        exit;
    }

    if ($action === 'update') {
        $event_id = $_POST['event_id'] ?? '';
        $event_type = trim($_POST['event_type'] ?? 'Seminar');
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

        // Past Date Validation
        if (strtotime("$date $time") < time()) {
            $_SESSION['error'] = "Cannot update event to a past date/time.";
            header("Location: " . BASE_URL . "/admin/admin.php");
            exit;
        }

        // Conflict Detection
        $stmt_check = $pdo->prepare("SELECT id FROM events WHERE date = ? AND time = ? AND location = ? AND id != ?");
        $stmt_check->execute([$date, $time, $location, $event_id]);
        if ($stmt_check->fetch()) {
            $_SESSION['error'] = "Conflict detected! Another event is already scheduled at this date, time, and location.";
            header("Location: " . BASE_URL . "/admin/admin.php");
            exit;
        }

        $stmt = $pdo->prepare("UPDATE events SET event_type = ?, title = ?, description = ?, date = ?, time = ?, location = ?, max_participants = ? WHERE id = ?");
        if ($stmt->execute([$event_type, $title, $description, $date, $time, $location, $max, $event_id])) {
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
            // Validation: Prevent reminders for past events
            $event_datetime = strtotime($event['date'] . ' ' . ($event['time'] ?? '00:00:00'));
            if ($event_datetime < time()) {
                $_SESSION['error'] = "Cannot send reminders for an event that has already occurred.";
                header("Location: " . BASE_URL . "/admin/admin.php");
                exit;
            }

            $stmt_users = $pdo->prepare("SELECT u.email, u.name FROM registrations r JOIN users u ON r.user_id = u.id WHERE r.event_id = ? AND r.status = 'registered'");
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

    if ($action === 'remove_registration') {
        require_once __DIR__ . '/../includes/mail_config.php';
        $event_id = $_POST['event_id'] ?? '';
        $user_id = $_POST['user_id'] ?? '';

        // Fetch user and event details for the notification
        $stmt_info = $pdo->prepare("
            SELECT u.email, u.name as user_name, e.title as event_title, e.date, e.location 
            FROM registrations r 
            JOIN users u ON r.user_id = u.id 
            JOIN events e ON r.event_id = e.id 
            WHERE r.event_id = ? AND r.user_id = ?
        ");
        $stmt_info->execute([$event_id, $user_id]);
        $info = $stmt_info->fetch();

        if ($info) {
            // Remove the registration
            $stmt_del = $pdo->prepare("DELETE FROM registrations WHERE event_id = ? AND user_id = ?");
            if ($stmt_del->execute([$event_id, $user_id])) {
                // Send Cancellation Notification
                $subject = "Registration Cancelled - " . $info['event_title'];
                $body = "<h2>Hello " . htmlspecialchars($info['user_name']) . ",</h2>
                         <p>This is to inform you that your registration for <strong>" . htmlspecialchars($info['event_title']) . "</strong> has been cancelled by the administrator.</p>
                         <p><strong>Event Details:</strong><br>
                            Date: " . date('M d, Y', strtotime($info['date'])) . "<br>
                            Location: " . htmlspecialchars($info['location']) . "</p>
                         <p>If you have any questions, please contact the event organizer.</p>";
                
                sendEmail($info['email'], $subject, $body);
                $_SESSION['success'] = "Participant removed and notified successfully.";
            } else {
                $_SESSION['error'] = "Failed to remove participant.";
            }
        } else {
            $_SESSION['error'] = "Registration not found.";
        }
        header("Location: " . BASE_URL . "/admin/view_participants.php?event_id=" . $event_id);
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
