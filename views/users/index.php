<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">👮 จัดการผู้ดูแลระบบ (Users)</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus"></i> เพิ่มทีมงาน
        </button>
    </div>
</div>

<?php displayFlashMessage(); ?>

<div class="alert alert-info small">
    <i class="fas fa-info-circle"></i> <strong>สิทธิ์การใช้งาน:</strong><br>
    - <strong>Super Admin:</strong> ทำได้ทุกอย่าง (เข้าหน้านี้ได้)<br>
    - <strong>Admin:</strong> สร้าง/ลบ Key ได้, จัดการ Product/Customer ได้ (แต่เข้าหน้านี้ไม่ได้)<br>
    - <strong>Support:</strong> ดูข้อมูลได้อย่างเดียว (Read-only)
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role (ตำแหน่ง)</th>
                        <th>วันที่สร้าง</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users_res->num_rows > 0): ?>
                        <?php while($row = $users_res->fetch_assoc()): ?>
                        <?php 
                            $badge_color = 'bg-secondary';
                            if ($row['role'] == 'super_admin') $badge_color = 'bg-danger';
                            if ($row['role'] == 'admin') $badge_color = 'bg-primary';
                            if ($row['role'] == 'support') $badge_color = 'bg-info text-dark';
                        ?>
                        <tr>
                            <td><small>#<?php echo $row['id']; ?></small></td>
                            <td class="fw-bold">
                                <?php echo $row['username']; ?>
                                <?php if($row['id'] == $_SESSION['user_id']) echo ' <span class="badge bg-success rounded-pill">You</span>'; ?>
                            </td>
                            <td><span class="badge <?php echo $badge_color; ?>"><?php echo strtoupper($row['role']); ?></span></td>
                            <td class="small text-muted"><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                            <td class="text-end">
                                <?php if($row['id'] != $_SESSION['user_id']): ?>
                                    <a href="index.php?page=users&action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันลบผู้ใช้นี้?');"><i class="fas fa-trash"></i></a>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-secondary" disabled>Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">ไม่พบข้อมูล</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<form action="index.php?page=users&action=save" method="post">
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">เพิ่มทีมงานใหม่</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="action" value="add_user">
        
        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Role (ตำแหน่ง)</label>
            <select name="role" class="form-select">
                <option value="support">Support (ดูอย่างเดียว)</option>
                <option value="admin">Admin (จัดการระบบ)</option>
                <option value="super_admin">Super Admin (เจ้าของ)</option>
            </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
        <button type="submit" class="btn btn-dark">สร้างบัญชี</button>
      </div>
    </div>
  </div>
</div>
</form>