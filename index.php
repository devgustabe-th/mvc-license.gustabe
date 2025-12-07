<?php
// index.php - The Main Router

// 1. โหลด Config และ Helper
if (!file_exists('app/config/config.php')) {
    die("System Error: Missing configuration files.");
}

require_once 'app/config/config.php';
require_once 'app/config/db.php';
require_once 'app/helpers/functions.php';

// 2. Routing Logic
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$action = isset($_GET['action']) ? $_GET['action'] : 'index';

// รายชื่อหน้าที่อนุญาต (Whitelist)
// *** เพิ่ม 'expenses' และ 'accounting' เข้าไปที่นี่ ***
$allowed_pages = [
    'login', 'logout', 'dashboard', 
    'products', 'keys', 'customers', 
    'versions', 'users', 'integration',
    'expenses', 'accounting' 
];

if (in_array($page, $allowed_pages)) {
    switch ($page) {
        case 'login':
            require_once 'app/controllers/AuthController.php';
            $controller = new AuthController();
            $controller->login();
            break;

        case 'logout':
            require_once 'app/controllers/AuthController.php';
            $controller = new AuthController();
            $controller->logout();
            break;

        case 'dashboard':
            require_once 'app/controllers/DashboardController.php';
            $controller = new DashboardController();
            $controller->index();
            break;

        case 'products':
            require_once 'app/controllers/ProductController.php';
            $controller = new ProductController();
            if ($action == 'save') $controller->save();
            elseif ($action == 'delete') $controller->delete();
            else $controller->index();
            break;

        case 'keys':
            require_once 'app/controllers/KeyController.php';
            $controller = new KeyController();
            if ($action == 'create') $controller->create();
            elseif ($action == 'revoke') $controller->revoke();
            elseif ($action == 'delete') $controller->delete();
            else $controller->index();
            break;

        case 'customers':
            require_once 'app/controllers/CustomerController.php';
            $controller = new CustomerController();
            if ($action == 'view') $controller->view();
            elseif ($action == 'save') $controller->save();
            elseif ($action == 'revoke_key') $controller->revokeKey();
            else $controller->index();
            break;
            
        case 'versions':
            require_once 'app/controllers/VersionController.php';
            $controller = new VersionController();
            if ($action == 'save') $controller->save();
            else $controller->index();
            break;

        case 'users':
            require_once 'app/controllers/UserController.php';
            $controller = new UserController();
            if ($action == 'save') $controller->save();
            elseif ($action == 'delete') $controller->delete();
            else $controller->index();
            break;

        case 'integration':
            require_once 'app/controllers/IntegrationController.php';
            $controller = new IntegrationController();
            $controller->index();
            break;
            
        // [ใหม่!] หน้าบันทึกรายจ่าย
        case 'expenses':
            require_once 'app/controllers/ExpenseController.php';
            $controller = new ExpenseController();
            if ($action == 'save') $controller->save();
            elseif ($action == 'delete') $controller->delete();
            else $controller->index();
            break;

        // [ใหม่!] หน้า Dashboard การเงิน
        case 'accounting':
            require_once 'app/controllers/AccountingController.php';
            $controller = new AccountingController();
            $controller->index();
            break;
    }
} else {
    // 404 Page
    // โหลด Header เพื่อให้ดูสวยงามแม้เป็น 404
    $page_title = '404 Not Found';
    require_once 'views/layouts/header.php';
    echo "<div class='container text-center mt-5'>
            <h1 class='display-1 text-muted'>404</h1>
            <p class='lead'>ไม่พบหน้าที่คุณเรียกหา</p>
            <a href='index.php' class='btn btn-primary'>กลับหน้าหลัก</a>
          </div>";
}
?>