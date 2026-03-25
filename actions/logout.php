<?php
session_start();
session_destroy();
require __DIR__ . "/../includes/config.php"; header("Location: " . BASE_URL . "/index.php");
exit;
