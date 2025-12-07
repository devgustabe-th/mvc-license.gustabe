<?php
// app/config/db.php
require_once __DIR__ . '/config.php';

function connectDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("<h3>Database Connection Error</h3><p>ไม่สามารถเชื่อมต่อฐานข้อมูลได้</p>");
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}
?>