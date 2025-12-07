<?php
// app/controllers/DashboardController.php

class DashboardController {
    public function __construct() {
        requireLogin();
    }

    public function index() {
        $conn = connectDB();
        
        // 1. ตัวเลขสรุป (KPIs)
        $count_products = $conn->query("SELECT COUNT(*) as c FROM gustabe_license_products")->fetch_assoc()['c'];
        $count_keys = $conn->query("SELECT COUNT(*) as c FROM gustabe_license_keys")->fetch_assoc()['c'];
        $count_active = $conn->query("SELECT COUNT(*) as c FROM gustabe_license_activations")->fetch_assoc()['c'];
        
        // เพิ่ม: ยอด Activate ใน 7 วันล่าสุด (Growth Pulse)
        $seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
        $count_new_active = $conn->query("SELECT COUNT(*) as c FROM gustabe_license_activations WHERE activated_at >= '$seven_days_ago'")->fetch_assoc()['c'];
        
        // 2. ข้อมูลกราฟ (Activations ย้อนหลัง 30 วัน)
        $chart_labels = [];
        $chart_data = [];
        
        // วนลูป 30 วันย้อนหลัง
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $chart_labels[] = date('d M', strtotime($date)); // แกน X (เช่น 01 Dec)
            
            // Query นับจำนวนของวันนั้น
            $sql = "SELECT COUNT(*) as c FROM gustabe_license_activations WHERE DATE(activated_at) = '$date'";
            $chart_data[] = $conn->query($sql)->fetch_assoc()['c']; // แกน Y
        }

        // 3. สินค้ายอดนิยม (Top 5 Active)
        $top_products = $conn->query("SELECT p.name, COUNT(a.id) as active_count 
                                      FROM gustabe_license_products p
                                      LEFT JOIN gustabe_license_keys k ON p.id = k.product_id
                                      LEFT JOIN gustabe_license_activations a ON k.id = a.license_id
                                      GROUP BY p.id 
                                      ORDER BY active_count DESC LIMIT 5");

        // 4. Logs ล่าสุด
        $log_sql = "SELECT l.*, k.key_string 
                    FROM gustabe_license_logs l
                    LEFT JOIN gustabe_license_keys k ON l.license_id = k.id
                    ORDER BY l.id DESC LIMIT 8";
        $logs_res = $conn->query($log_sql);
        
        $conn->close();

        // ส่งข้อมูลไปที่ View
        $page_title = 'Dashboard';
        $current_page = 'dashboard';
        
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/dashboard/index.php';
        require_once 'views/layouts/footer.php';
    }
}
?>