<?php
define('BASE_URL', '/events');
define('BASE_PATH', dirname(__DIR__));

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "events_db";

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    // Create DB if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
