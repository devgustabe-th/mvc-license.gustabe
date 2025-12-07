<?php
class KeyController {
    public function __construct() { requireLogin(); }

    public function index() {
        $conn = connectDB();
        
        // --- 1. รับค่าตัวกรอง (Filters) ---
        $search     = clean($conn, $_GET['search'] ?? '');
        $product_id = (int)($_GET['product_id'] ?? 0);
        $limit      = (int)($_GET['limit'] ?? 10); // จำนวนต่อหน้า (Default 10)
        $page_num   = (int)($_GET['p'] ?? 1);      // หน้าปัจจุบัน
        if ($page_num < 1) $page_num = 1;
        
        // --- 2. สร้าง SQL เงื่อนไข (WHERE) ---
        $where = "WHERE 1=1"; // เทคนิคเพื่อให้ต่อ AND ได้ง่ายๆ
        
        if (!empty($search)) {
            // ค้นหาจาก Key, ชื่อลูกค้า, หรืออีเมล
            $where .= " AND (k.key_string LIKE '%$search%' OR c.name LIKE '%$search%' OR c.email LIKE '%$search%')";
        }
        
        if ($product_id > 0) {
            $where .= " AND k.product_id = $product_id";
        }

        // --- 3. คำนวณ Pagination ---
        // นับจำนวนทั้งหมดก่อน
        $count_sql = "SELECT COUNT(*) as total 
                      FROM gustabe_license_keys k 
                      LEFT JOIN gustabe_license_customers c ON k.customer_id = c.id 
                      $where";
        $total_rows = $conn->query($count_sql)->fetch_assoc()['total'];
        
        // คำนวณจำนวนหน้า
        $total_pages = ceil($total_rows / $limit);
        $offset = ($page_num - 1) * $limit;

        // --- 4. ดึงข้อมูลจริง (Query Data) ---
        $sql = "SELECT k.*, p.name as product_name, c.name as customer_name, c.email as customer_email,
                (SELECT COUNT(*) FROM gustabe_license_activations a WHERE a.license_id = k.id) as active_count,
                p.default_max_activations, p.default_duration_days
                FROM gustabe_license_keys k
                JOIN gustabe_license_products p ON k.product_id = p.id
                LEFT JOIN gustabe_license_customers c ON k.customer_id = c.id
                $where
                ORDER BY k.id DESC
                LIMIT $offset, $limit";
                
        $keys = $conn->query($sql);
        
        // ดึงรายชื่อ Product สำหรับ Dropdown ตัวกรอง
        $products = $conn->query("SELECT * FROM gustabe_license_products ORDER BY name ASC");
        
        // ดึงรายชื่อ Customer สำหรับ Modal สร้าง Key (เหมือนเดิม)
        $customers_res = $conn->query("SELECT * FROM gustabe_license_customers ORDER BY name ASC");
        $customers_options = [];
        while($c = $customers_res->fetch_assoc()) { $customers_options[] = $c; }

        $conn->close();

        // ส่งตัวแปรไปที่ View
        $page_title = 'License Keys';
        $current_page = 'keys';
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/keys/index.php';
        require_once 'views/layouts/footer.php';
    }

    // ... (ฟังก์ชัน create, revoke, delete คงเดิม ไม่ต้องแก้) ...
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $conn = connectDB();
            $product_id = (int)$_POST['product_id'];
            $customer_id = (int)$_POST['customer_id'];
            $max_activations = (int)$_POST['max_activations'];
            $amount = (int)$_POST['amount'];
            
            $prod = $conn->query("SELECT * FROM gustabe_license_products WHERE id = $product_id")->fetch_assoc();
            
            if ($prod) {
                $stmt = $conn->prepare("INSERT INTO gustabe_license_keys (key_string, product_id, customer_id, status, max_activations_override) VALUES (?, ?, ?, 'inactive', ?)");
                
                $success_count = 0;
                for ($i = 0; $i < $amount; $i++) {
                    $tokens = [];
                    for ($j = 0; $j < 4; $j++) { $tokens[] = strtoupper(bin2hex(random_bytes(2))); }
                    $key_string = implode('-', $tokens);
                    
                    $max_override = ($max_activations > 0) ? $max_activations : NULL;
                    $cust_val = ($customer_id > 0) ? $customer_id : NULL;
                    
                    $stmt->bind_param("siis", $key_string, $product_id, $cust_val, $max_override);
                    if ($stmt->execute()) {
                        $success_count++;
                    }
                }
                setFlashAndRedirect('keys', "สร้าง $success_count Keys สำเร็จ!");
            }
            $conn->close();
        }
    }

    public function revoke() {
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $conn = connectDB();
            $conn->query("UPDATE gustabe_license_keys SET status = 'revoked' WHERE id = $id");
            $conn->close();
            setFlashAndRedirect('keys', 'ระงับ Key เรียบร้อยแล้ว', 'warning');
        }
    }

    public function delete() {
        if (isset($_GET['id']) && isSuperAdmin()) {
            $id = (int)$_GET['id'];
            $conn = connectDB();
            $conn->query("DELETE FROM gustabe_license_keys WHERE id = $id");
            $conn->close();
            setFlashAndRedirect('keys', 'ลบ Key ถาวรเรียบร้อยแล้ว', 'danger');
        }
    }
}
?>