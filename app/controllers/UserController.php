<?php
class UserController {
    public function __construct() {
        requireLogin();
        if (!isSuperAdmin()) {
            die('<div class="container mt-5 text-center alert alert-danger">Access Denied</div>');
        }
    }

    public function index() {
        $conn = connectDB();
        $users_res = $conn->query("SELECT * FROM gustabe_license_users ORDER BY id ASC");
        $conn->close();

        $page_title = 'User Management';
        $current_page = 'users';
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/users/index.php';
        require_once 'views/layouts/footer.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $conn = connectDB();
            $username = clean($conn, $_POST['username']);
            $password = $_POST['password'];
            $role = clean($conn, $_POST['role']);

            $check = $conn->query("SELECT id FROM gustabe_license_users WHERE username = '$username'");
            if ($check->num_rows > 0) {
                setFlashAndRedirect('users', 'Error: ชื่อซ้ำ', 'danger');
            } else {
                $hash = hashPassword($password);
                $sql = "INSERT INTO gustabe_license_users (username, password, role) VALUES ('$username', '$hash', '$role')";
                if ($conn->query($sql)) setFlashAndRedirect('users', 'เพิ่มผู้ใช้สำเร็จ');
            }
            $conn->close();
        }
    }

    public function delete() {
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            if ($id == $_SESSION['user_id']) {
                setFlashAndRedirect('users', 'ลบตัวเองไม่ได้', 'warning');
            } else {
                $conn = connectDB();
                $conn->query("DELETE FROM gustabe_license_users WHERE id = $id");
                $conn->close();
                setFlashAndRedirect('users', 'ลบผู้ใช้สำเร็จ', 'success');
            }
        }
    }
}
?>