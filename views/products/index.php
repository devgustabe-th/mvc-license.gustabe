<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">📦 จัดการ Products</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
        <i class="fas fa-plus-circle"></i> เพิ่ม Product ใหม่
    </button>
</div>

<?php displayFlashMessage(); ?>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>ID</th><th>ชื่อ Product</th><th>Slug</th><th>Limit</th><th>อายุ</th><th>Keys</th><th class="text-end">จัดการ</th></tr>
                </thead>
                <tbody>
                    <?php if ($products && $products->num_rows > 0): ?>
                        <?php while($row = $products->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $row['id']; ?></td>
                            <td class="fw-bold"><?php echo $row['name']; ?></td>
                            <td><span class="badge bg-secondary"><?php echo $row['slug']; ?></span></td>
                            <td><?php echo $row['default_max_activations']; ?></td>
                            <td><?php echo ($row['default_duration_days']==0)?'Lifetime':$row['default_duration_days'].' วัน'; ?></td>
                            <td><span class="badge bg-info text-dark"><?php echo $row['key_count']; ?></span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-warning edit-btn me-1" 
                                    data-id="<?php echo $row['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                    data-slug="<?php echo htmlspecialchars($row['slug']); ?>"
                                    data-limit="<?php echo $row['default_max_activations']; ?>"
                                    data-days="<?php echo $row['default_duration_days']; ?>"
                                    data-bs-toggle="modal" data-bs-target="#editProductModal"><i class="fas fa-edit"></i></button>
                                <a href="index.php?page=products&action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันลบ? Key ที่ผูกไว้จะหายหมด!');"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center">ไม่มีข้อมูล</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<form action="index.php?page=products&action=save" method="post">
<div class="modal fade" id="addProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">เพิ่ม Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add_product">
        <div class="mb-3"><label>ชื่อ Product</label><input type="text" name="name" class="form-control" required></div>
        <div class="mb-3"><label>Slug</label><input type="text" name="slug" class="form-control" required></div>
        <div class="row">
            <div class="col-6"><label>Limit</label><input type="number" name="default_max_activations" class="form-control" value="1"></div>
            <div class="col-6"><label>Days</label><input type="number" name="default_duration_days" class="form-control" value="365"></div>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-primary">บันทึก</button></div>
    </div>
  </div>
</div>
</form>

<form action="index.php?page=products&action=save" method="post">
<div class="modal fade" id="editProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">แก้ไข Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="action" value="edit_product">
        <input type="hidden" name="product_id" id="edit_id">
        <div class="mb-3"><label>ชื่อ Product</label><input type="text" name="name" id="edit_name" class="form-control" required></div>
        <div class="mb-3"><label>Slug</label><input type="text" name="slug" id="edit_slug" class="form-control" required></div>
        <div class="row">
            <div class="col-6"><label>Limit</label><input type="number" name="default_max_activations" id="edit_limit" class="form-control"></div>
            <div class="col-6"><label>Days</label><input type="number" name="default_duration_days" id="edit_days" class="form-control"></div>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-warning">บันทึกแก้ไข</button></div>
    </div>
  </div>
</div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var editModal = document.getElementById('editProductModal');
    editModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        document.getElementById('edit_id').value = button.getAttribute('data-id');
        document.getElementById('edit_name').value = button.getAttribute('data-name');
        document.getElementById('edit_slug').value = button.getAttribute('data-slug');
        document.getElementById('edit_limit').value = button.getAttribute('data-limit');
        document.getElementById('edit_days').value = button.getAttribute('data-days');
    });
});
</script>