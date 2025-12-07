<?php
// app/controllers/ProductController.php

class ProductController {
    public function __construct() {
        requireLogin();
    }

    // แสดงรายการ
    public function index() {
        $conn = connectDB();
        // ดึง Product พร้อมนับ Key
        $sql = "SELECT p.*, (SELECT COUNT(*) FROM gustabe_license_keys k WHERE k.product_id = p.id) as key_count 
                FROM gustabe_license_products p ORDER BY p.id DESC";
        $products = $conn->query($sql);
        $conn->close();

        $page_title = 'Products';
        $current_page = 'products';
        
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/products/index.php';
        require_once 'views/layouts/footer.php';
    }

    // บันทึก (Add/Edit)
    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $conn = connectDB();
            $action = $_POST['action'] ?? '';
            
            // รับค่าจากฟอร์ม
            $name = clean($conn, $_POST['name']);
            $slug = clean($conn, $_POST['slug']);
            $max_act = (int)$_POST['default_max_activations'];
            $duration = (int)$_POST['default_duration_days'];

            if ($action == 'add_product') {
                // เช็คซ้ำ
                $check = $conn->query("SELECT id FROM gustabe_license_products WHERE slug = '$slug'");
                if ($check->num_rows == 0) {
                    $sql = "INSERT INTO gustabe_license_products (name, slug, default_max_activations, default_duration_days) 
                            VALUES ('$name', '$slug', $max_act, $duration)";
                    if ($conn->query($sql)) setFlashAndRedirect('products', 'เพิ่ม Product สำเร็จ!');
                }
            } 
            elseif ($action == 'edit_product') {
                $id = (int)$_POST['product_id'];
                $check = $conn->query("SELECT id FROM gustabe_license_products WHERE slug = '$slug' AND id != $id");
                if ($check->num_rows == 0) {
                    $sql = "UPDATE gustabe_license_products 
                            SET name='$name', slug='$slug', default_max_activations=$max_act, default_duration_days=$duration 
                            WHERE id=$id";
                    if ($conn->query($sql)) setFlashAndRedirect('products', 'แก้ไข Product สำเร็จ!');
                }
            }
            
            // ถ้าไม่ผ่านเงื่อนไข
            setFlashAndRedirect('products', 'Error: บันทึกไม่สำเร็จ (Slug อาจซ้ำ)', 'danger');
        }
    }

    // ลบ
    public function delete() {
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $conn = connectDB();
            $conn->query("DELETE FROM gustabe_license_products WHERE id = $id");
            $conn->close();
            setFlashAndRedirect('products', 'ลบข้อมูลเรียบร้อยแล้ว', 'warning');
        }
    }
}
?>