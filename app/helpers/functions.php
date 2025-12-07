<?php
// app/helpers/functions.php

/**
 * ทำความสะอาดข้อมูลก่อนลง DB
 */
function clean($conn, $str) {
    return $conn->real_escape_string(trim($str));
}

/**
 * ตรวจสอบ Login (Auth)
 */
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        // ถ้ายังไม่ Login ให้ไปหน้า login (ผ่าน Router)
        header("Location: index.php?page=login");
        exit();
    }
}

/**
 * ตรวจสอบว่า Login แล้วหรือยัง (สำหรับหน้า Login)
 */
function redirectIfLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        header("Location: index.php?page=dashboard");
        exit();
    }
}

/**
 * ตรวจสอบ Role
 */
function requireRole($allowed_roles = []) {
    requireLogin();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        die("<h1>403 Forbidden</h1><p>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</p><a href='index.php'>กลับหน้าหลัก</a>");
    }
}

function isSuperAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin');
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * ฟังก์ชัน Redirect พร้อม Flash Message (ย้ายมาไว้กลาง)
 */
function setFlashAndRedirect($page, $message, $type = 'success') {
    $_SESSION['flash_msg'] = '<div class="alert alert-'.$type.'">'.$message.'</div>';
    header("Location: index.php?page=" . $page);
    exit();
}

/**
 * ฟังก์ชันแสดง Flash Message
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_msg'])) {
        echo $_SESSION['flash_msg'];
        unset($_SESSION['flash_msg']);
    }
}
?>