<?php
// app/controllers/ExpenseController.php

class ExpenseController {
    public function __construct() {
        requireLogin();
    }

    public function index() {
        $conn = connectDB();
        
        // ดึงข้อมูลรายจ่าย (เรียงจากล่าสุด)
        $sql = "SELECT * FROM gustabe_license_expenses ORDER BY expense_date DESC, id DESC";
        $expenses = $conn->query($sql);
        
        // คำนวณยอดรวมรายจ่ายทั้งหมด (Total Expenses)
        $total_sql = "SELECT SUM(amount) as total FROM gustabe_license_expenses";
        $total_expense = $conn->query($total_sql)->fetch_assoc()['total'] ?? 0;

        $conn->close();

        $page_title = 'Expenses';
        $current_page = 'expenses';
        
        require_once 'views/layouts/header.php';
        require_once 'views/layouts/navbar.php';
        require_once 'views/expenses/index.php';
        require_once 'views/layouts/footer.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_expense') {
            $conn = connectDB();
            
            $title  = clean($conn, $_POST['title']);
            $amount = (float)$_POST['amount'];
            $date   = clean($conn, $_POST['expense_date']);
            $note   = clean($conn, $_POST['note']);

            $sql = "INSERT INTO gustabe_license_expenses (title, amount, expense_date, note) 
                    VALUES ('$title', $amount, '$date', '$note')";
            
            if ($conn->query($sql) === TRUE) {
                setFlashAndRedirect('expenses', 'บันทึกรายจ่ายสำเร็จ!', 'success');
            } else {
                setFlashAndRedirect('expenses', 'Database Error: ' . $conn->error, 'danger');
            }
            
            $conn->close();
        }
    }

    public function delete() {
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $conn = connectDB();
            $conn->query("DELETE FROM gustabe_license_expenses WHERE id = $id");
            $conn->close();
            setFlashAndRedirect('expenses', 'ลบรายการเรียบร้อยแล้ว', 'warning');
        }
    }
}
?>