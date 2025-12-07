<?php
class CustomerController {
    public function __construct() { requireLogin(); }

    public function index() {
        $conn = connectDB();
        $sql = "SELECT c.*, (SELECT COUNT(*) FROM gustabe_license_keys k WHERE k.customer_id = c.id) as key_count 
                FROM gustabe_license_customers c ORDER BY c.id DESC";
        $customers = $conn->query($sql);
        $conn->close();

        $page_title = 'Customers';
        $current_page = 'customers';
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/customers/index.php';
        require_once 'views/layouts/footer.php';
    }

    public function view() {
        if (!isset($_GET['id'])) header("Location: index.php?page=customers");
        $id = (int)$_GET['id'];
        
        $conn = connectDB();
        $cust = $conn->query("SELECT * FROM gustabe_license_customers WHERE id = $id")->fetch_assoc();
        if(!$cust) die('Customer not found');

        $keys = $conn->query("SELECT k.*, p.name as p_name, (SELECT COUNT(*) FROM gustabe_license_activations a WHERE a.license_id=k.id) as ac FROM gustabe_license_keys k JOIN gustabe_license_products p ON k.product_id=p.id WHERE k.customer_id=$id ORDER BY k.id DESC");
        
        $logs = $conn->query("SELECT l.*, k.key_string FROM gustabe_license_logs l JOIN gustabe_license_keys k ON l.license_id=k.id WHERE k.customer_id=$id ORDER BY l.id DESC LIMIT 50");
        $conn->close();

        $page_title = $cust['name'];
        $current_page = 'customers';
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/customers/view.php';
        require_once 'views/layouts/footer.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $conn = connectDB();
            $action = $_POST['action'];
            $name = clean($conn, $_POST['name']);
            $email = clean($conn, $_POST['email']);
            // ... (รับค่าอื่นๆ phone, company etc.) ...
            
            if ($action == 'add_customer') {
                $sql = "INSERT INTO gustabe_license_customers (name, email) VALUES ('$name', '$email')";
                if ($conn->query($sql)) setFlashAndRedirect('customers', 'เพิ่มลูกค้าสำเร็จ');
            }
            // ... (Logic Edit) ...
            $conn->close();
        }
    }
    
    public function revokeKey() {
        if (isset($_GET['key_id']) && isset($_GET['cust_id'])) {
            $key_id = (int)$_GET['key_id'];
            $cust_id = (int)$_GET['cust_id'];
            $conn = connectDB();
            $conn->query("UPDATE gustabe_license_keys SET status='revoked' WHERE id=$key_id");
            $conn->close();
            header("Location: index.php?page=customer_view&id=$cust_id");
            exit();
        }
    }
}
?>