<?php
// This script is meant to be run via cron daily (e.g. 0 8 * * *)
// php /path/to/htdocs/events/cron_reminder.php

require dirname(__DIR__) . '/includes/config.php';
require dirname(__DIR__) . '/includes/mail_config.php';

$tomorrow = date('Y-m-d', strtotime('+1 day'));

echo "Running cron reminder for events on: $tomorrow\n";

$stmt = $pdo->prepare("SELECT id, event_type, title, location, date FROM events WHERE date = ?");
$stmt->execute([$tomorrow]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($events)) {
    echo "No events tomorrow.\n";
    exit;
}

foreach ($events as $event) {
    echo "Processing event: {$event['title']} (ID: {$event['id']})\n";

    // Get all registered participants
    $stmt_users = $pdo->prepare("
        SELECT u.email, u.name 
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        WHERE r.event_id = ?
    ");
    $stmt_users->execute([$event['id']]);
    $participants = $stmt_users->fetchAll(PDO::FETCH_ASSOC);

    foreach ($participants as $user) {
        $full_title = ($event['event_type'] ?? 'Seminar') . ': ' . $event['title'];
        $subject = "Reminder: Upcoming Event Tomorrow - " . $full_title;
        $body = "<h2>Hello " . htmlspecialchars($user['name']) . ",</h2>
                 <p>This is a friendly reminder for <strong>" . htmlspecialchars($full_title) . "</strong> happening tomorrow!</p>
                 <p><strong>Date:</strong> " . date('M d, Y', strtotime($event['date'])) . "<br>
                 <strong>Location:</strong> " . htmlspecialchars($event['location']) . "</p>
                 <p>See you soon!</p>";
        
        // Use output buffering to catch potential strict standard notices from older PHPMailer
        ob_start();
        $success = sendEmail($user['email'], $subject, $body);
        $err = ob_get_clean();
        
        if ($success) {
            echo " - Sent to: {$user['email']}\n";
        } else {
            echo " - Failed to send to: {$user['email']} \n";
        }
    }
}

echo "Cron run complete.\n";
