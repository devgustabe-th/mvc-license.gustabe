<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">👥 จัดการลูกค้า (CRM)</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
        <i class="fas fa-user-plus"></i> เพิ่มลูกค้าใหม่
    </button>
</div>

<?php displayFlashMessage(); ?>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>ชื่อลูกค้า</th>
                        <th>ข้อมูลติดต่อ</th>
                        <th>บริษัท</th>
                        <th>Keys</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($customers && $customers->num_rows > 0): ?>
                        <?php while($row = $customers->fetch_assoc()): ?>
                        <tr>
                            <td><small>#<?php echo $row['id']; ?></small></td>
                            <td>
                                <div class="fw-bold"><?php echo $row['name']; ?></div>
                                <?php if($row['notes']): ?>
                                    <span class="badge bg-warning text-dark" title="<?php echo htmlspecialchars($row['notes']); ?>">
                                        <i class="far fa-sticky-note"></i> Note
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small"><i class="fas fa-envelope text-muted w-20"></i> <?php echo $row['email']; ?></div>
                                <?php if($row['phone']): ?>
                                    <div class="small"><i class="fas fa-phone text-muted w-20"></i> <?php echo $row['phone']; ?></div>
                                <?php endif; ?>
                                <?php if($row['line_id']): ?>
                                    <div class="small"><i class="fab fa-line text-success w-20"></i> <?php echo $row['line_id']; ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $row['company'] ? $row['company'] : '-'; ?></td>
                            <td><span class="badge bg-secondary"><?php echo $row['key_count']; ?></span></td>
                            <td class="text-end">
                                <a href="index.php?page=customers&action=view&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white me-1" title="ดูรายละเอียด">
                                    <i class="fas fa-eye"></i>
                                </a>
                                
                                <button class="btn btn-sm btn-outline-warning edit-btn" 
                                        data-id="<?php echo $row['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                        data-email="<?php echo htmlspecialchars($row['email']); ?>"
                                        data-phone="<?php echo htmlspecialchars($row['phone']); ?>"
                                        data-company="<?php echo htmlspecialchars($row['company']); ?>"
                                        data-line="<?php echo htmlspecialchars($row['line_id']); ?>"
                                        data-website="<?php echo htmlspecialchars($row['website']); ?>"
                                        data-address="<?php echo htmlspecialchars($row['address']); ?>"
                                        data-notes="<?php echo htmlspecialchars($row['notes']); ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editCustomerModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">ยังไม่มีข้อมูลลูกค้า</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<form action="index.php?page=customers&action=save" method="post">
<div class="modal fade" id="addCustomerModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">เพิ่มลูกค้าใหม่</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add_customer">
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">บริษัท/ร้านค้า</label>
                <input type="text" name="company" class="form-control">
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">อีเมล <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">เบอร์โทรศัพท์</label>
                <input type="text" name="phone" class="form-control">
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Line ID</label>
                <input type="text" name="line_id" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">เว็บไซต์</label>
                <input type="text" name="website" class="form-control" placeholder="https://">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">ที่อยู่</label>
            <textarea name="address" class="form-control" rows="2"></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label text-warning">📝 บันทึกภายใน (Admin Note)</label>
            <textarea name="notes" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-primary">บันทึก</button>
      </div>
    </div>
  </div>
</div>
</form>

<form action="index.php?page=customers&action=save" method="post">
<div class="modal fade" id="editCustomerModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">แก้ไขข้อมูลลูกค้า</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="edit_customer">
        <input type="hidden" name="customer_id" id="edit_id">
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">บริษัท/ร้านค้า</label>
                <input type="text" name="company" id="edit_company" class="form-control">
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">อีเมล <span class="text-danger">*</span></label>
                <input type="email" name="email" id="edit_email" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">เบอร์โทรศัพท์</label>
                <input type="text" name="phone" id="edit_phone" class="form-control">
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Line ID</label>
                <input type="text" name="line_id" id="edit_line" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">เว็บไซต์</label>
                <input type="text" name="website" id="edit_website" class="form-control">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">ที่อยู่</label>
            <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label text-warning">📝 บันทึกภายใน</label>
            <textarea name="notes" id="edit_notes" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-warning">บันทึกการแก้ไข</button>
      </div>
    </div>
  </div>
</div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var editModal = document.getElementById('editCustomerModal');
    editModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        document.getElementById('edit_id').value = button.getAttribute('data-id');
        document.getElementById('edit_name').value = button.getAttribute('data-name');
        document.getElementById('edit_email').value = button.getAttribute('data-email');
        document.getElementById('edit_phone').value = button.getAttribute('data-phone');
        document.getElementById('edit_company').value = button.getAttribute('data-company');
        document.getElementById('edit_line').value = button.getAttribute('data-line');
        document.getElementById('edit_website').value = button.getAttribute('data-website');
        document.getElementById('edit_address').value = button.getAttribute('data-address');
        document.getElementById('edit_notes').value = button.getAttribute('data-notes');
    });
});
</script>