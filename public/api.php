<?php
/**
 * License Key Server API (Fixed Authentication Logic)
 * แก้ปัญหา: รับ Endpoint จาก URL (GET) เพื่อให้ check_update ผ่านได้
 */

header('Content-Type: application/json');

// 1. โหลดระบบหลัก
require_once 'includes/db.php';

// ----------------------------------------------------
// 2. HELPER FUNCTIONS
// ----------------------------------------------------

function writeLog($conn, $license_id, $action, $detail) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $action = $conn->real_escape_string($action);
    $detail = $conn->real_escape_string($detail);
    $ip = $conn->real_escape_string($ip);
    $lic_val = ($license_id) ? $license_id : "NULL";
    $sql = "INSERT INTO gustabe_license_logs (license_id, action, detail, ip_address) VALUES ($lic_val, '$action', '$detail', '$ip')";
    $conn->query($sql);
}

function authenticateRequest($data) {
    // 1. หา Endpoint (ดูทั้งจาก POST และ GET URL)
    $endpoint = $data['endpoint'] ?? $_GET['endpoint'] ?? '';

    // 2. ถ้าเป็น 'check_update' ให้ปล่อยผ่านเลย (ไม่ต้องใช้ Secret Key)
    // เพื่อให้ WordPress เช็คเวอร์ชันได้ง่ายๆ
    if ($endpoint === 'check_update') {
        return; 
    }

    // 3. ถ้าเป็นคำสั่งอื่น (Activate/Deactivate) ต้องมี Secret Key ที่ถูกต้อง
    $secret = $data['api_secret'] ?? '';
    if ($secret !== API_SECRET_KEY) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Authentication failed: Invalid API Secret.']);
        exit;
    }
}

// ----------------------------------------------------
// 3. MAIN LOGIC
// ----------------------------------------------------

// อ่านข้อมูล POST (ถ้ามี)
$data = $_POST; 
if (empty($data)) {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    if (!is_array($data)) $data = [];
}

// ตรวจสอบสิทธิ์ (Auth) - โค้ดใหม่จะเช็ค $_GET['endpoint'] ด้วย
authenticateRequest($data);

// ตรวจสอบ Endpoint (เอาค่าที่แน่นอนมาใช้ต่อ)
$endpoint = $data['endpoint'] ?? $_GET['endpoint'] ?? '';

if (empty($endpoint)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Endpoint parameter is missing.']);
    exit;
}

// เชื่อมต่อ DB
$conn = connectDB();

// เตรียมตัวแปร Common
$license_key = clean($conn, $data['license_key'] ?? '');
$domain      = clean($conn, $data['domain'] ?? '');


// ====================================================
// ACTION: ACTIVATE
// ====================================================
if ($endpoint === 'activate') {
    if (empty($license_key) || empty($domain)) {
        http_response_code(400); echo json_encode(['status'=>'error', 'message'=>'Missing parameters']); exit;
    }

    $product_slug = clean($conn, $data['product_slug'] ?? '');

    $sql = "SELECT k.*, p.slug as product_slug, p.default_max_activations, p.default_duration_days 
            FROM gustabe_license_keys k
            JOIN gustabe_license_products p ON k.product_id = p.id
            WHERE k.key_string = '$license_key' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows === 0) {
        writeLog($conn, NULL, 'activate_failed', "Invalid Key: $license_key");
        echo json_encode(['status' => 'error', 'message' => 'License Key ไม่ถูกต้อง']);
        exit;
    }

    $key_data = $result->fetch_assoc();

    if ($key_data['product_slug'] !== $product_slug) {
        writeLog($conn, $key_data['id'], 'activate_failed', "Wrong Product");
        echo json_encode(['status' => 'error', 'message' => 'Key ไม่ตรงกับ Product']);
        exit;
    }

    if ($key_data['status'] !== 'active' && $key_data['status'] !== 'inactive') {
        writeLog($conn, $key_data['id'], 'activate_failed', "Status: " . $key_data['status']);
        echo json_encode(['status' => 'error', 'message' => 'Key ถูกระงับหรือหมดอายุ']);
        exit;
    }

    // เช็คซ้ำ
    $check_res = $conn->query("SELECT id, expiry_date FROM gustabe_license_activations WHERE license_id = {$key_data['id']} AND domain = '$domain'");
    if ($check_res->num_rows > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Already active', 'expiry_date' => $check_res->fetch_assoc()['expiry_date']]);
        exit;
    }

    // เช็ค Limit
    $limit = $key_data['max_activations_override'] ?? $key_data['default_max_activations'];
    $count = $conn->query("SELECT COUNT(*) as c FROM gustabe_license_activations WHERE license_id = {$key_data['id']}")->fetch_assoc()['c'];

    if ($count >= $limit) {
        writeLog($conn, $key_data['id'], 'activate_failed', "Limit reached");
        echo json_encode(['status' => 'error', 'message' => "Activation limit reached"]);
        exit;
    }

    // บันทึก
    $duration = $key_data['default_duration_days'];
    $add_days = ($duration == 0) ? 36500 : $duration;
    $expiry_date = date('Y-m-d H:i:s', time() + ($add_days * 86400));
    if (!empty($key_data['expiry_date_override'])) { $expiry_date = $key_data['expiry_date_override']; }

    $insert_sql = "INSERT INTO gustabe_license_activations (license_id, domain, expiry_date) VALUES ({$key_data['id']}, '$domain', '$expiry_date')";
    
    if ($conn->query($insert_sql) === TRUE) {
        if ($key_data['status'] === 'inactive') {
            $conn->query("UPDATE gustabe_license_keys SET status = 'active' WHERE id = {$key_data['id']}");
        }
        writeLog($conn, $key_data['id'], 'activate_success', "Domain: $domain");
        echo json_encode(['status' => 'success', 'message' => 'Activated Successfully', 'expiry_date' => $expiry_date]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }

// ====================================================
// ACTION: VALIDATE
// ====================================================
} elseif ($endpoint === 'validate') {
    if (empty($license_key) || empty($domain)) {
        http_response_code(400); echo json_encode(['status'=>'error', 'message'=>'Missing parameters']); exit;
    }

    $sql = "SELECT k.id, a.expiry_date FROM gustabe_license_keys k
            JOIN gustabe_license_activations a ON k.id = a.license_id
            WHERE k.key_string = '$license_key' AND a.domain = '$domain' AND k.status = 'active'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (strtotime($row['expiry_date']) < time()) {
            echo json_encode(['status' => 'invalid', 'message' => 'License Expired']);
        } else {
            echo json_encode(['status' => 'valid', 'message' => 'Valid', 'expiry_date' => $row['expiry_date']]);
        }
    } else {
        echo json_encode(['status' => 'invalid', 'message' => 'Invalid or Inactive']);
    }

