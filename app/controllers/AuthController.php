<?php
class AuthController {
    public function login() {
        redirectIfLoggedIn();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $conn = connectDB();
            $username = clean($conn, $_POST['username']);
            $password = $_POST['password'];

            $sql = "SELECT id, username, password, role FROM gustabe_license_users WHERE username = '$username' LIMIT 1";
            $result = $conn->query($sql);

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    header("Location: index.php?page=dashboard");
                    exit();
                } else {
                    $error = "รหัสผ่านไม่ถูกต้อง";
                }
            } else {
                $error = "ไม่พบชื่อผู้ใช้นี้";
            }
            $conn->close();
        }
        require_once 'views/auth/login.php';
    }

    public function logout() {
        $_SESSION = [];
        session_unset();
        session_destroy();
        header("Location: index.php?page=login");
        exit();
    }
}
?>