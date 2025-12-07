<?php
/**
 * License Key Server API (Full Production - Secure & Accounting Ready)
 * Version: 2.6.0
 */

header('Content-Type: application/json');

// 1. โหลดระบบหลัก
if (!file_exists('app/config/db.php')) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server Config Error: Database file not found.']);
    exit;
}

require_once 'app/config/config.php';
require_once 'app/config/db.php';
require_once 'app/helpers/functions.php';

// -----------------------------------------------------------------------
// 2. HELPER FUNCTIONS
// -----------------------------------------------------------------------

function writeLog($conn, $license_id, $action, $detail) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $action = $conn->real_escape_string($action);
    $detail = $conn->real_escape_string($detail);
    $ip = $conn->real_escape_string($ip);
    $lic_val = ($license_id) ? $license_id : "NULL";
    $sql = "INSERT INTO gustabe_license_logs (license_id, action, detail, ip_address) VALUES ($lic_val, '$action', '$detail', '$ip')";
    $conn->query($sql);
}

// -----------------------------------------------------------------------
// 3. MAIN INPUT HANDLING
// -----------------------------------------------------------------------

$data = $_POST; 
if (empty($data)) {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    if (!is_array($data)) $data = [];
}
if (empty($data)) {
    $data = $_GET;
} else {
    $data = array_merge($_GET, $data);
}

$endpoint = $data['endpoint'] ?? '';

if (empty($endpoint)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Endpoint parameter is missing.']);
    exit;
}

// =======================================================================
// 🔒 SECURITY GATE: แยกสิทธิ์ Public vs Private
// =======================================================================

// รายชื่อคำสั่งที่ลูกค้าทำเองได้ (ไม่ต้องใช้ Secret Key)
$public_endpoints = ['activate', 'deactivate', 'validate', 'check_update'];

if ( ! in_array( $endpoint, $public_endpoints ) ) {
    // ถ้าเป็นคำสั่งอันตราย (create_key, get_all_products) ต้องเช็คกุญแจ
    $secret = $data['api_secret'] ?? $_GET['api_secret'] ?? '';
    
    // API_SECRET_KEY มาจากไฟล์ config.php
    if ( $secret !== API_SECRET_KEY ) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Authentication failed: Invalid Secret Key']);
        exit;
    }
}

$conn = connectDB();

$license_key = clean($conn, $data['license_key'] ?? '');
$domain      = clean($conn, $data['domain'] ?? '');

// =======================================================================
// ACTION: ACTIVATE (Public)
// =======================================================================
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
        writeLog($conn, $key_data['id'], 'activate_failed', "Wrong Product (Sent: $product_slug)");
        echo json_encode(['status' => 'error', 'message' => 'Key ไม่ตรงกับ Product']);
        exit;
    }
    if ($key_data['status'] !== 'active' && $key_data['status'] !== 'inactive') {
        writeLog($conn, $key_data['id'], 'activate_failed', "Status: " . $key_data['status']);
        echo json_encode(['status' => 'error', 'message' => 'Key ถูกระงับหรือหมดอายุ']);
        exit;
    }

    // Check Duplicate
    $check_res = $conn->query("SELECT id, expiry_date FROM gustabe_license_activations WHERE license_id = {$key_data['id']} AND domain = '$domain'");
    if ($check_res->num_rows > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Already active', 'expiry_date' => $check_res->fetch_assoc()['expiry_date']]);
        exit;
    }

    // Check Limit
    $limit = $key_data['max_activations_override'] ?? $key_data['default_max_activations'];
    $count = $conn->query("SELECT COUNT(*) as c FROM gustabe_license_activations WHERE license_id = {$key_data['id']}")->fetch_assoc()['c'];

    if ($count >= $limit) {
        writeLog($conn, $key_data['id'], 'activate_failed', "Limit reached");
        echo json_encode(['status' => 'error', 'message' => "Activation limit reached"]);
        exit;
    }

    // Calculate Expiry
    $duration = $key_data['default_duration_days'];
    $add_days = ($duration == 0) ? 36500 : $duration; // 0 = 100 years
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

// =======================================================================
// ACTION: VALIDATE (Public)
// =======================================================================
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

// =======================================================================
// ACTION: DEACTIVATE (Public)
// =======================================================================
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