// ====================================================
// ACTION: DEACTIVATE
// ====================================================
} elseif ($endpoint === 'deactivate') {
    if (empty($license_key) || empty($domain)) {
        http_response_code(400); echo json_encode(['status'=>'error', 'message'=>'Missing parameters']); exit;
    }

    $key_res = $conn->query("SELECT id FROM gustabe_license_keys WHERE key_string = '$license_key'");
    if ($key_res->num_rows === 0) {
        echo json_encode(['status' => 'success', 'message' => 'Key not found']);
        exit;
    }
    $key_id = $key_res->fetch_assoc()['id'];

    if ($conn->query("DELETE FROM gustabe_license_activations WHERE license_id = $key_id AND domain = '$domain'") === TRUE) {
        writeLog($conn, $key_id, 'deactivate', "Removed: $domain");
        echo json_encode(['status' => 'success', 'message' => 'Deactivated']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error']);
    }

// ====================================================
// ACTION: CHECK UPDATE (สำหรับ Auto-Update)
// ====================================================
} elseif ($endpoint === 'check_update') {
    
    // รับค่าจาก $_GET ก็ได้ $_POST ก็ได้
    $product_slug = clean($conn, $data['product_slug'] ?? $_GET['product_slug'] ?? '');
    $current_version = clean($conn, $data['current_version'] ?? $_GET['current_version'] ?? '0.0.0');

    // 1. หา Product
    $prod_res = $conn->query("SELECT id, slug FROM gustabe_license_products WHERE slug = '$product_slug' LIMIT 1");
    if ($prod_res->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Product not found']);
        exit;
    }
    $product = $prod_res->fetch_assoc();

    // 2. หาเวอร์ชันล่าสุด
    $ver_sql = "SELECT * FROM gustabe_license_versions WHERE product_id = {$product['id']} ORDER BY id DESC LIMIT 1";
    $ver_res = $conn->query($ver_sql);

    if ($ver_res->num_rows > 0) {
        $latest = $ver_res->fetch_assoc();
        
        // 3. เปรียบเทียบ (ถ้า Server ใหม่กว่า)
        if (version_compare($latest['version'], $current_version, '>')) {
            echo json_encode([
                'new_version' => $latest['version'],
                'package'     => $latest['package_url'],
                'slug'        => $product['slug'],
                'url'         => BASE_URL,
                'sections'    => [
                    'description' => 'Latest update for ' . $product['slug'],
                    'changelog'   => nl2br($latest['changelog'])
                ]
            ]);
            exit;
        }
    }

    echo json_encode(['status' => 'no_update', 'message' => 'Plugin is up to date']);

} else {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Endpoint not found']);
}

$conn->close();
?>