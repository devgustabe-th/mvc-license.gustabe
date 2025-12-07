<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">🔑 จัดการ License Keys</h1>
    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createKeyModal">
        <i class="fas fa-plus-circle"></i> สร้าง Key ใหม่
    </button>
</div>

<?php displayFlashMessage(); ?>

<div class="card shadow-sm mb-4">
    <div class="card-body py-3 bg-light">
        <form method="GET" action="index.php" class="row g-3 align-items-center">
            <input type="hidden" name="page" value="keys">
            <div class="col-auto">
                <select name="product_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">📦 ทุกสินค้า (All Products)</option>
                    <?php 
                        if($products) $products->data_seek(0); 
                        while($p = $products->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo ($product_id == $p['id']) ? 'selected' : ''; ?>>
                            <?php echo $p['name']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="ค้นหา Key / ลูกค้า..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-auto">
                <select name="limit" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="10" <?php echo ($limit == 10) ? 'selected' : ''; ?>>10 แถว</option>
                    <option value="20" <?php echo ($limit == 20) ? 'selected' : ''; ?>>20 แถว</option>
                    <option value="50" <?php echo ($limit == 50) ? 'selected' : ''; ?>>50 แถว</option>
                    <option value="100" <?php echo ($limit == 100) ? 'selected' : ''; ?>>100 แถว</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">กรองข้อมูล</button>
                <?php if($search || $product_id > 0): ?>
                    <a href="index.php?page=keys" class="btn btn-outline-secondary btn-sm">ล้างค่า</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>License Key</th>
                        <th>Product</th>
                        <th>ลูกค้า / Tech Specs</th>
                        <th>สถานะ</th>
                        <th>หมดอายุ</th> <th>การใช้งาน</th>
                        <th class="text-end">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($keys && $keys->num_rows > 0): ?>
                        <?php while($row = $keys->fetch_assoc()): ?>
                        <?php 
                            $limit_act = $row['max_activations_override'] ?? $row['default_max_activations'];
                            $status_badge = ($row['status']=='active') ? 'bg-success' : (($row['status']=='revoked') ? 'bg-dark' : 'bg-secondary');
                            
                            // ดึง Tech Specs และ Expiry Date ล่าสุด
                            $conn_temp = connectDB();
                            $act_res = $conn_temp->query("SELECT domain, wp_version, php_version, last_seen, expiry_date FROM gustabe_license_activations WHERE license_id = {$row['id']} ORDER BY last_seen DESC LIMIT 1");
                            $act_data = $act_res->fetch_assoc();
                            $conn_temp->close();

                            // Logic การแสดงวันหมดอายุ
                            $expiry_display = '';
                            if ($row['status'] == 'active' && $act_data) {
                                // Active: โชว์วันหมดอายุจริง
                                $exp_time = strtotime($act_data['expiry_date']);
                                $is_expired = time() > $exp_time;
                                $color = $is_expired ? 'text-danger fw-bold' : 'text-dark';
                                $expiry_display = '<span class="'.$color.'">' . date('d M Y', $exp_time) . '</span>';
                                
                                if ($is_expired) $status_badge = 'bg-danger'; // เปลี่ยน Badge เป็นแดงถ้าหมดอายุ

                            } elseif ($row['status'] == 'inactive') {
                                // Inactive: โชว์ระยะเวลาที่จะได้รับ
                                $days = $row['expiry_date_override'] ? 'Custom' : $row['default_duration_days'];
                                if ($days == 0) {
                                    $expiry_display = '<span class="badge bg-info text-dark">Lifetime</span>';
                                } else {
                                    $expiry_display = '<span class="text-muted small">' . $days . ' วัน (หลังใช้)</span>';
                                }
                            } else {
                                $expiry_display = '-';
                            }
                        ?>
                        <tr>
                            <td><small class="text-muted">#<?php echo $row['id']; ?></small></td>
                            <td>
                                <code class="text-primary fw-bold"><?php echo $row['key_string']; ?></code>
                                <div class="small text-muted" style="font-size: 0.75rem;">
                                    <i class="far fa-clock"></i> <?php echo date('d M Y', strtotime($row['created_at'])); ?>
                                </div>
                            </td>
                            <td><?php echo $row['product_name']; ?></td>
                            
                            <td>
                                <?php if($row['customer_name']): ?>
                                    <div class="fw-bold text-dark"><i class="fas fa-user-circle text-secondary"></i> <?php echo $row['customer_name']; ?></div>
                                <?php endif; ?>
                                
                                <?php if($act_data): ?>
                                    <div class="mt-1 small">
                                        <div class="text-truncate text-muted" style="max-width: 200px;">
                                            <i class="fas fa-globe"></i> <?php echo $act_data['domain']; ?>
                                        </div>
                                        <?php if($act_data['wp_version']): ?>
                                            <span class="badge bg-light text-dark border me-1" style="font-size:0.65rem;">WP <?php echo $act_data['wp_version']; ?></span>
                                        <?php endif; ?>
                                        <?php if($act_data['php_version']): ?>
                                            <span class="badge bg-light text-dark border" style="font-size:0.65rem;">PHP <?php echo $act_data['php_version']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small fst-italic">- ยังไม่ Activate -</span>
                                <?php endif; ?>
                            </td>

                            <td><span class="badge <?php echo $status_badge; ?>"><?php echo strtoupper($row['status']); ?></span></td>
                            
                            <td><?php echo $expiry_display; ?></td>

                            <td><?php echo $row['active_count']; ?> <span class="text-muted">/ <?php echo $limit_act; ?></span></td>
                            <td class="text-end pe-3">
                                <?php if($row['status'] !== 'revoked'): ?>
                                    <a href="index.php?page=keys&action=revoke&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning" onclick="return confirm('ยืนยันระงับ?');">Revoke</a>
                                <?php endif; ?>
                                <?php if(isSuperAdmin()): ?>
                                    <a href="index.php?page=keys&action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันลบ?');"><i class="fas fa-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted">ไม่พบข้อมูลตามเงื่อนไข</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="card-footer bg-white py-3">
        <nav>
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?php echo ($page_num <= 1) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="index.php?page=keys&p=<?php echo $page_num-1; ?>&search=<?php echo $search; ?>&product_id=<?php echo $product_id; ?>&limit=<?php echo $limit; ?>">ก่อนหน้า</a>
                </li>
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo ($page_num == $i) ? 'active' : ''; ?>">
                        <a class="page-link" href="index.php?page=keys&p=<?php echo $i; ?>&search=<?php echo $search; ?>&product_id=<?php echo $product_id; ?>&limit=<?php echo $limit; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php echo ($page_num >= $total_pages) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="index.php?page=keys&p=<?php echo $page_num+1; ?>&search=<?php echo $search; ?>&product_id=<?php echo $product_id; ?>&limit=<?php echo $limit; ?>">ถัดไป</a>
                </li>
            </ul>
        </nav>
        <div class="text-center mt-2 small text-muted">
            แสดงหน้า <?php echo $page_num; ?> จาก <?php echo $total_pages; ?> (ทั้งหมด <?php echo $total_rows; ?> รายการ)
        </div>
    </div>
    <?php endif; ?>
</div>

<form action="index.php?page=keys&action=create" method="post">
<div class="modal fade" id="createKeyModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">สร้าง Key</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3">
            <label>เลือก Product</label>
            <select name="product_id" class="form-select" required>
                <?php if($products) $products->data_seek(0); while($p = $products->fetch_assoc()): ?>
                    <option value="<?php echo $p['id']; ?>"><?php echo $p['name']; ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>ลูกค้า (Option)</label>
            <select name="customer_id" class="form-select">
                <option value="0">-- ไม่ระบุ --</option>
                <?php foreach($customers_options as $c): ?>
                    <option value="<?php echo $c['id']; ?>"><?php echo $c['name']; ?> (<?php echo $c['email']; ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row">
            <div class="col-6"><label>จำนวน Key</label><input type="number" name="amount" class="form-control" value="1" min="1"></div>
            <div class="col-6"><label>Limit Override</label><input type="number" name="max_activations" class="form-control" value="0"></div>
        </div>
      </div>
      <div class="modal-footer"><button type="submit" class="btn btn-success">สร้างเลย</button></div>
    </div>
  </div>
</div>
</form>