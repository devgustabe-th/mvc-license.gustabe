<?php
class IntegrationController {
    public function __construct() { requireLogin(); }

    public function index() {
        $conn = connectDB();
        $products_res = $conn->query("SELECT * FROM gustabe_license_products ORDER BY name ASC");
        $products = [];
        while($p = $products_res->fetch_assoc()) { $products[] = $p; }
        $conn->close();

        $page_title = 'Developer Center';
        $current_page = 'integration';
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/integration/index.php';
        require_once 'views/layouts/footer.php';
    }
}
?>