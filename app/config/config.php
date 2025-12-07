<?php
// app/config/config.php

if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) { die('Access Denied'); }

// 1. โหลดตัวอ่าน .env
require_once __DIR__ . '/env.php';

// 2. สั่งให้อ่านไฟล์ .env ที่ Root (ถอยออกไป 2 ชั้น: app/config/ -> app/ -> root)
loadEnv(__DIR__ . '/../../.env');

// 3. เริ่ม Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 4. กำหนดค่าคงที่
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? '');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? '');

define('BASE_URL', $_ENV['APP_URL'] ?? '');
define('API_SECRET_KEY', $_ENV['API_SECRET_KEY'] ?? '');
define('APP_NAME', 'Gustabe License Manager');

date_default_timezone_set('Asia/Bangkok');
?>