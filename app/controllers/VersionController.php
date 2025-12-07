<?php
class VersionController {
    public function __construct() { requireLogin(); }

    public function index() {
        $conn = connectDB();
        $products_res = $conn->query("SELECT * FROM gustabe_license_products ORDER BY name ASC");
        
        $versions_res = $conn->query("SELECT v.*, p.name as product_name 
                                      FROM gustabe_license_versions v 
                                      JOIN gustabe_license_products p ON v.product_id = p.id 
                                      ORDER BY v.id DESC LIMIT 20");
        $conn->close();

        $page_title = 'Version Control';
        $current_page = 'versions';
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/versions/index.php';
        require_once 'views/layouts/footer.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_version') {
            $conn = connectDB();
            $product_id = (int)$_POST['product_id'];
            $version = clean($conn, $_POST['version']);
            $changelog = clean($conn, $_POST['changelog']);
            
            if (isset($_FILES['package_zip']) && $_FILES['package_zip']['error'] == 0) {
                $filename = $_FILES['package_zip']['name'];
                $ext = pathinfo($filename, PATHINFO_EXTENSION);
                
                if (strtolower($ext) == 'zip') {
                    $prod = $conn->query("SELECT slug FROM gustabe_license_products WHERE id = $product_id")->fetch_assoc();
                    $new_filename = $prod['slug'] . '-' . $version . '.zip';
                    
                    // Path อ้างอิงจาก Root ของโปรเจกต์
                    $upload_path = 'downloads/' . $new_filename; 
                    
                    if (move_uploaded_file($_FILES['package_zip']['tmp_name'], $upload_path)) {
                        $full_url = BASE_URL . $upload_path;
                        $sql = "INSERT INTO gustabe_license_versions (product_id, version, package_url, changelog) 
                                VALUES ($product_id, '$version', '$full_url', '$changelog')";
                        
                        if ($conn->query($sql)) {
                            setFlashAndRedirect('versions', "อัปโหลดเวอร์ชัน $version สำเร็จ!");
                        }
                    } else {
                        setFlashAndRedirect('versions', 'Error: ย้ายไฟล์ไม่ได้ (เช็ค Permission 777)', 'danger');
                    }
                } else {
                    setFlashAndRedirect('versions', 'Error: ต้องเป็นไฟล์ .zip เท่านั้น', 'danger');
                }
            }
            $conn->close();
        }
    }
}
?>