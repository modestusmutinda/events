<?php
require __DIR__ . '/../includes/config.php';

$sql = file_get_contents(__DIR__ . '/database.sql');
try {
    $pdo->exec($sql);
    echo "Database tables created successfully!\n";
} catch (PDOException $e) {
    echo "Error creating tables: " . $e->getMessage() . "\n";
}
