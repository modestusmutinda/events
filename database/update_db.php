<?php
require __DIR__ . '/../includes/config.php';
try {
    $pdo->exec("ALTER TABLE events ADD COLUMN time TIME DEFAULT '00:00:00', ADD COLUMN max_participants INT DEFAULT 100");
    echo "Columns added successfully";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
