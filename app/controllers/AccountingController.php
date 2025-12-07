<?php
// app/controllers/AccountingController.php

class AccountingController {
    public function __construct() {
        requireLogin();
    }

    public function index() {
        $conn = connectDB();
        
        // 1. สรุปยอดทั้งหมด (Lifetime)
        $total_revenue = $conn->query("SELECT SUM(amount) as total FROM gustabe_license_transactions")->fetch_assoc()['total'] ?? 0;
        $total_expense = $conn->query("SELECT SUM(amount) as total FROM gustabe_license_expenses")->fetch_assoc()['total'] ?? 0;
        $net_profit = $total_revenue - $total_expense;

        // 2. สรุปยอดเดือนนี้ (This Month)
        $current_month = date('Y-m');
        $month_revenue = $conn->query("SELECT SUM(amount) as total FROM gustabe_license_transactions WHERE DATE_FORMAT(created_at, '%Y-%m') = '$current_month'")->fetch_assoc()['total'] ?? 0;
        $month_expense = $conn->query("SELECT SUM(amount) as total FROM gustabe_license_expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$current_month'")->fetch_assoc()['total'] ?? 0;
        $month_profit = $month_revenue - $month_expense;

        // 3. เตรียมข้อมูลกราฟ (รายรับ vs รายจ่าย ย้อนหลัง 6 เดือน)
        $chart_labels = [];
        $chart_revenue = [];
        $chart_expense = [];
        $chart_profit = [];

        for ($i = 5; $i >= 0; $i--) {
            $month_key = date('Y-m', strtotime("-$i months")); // 2023-10
            $month_name = date('M Y', strtotime("-$i months")); // Oct 2023
            
            $chart_labels[] = $month_name;
            
            // Query รายรับ
            $rev = $conn->query("SELECT SUM(amount) as total FROM gustabe_license_transactions WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month_key'")->fetch_assoc()['total'] ?? 0;
            // Query รายจ่าย
            $exp = $conn->query("SELECT SUM(amount) as total FROM gustabe_license_expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$month_key'")->fetch_assoc()['total'] ?? 0;
            
            $chart_revenue[] = $rev;
            $chart_expense[] = $exp;
            $chart_profit[] = $rev - $exp;
        }

        // 4. รายการเคลื่อนไหวล่าสุด (Recent Transactions)
        $sql = "SELECT t.*, p.name as product_name 
                FROM gustabe_license_transactions t
                LEFT JOIN gustabe_license_keys k ON t.license_id = k.id
                LEFT JOIN gustabe_license_products p ON k.product_id = p.id
                ORDER BY t.id DESC LIMIT 10";
        $transactions = $conn->query($sql);

        $conn->close();

        // ส่งข้อมูลไป View
        $page_title = 'Accounting & Finance';
        $current_page = 'accounting';
        
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/accounting/index.php';
        require_once 'views/layouts/footer.php';
    }
}
?>