// =======================================================================
// ACTION: CHECK UPDATE (Public)
// =======================================================================
} elseif ($endpoint === 'check_update') {
    $product_slug = clean($conn, $data['product_slug'] ?? $_GET['product_slug'] ?? '');
    $current_version = clean($conn, $data['current_version'] ?? $_GET['current_version'] ?? '0.0.0');
    
    // Telemetry Update
    $license_key_chk = clean($conn, $data['license_key'] ?? $_GET['license_key'] ?? '');
    $domain_chk      = clean($conn, $data['domain'] ?? $_GET['domain'] ?? '');
    $wp_version      = clean($conn, $data['wp_version'] ?? $_GET['wp_version'] ?? '');
    
    if (!empty($license_key_chk) && !empty($domain_chk)) {
        $php_version = clean($conn, $data['php_version'] ?? $_GET['php_version'] ?? '');
        $server_software = clean($conn, $data['server_software'] ?? $_GET['server_software'] ?? '');
        
        $sql_find = "SELECT a.id FROM gustabe_license_activations a JOIN gustabe_license_keys k ON a.license_id = k.id WHERE k.key_string = '$license_key_chk' AND a.domain = '$domain_chk' LIMIT 1";
        $res_find = $conn->query($sql_find);
        if ($res_find->num_rows > 0) {
            $act_id = $res_find->fetch_assoc()['id'];
            $update_sql = "UPDATE gustabe_license_activations SET wp_version='$wp_version', php_version='$php_version', server_software='$server_software', last_seen=NOW() WHERE id=$act_id";
            $conn->query($update_sql);
        }
    }

    $prod_res = $conn->query("SELECT id, slug FROM gustabe_license_products WHERE slug = '$product_slug' LIMIT 1");
    if ($prod_res->num_rows === 0) {
        http_response_code(404); echo json_encode(['status' => 'error', 'message' => 'Product not found']); exit;
    }
    $product = $prod_res->fetch_assoc();

    $ver_sql = "SELECT * FROM gustabe_license_versions WHERE product_id = {$product['id']} ORDER BY id DESC LIMIT 1";
    $ver_res = $conn->query($ver_sql);

    if ($ver_res->num_rows > 0) {
        $latest = $ver_res->fetch_assoc();
        if (version_compare($latest['version'], $current_version, '>')) {
            echo json_encode([
                'new_version' => $latest['version'],
                'package'     => $latest['package_url'],
                'slug'        => $product['slug'],
                'url'         => BASE_URL,
                'sections'    => ['description' => 'Latest update', 'changelog' => nl2br($latest['changelog'])]
            ]);
            exit;
        }
    }
    echo json_encode(['status' => 'no_update', 'message' => 'Plugin is up to date']);

// =======================================================================
// ACTION: CREATE KEY (Private - Requires Secret)
// =======================================================================
} elseif ($endpoint === 'create_key') {
    
    $product_slug = clean($conn, $data['product_slug'] ?? '');
    $email        = clean($conn, $data['customer_email'] ?? '');
    $name         = clean($conn, $data['customer_name'] ?? 'Customer');
    $order_ref    = clean($conn, $data['order_ref'] ?? '');
    $quantity     = (int)($data['quantity'] ?? 1);
    $days_to_add  = (int)($data['days'] ?? 365);

    $price          = (float)($data['price'] ?? 0.00);
    $currency       = clean($conn, $data['currency'] ?? 'THB');
    $payment_method = clean($conn, $data['payment_method'] ?? 'manual');
    $order_id       = clean($conn, $data['order_id'] ?? $order_ref);
    $gateway_fee    = (float)($data['gateway_fee'] ?? 0.00);
    $net_revenue    = $price - $gateway_fee;
    
    if (empty($product_slug) || empty($email)) {
        http_response_code(400); echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']); exit;
    }

    $prod_res = $conn->query("SELECT * FROM gustabe_license_products WHERE slug = '$product_slug' LIMIT 1");
    if ($prod_res->num_rows === 0) {
        http_response_code(404); echo json_encode(['status' => 'error', 'message' => 'Product not found']); exit;
    }
    $product = $prod_res->fetch_assoc();

    $cust_res = $conn->query("SELECT id FROM gustabe_license_customers WHERE email = '$email' LIMIT 1");
    if ($cust_res->num_rows > 0) {
        $customer_id = $cust_res->fetch_assoc()['id'];
    } else {
        $insert_cust = "INSERT INTO gustabe_license_customers (name, email, notes) VALUES ('$name', '$email', 'Auto-created from API ($order_ref)')";
        if ($conn->query($insert_cust)) {
            $customer_id = $conn->insert_id;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create customer record']); exit;
        }
    }

    // Check for Renewal
    $existing_key_sql = "SELECT id, key_string, status FROM gustabe_license_keys WHERE customer_id = $customer_id AND product_id = {$product['id']} AND status != 'revoked' ORDER BY id DESC LIMIT 1";
    $existing_key_res = $conn->query($existing_key_sql);

    $result_keys = [];
    $action_type = '';

    if ($existing_key_res->num_rows > 0) {
        // Renew
        $action_type = 'renewed';
        $key_data = $existing_key_res->fetch_assoc();
        $key_id = $key_data['id'];
        $result_keys[] = $key_data['key_string'];

        // Extend Activations
        $act_res = $conn->query("SELECT id, expiry_date FROM gustabe_license_activations WHERE license_id = $key_id");
        if ($act_res->num_rows > 0) {
            while ($act = $act_res->fetch_assoc()) {
                $current_expiry = strtotime($act['expiry_date']);
                $now = time();
                $new_timestamp = ($current_expiry > $now) ? ($current_expiry + ($days_to_add * 86400)) : ($now + ($days_to_add * 86400));
                $new_date = date('Y-m-d H:i:s', $new_timestamp);
                $conn->query("UPDATE gustabe_license_activations SET expiry_date = '$new_date' WHERE id = {$act['id']}");
            }
        }
        $conn->query("UPDATE gustabe_license_keys SET status = 'active' WHERE id = $key_id");
        
        $sql_trans = "INSERT INTO gustabe_license_transactions (license_id, order_id, amount, currency, gateway_fee, net_revenue, payment_method, transaction_type) 
                      VALUES ($key_id, '$order_id', $price, '$currency', $gateway_fee, $net_revenue, '$payment_method', 'renewal')";
        $conn->query($sql_trans);

        writeLog($conn, $key_id, 'api_renew_key', "Renewed ($order_id). Amount: $price");

    } else {
        // Create New
        $action_type = 'created';
        for ($i = 0; $i < $quantity; $i++) {
            $tokens = []; for ($j = 0; $j < 4; $j++) { $tokens[] = strtoupper(bin2hex(random_bytes(2))); }
            $key_string = implode('-', $tokens);
            
            $sql = "INSERT INTO gustabe_license_keys (key_string, product_id, customer_id, status, order_id) 
                    VALUES ('$key_string', {$product['id']}, $customer_id, 'inactive', '$order_id')";
            
            if ($conn->query($sql)) {
                $new_key_id = $conn->insert_id;
                $result_keys[] = $key_string;
                
                $item_price = ($quantity > 0) ? ($price / $quantity) : $price;
                $item_net = ($quantity > 0) ? ($net_revenue / $quantity) : $net_revenue;
                
                $sql_trans = "INSERT INTO gustabe_license_transactions (license_id, order_id, amount, currency, gateway_fee, net_revenue, payment_method, transaction_type) 
                              VALUES ($new_key_id, '$order_id', $item_price, '$currency', 0, $item_net, '$payment_method', 'new_sale')";
                $conn->query($sql_trans);

                writeLog($conn, $new_key_id, 'api_create_key', "Created ($order_id). Price: $item_price");
            }
        }
    }

    if (count($result_keys) > 0) {
        echo json_encode([
            'status' => 'success',
            'message' => ($action_type == 'renewed') ? 'License renewed' : 'Key generated',
            'action' => $action_type,
            'keys' => $result_keys
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }

// =======================================================================
// ACTION: GET ALL PRODUCTS (Private - Requires Secret)
// =======================================================================
} elseif ($endpoint === 'get_all_products') {
    
    $sql = "SELECT name, slug FROM gustabe_license_products ORDER BY name ASC";
    $result = $conn->query($sql);

    $products = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $products[] = [
                'name' => $row['name'],
                'slug' => $row['slug']
            ];
        }
    }

    echo json_encode([
        'status' => 'success', 
        'products' => $products
    ]);

} else {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Endpoint not found']);
}

$conn->close();
?>