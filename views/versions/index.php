<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">🚀 จัดการเวอร์ชัน (Auto-Update)</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVersionModal">
        <i class="fas fa-cloud-upload-alt"></i> ปล่อยเวอร์ชันใหม่
    </button>
</div>

<?php displayFlashMessage(); ?>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>Product</th><th>Version</th><th>Changelog</th><th>Download URL</th><th>ปล่อยเมื่อ</th></tr>
                </thead>
                <tbody>
                    <?php if ($versions_res->num_rows > 0): ?>
                        <?php while($row = $versions_res->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?php echo $row['product_name']; ?></td>
                            <td><span class="badge bg-primary"><?php echo $row['version']; ?></span></td>
                            <td><small class="text-muted"><?php echo nl2br(htmlspecialchars($row['changelog'])); ?></small></td>
                            <td>
                                <a href="<?php echo $row['package_url']; ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-download"></i> Test
                                </a>
                            </td>
                            <td class="small text-muted"><?php echo date('d/m/Y H:i', strtotime($row['released_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">ยังไม่มีประวัติเวอร์ชัน</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<form action="index.php?page=versions&action=save" method="post" enctype="multipart/form-data">
<div class="modal fade" id="addVersionModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">ปล่อยอัปเดตใหม่</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add_version">
        <div class="mb-3">
            <label>เลือก Product</label>
            <select name="product_id" class="form-select" required>
                <?php while($p = $products_res->fetch_assoc()): ?>
                    <option value="<?php echo $p['id']; ?>"><?php echo $p['name']; ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="row">
            <div class="col-6 mb-3"><label>Version (1.0.1)</label><input type="text" name="version" class="form-control" required></div>
            <div class="col-6 mb-3"><label>File .zip</label><input type="file" name="package_zip" class="form-control" accept=".zip" required></div>
        </div>
        <div class="mb-3">
            <label>Changelog</label>
            <textarea name="changelog" class="form-control" rows="3"></textarea>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-success">ปล่อยอัปเดต</button></div>
    </div>
  </div>
</div>
</form>