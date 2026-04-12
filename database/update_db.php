<?php
require __DIR__ . '/../includes/config.php';
try {
    $pdo->exec("ALTER TABLE events ADD COLUMN time TIME DEFAULT '00:00:00', ADD COLUMN max_participants INT DEFAULT 100");
    $pdo->exec("ALTER TABLE events ADD COLUMN event_type VARCHAR(50) DEFAULT 'Seminar' AFTER id");
    echo "Columns added successfully";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        // Handle consecutive updates gracefully
        try {
            $pdo->exec("ALTER TABLE events ADD COLUMN event_type VARCHAR(50) DEFAULT 'Seminar' AFTER id");
            echo "event_type added successfully";
        } catch (Exception $ex) {
             echo "Columns already exist.";
        }
    } else {
        echo "Error: " . $e->getMessage();
    }
}
