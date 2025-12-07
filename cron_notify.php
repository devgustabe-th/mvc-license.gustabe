<?php
/**
 * Cron Job Script: Email Notification
 * หน้าที่: ตรวจสอบวันหมดอายุและส่งเมลเตือนลูกค้า
 * วิธีใช้: ตั้ง Cron Job ให้เรียกไฟล์นี้วันละ 1 ครั้ง (เช่น 09:00 น.)
 */

// ปิดการแสดง Error หน้าจอ (แต่ให้ Log แทน)
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// 1. โหลดระบบ DB (อ้างอิงตามโครงสร้าง MVC)
if (!file_exists('app/config/db.php')) {
    die("Error: Config file not found.");
}
require_once 'app/config/config.php';
require_once 'app/config/db.php';
require_once 'app/helpers/functions.php';

$conn = connectDB();

echo "<h1>🚀 Starting License Check...</h1>";

// ---------------------------------------------------------
// ตั้งค่าการแจ้งเตือน (ระยะเวลาที่ต้องการเตือน)
// ---------------------------------------------------------
$notify_days = [
    7 => 'อีก 7 วัน',  // เตือนล่วงหน้า 1 สัปดาห์
    3 => 'อีก 3 วัน',  // เตือนโค้งสุดท้าย
    0 => 'วันนี้'      // เตือนวันหมดอายุ
];

// ---------------------------------------------------------
// PROCESS
// ---------------------------------------------------------
$count_sent = 0;

foreach ($notify_days as $days => $label) {
    
    // คำนวณวันที่เป้าหมาย (วันนี้ + X วัน)
    $target_date = date('Y-m-d', strtotime("+$days days"));
    
    echo "Checking for expiry on: <strong>$target_date</strong> ($label)...<br>";

    // Query หา Activation ที่จะหมดอายุในวันนั้นเป๊ะๆ
    // Join ตารางให้ครบ เพื่อเอาอีเมลลูกค้าและชื่อ Product
    $sql = "SELECT a.id as activation_id, a.expiry_date, 
                   c.name as customer_name, c.email as customer_email, 
                   p.name as product_name, k.key_string
            FROM gustabe_license_activations a
            JOIN gustabe_license_keys k ON a.license_id = k.id
            JOIN gustabe_license_products p ON k.product_id = p.id
            JOIN gustabe_license_customers c ON k.customer_id = c.id
            WHERE DATE(a.expiry_date) = '$target_date'
            AND k.status != 'revoked'"; // ไม่เตือนคีย์ที่โดนแบน

    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            
            // ส่งอีเมล
            if (sendNotificationEmail($row, $days)) {
                
                // บันทึก Log
                $log_msg = "Sent email to {$row['customer_email']} (Expires in $days days)";
                $action  = ($days == 0) ? 'notify_expired' : 'notify_warning';
                
                // บันทึกลง gustabe_license_logs
                $esc_detail = $conn->real_escape_string($log_msg);
                $conn->query("INSERT INTO gustabe_license_logs (license_id, action, detail) VALUES (NULL, '$action', '$esc_detail')");
                
                echo "<span style='color:green;'>[SENT]</span> $log_msg<br>";
                $count_sent++;
            } else {
                echo "<span style='color:red;'>[FAIL]</span> Could not send to {$row['customer_email']}<br>";
            }
        }
    } else {
        echo "<span style='color:gray;'>- No licenses expiring in $days days.</span><br>";
    }
    echo "<hr>";
}

echo "<h3>✅ Job Done. Total emails sent: $count_sent</h3>";
$conn->close();

// ---------------------------------------------------------
// FUNCTION: ส่งอีเมล (ใช้ mail() ธรรมดาของ PHP)
// ---------------------------------------------------------
function sendNotificationEmail($data, $days_left) {
    
    $to = $data['customer_email'];
    $product = $data['product_name'];
    $key = $data['key_string'];
    $expiry = date('d M Y', strtotime($data['expiry_date']));
    
    // ลิงก์ไปหน้าสินค้า (เพื่อให้เขาซื้อต่ออายุ)
    // *** แก้ไขตรงนี้ให้เป็นลิงก์ร้านค้าของคุณ ***
    $renew_link = "https://gustabe.com/shop/"; 

    // หัวข้ออีเมล
    if ($days_left == 0) {
        $subject = "⚠️ License หมดอายุแล้ว: $product";
        $urge_txt = "License ของคุณหมดอายุในวันนี้";
    } else {
        $subject = "แจ้งเตือน: License จะหมดอายุใน $days_left วัน ($product)";
        $urge_txt = "License ของคุณกำลังจะหมดอายุในอีก $days_left วัน";
    }

    // เนื้อหาอีเมล (HTML)
    $message = "
    <html>
    <head><title>$subject</title></head>
    <body style='font-family: sans-serif; color: #333;'>
        <h2>เรียนคุณ {$data['customer_name']},</h2>
        <p>$urge_txt</p>
        
        <div style='background: #f9f9f9; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;'>
            <strong>Product:</strong> $product<br>
            <strong>License Key:</strong> $key<br>
            <strong>Expiry Date:</strong> $expiry
        </div>
        
        <p>กรุณาต่ออายุเพื่อใช้งานได้อย่างต่อเนื่องและรับอัปเดตเวอร์ชันใหม่</p>
        
        <p>
            <a href='$renew_link' style='background: #007bff; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>
                ต่ออายุทันที (Renew Now)
            </a>
        </p>
        
        <p><small>หากท่านต่ออายุแล้ว โปรดเพิกเฉยต่ออีเมลฉบับนี้</small></p>
        <p>ขอบคุณครับ,<br>Gustabe Team</p>
    </body>
    </html>
    ";

    // Header
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Gustabe License System <no-reply@gustabe.com>" . "\r\n"; // แก้เป็นอีเมลของคุณ

    // ส่งเมล
    return mail($to, $subject, $message, $headers);
}
?>