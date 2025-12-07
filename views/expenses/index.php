<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <div>
        <h1 class="h2">💸 บันทึกรายจ่าย</h1>
        <p class="text-muted small">ต้นทุนและค่าใช้จ่ายต่างๆ (Server, Tools, Outsourcing)</p>
    </div>
    <div class="text-end">
        <h4 class="mb-0 text-danger fw-bold">- <?php echo number_format($total_expense, 2); ?> THB</h4>
        <small class="text-muted">รายจ่ายรวมทั้งหมด</small>
    </div>
</div>

<div class="mb-3 text-end">
    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
        <i class="fas fa-plus-circle"></i> บันทึกรายจ่ายใหม่
    </button>
</div>

<?php displayFlashMessage(); ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>วันที่</th>
                        <th>รายการ (Title)</th>
                        <th>บันทึกช่วยจำ (Note)</th>
                        <th class="text-end">จำนวนเงิน</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($expenses && $expenses->num_rows > 0): ?>
                        <?php while($row = $expenses->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?php echo date('d M Y', strtotime($row['expense_date'])); ?></div>
                            </td>
                            <td class="fw-medium"><?php echo $row['title']; ?></td>
                            <td class="small text-muted"><?php echo $row['note'] ? $row['note'] : '-'; ?></td>
                            <td class="text-end fw-bold text-danger">
                                - <?php echo number_format($row['amount'], 2); ?>
                            </td>
                            <td class="text-end">
                                <a href="index.php?page=expenses&action=delete&id=<?php echo $row['id']; ?>" 
                                   class="btn btn-sm btn-outline-secondary border-0" 
                                   onclick="return confirm('ยืนยันลบรายการนี้?');">
                                    <i class="fas fa-times"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">ยังไม่มีรายการรายจ่าย</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<form action="index.php?page=expenses&action=save" method="post">
<div class="modal fade" id="addExpenseModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title"><i class="fas fa-receipt"></i> บันทึกรายจ่าย</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add_expense">
        
        <div class="mb-3">
            <label class="form-label">รายการค่าใช้จ่าย <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" placeholder="เช่น ค่า DigitalOcean เดือน ม.ค." required>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">จำนวนเงิน (THB) <span class="text-danger">*</span></label>
                <input type="number" name="amount" class="form-control fw-bold text-danger" step="0.01" min="0" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">วันที่จ่าย</label>
                <input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">บันทึกเพิ่มเติม</label>
            <textarea name="note" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-danger">บันทึกข้อมูล</button>
      </div>
    </div>
  </div>
</div>
</form>