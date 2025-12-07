<nav aria-label="breadcrumb" class="mb-4">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php?page=customers">Customers</a></li>
    <li class="breadcrumb-item active" aria-current="page"><?php echo $cust['name']; ?></li>
  </ol>
</nav>

<?php displayFlashMessage(); ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i> ข้อมูลลูกค้า</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <img src="https://www.gravatar.com/avatar/<?php echo md5(strtolower(trim($cust['email']))); ?>?s=100&d=mp" class="rounded-circle border p-1" alt="Profile">
                    <h4 class="mt-2 mb-0"><?php echo $cust['name']; ?></h4>
                    <span class="text-muted small">ID: #<?php echo $cust['id']; ?></span>
                </div>
                
                <ul class="list-group list-group-flush">
                    <li class="list-group-item px-0">
                        <strong>อีเมล:</strong> <br>
                        <a href="mailto:<?php echo $cust['email']; ?>"><?php echo $cust['email']; ?></a>
                    </li>
                    <li class="list-group-item px-0">
                        <strong>เบอร์โทร:</strong> <br>
                        <?php echo $cust['phone'] ? $cust['phone'] : '-'; ?>
                    </li>
                    <li class="list-group-item px-0">
                        <strong>Line ID:</strong> <br>
                        <?php echo $cust['line_id'] ? $cust['line_id'] : '-'; ?>
                    </li>
                    <li class="list-group-item px-0">
                        <strong>บริษัท:</strong> <br>
                        <?php echo $cust['company'] ? $cust['company'] : '-'; ?>
                    </li>
                    <li class="list-group-item px-0">
                        <strong>เว็บไซต์:</strong> <br>
                        <?php if($cust['website']): ?>
                            <a href="<?php echo $cust['website']; ?>" target="_blank"><?php echo $cust['website']; ?> <i class="fas fa-external-link-alt small"></i></a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item px-0">
                        <strong>ที่อยู่:</strong> <br>
                        <span class="text-muted small"><?php echo $cust['address'] ? nl2br($cust['address']) : '-'; ?></span>
                    </li>
                </ul>

                <?php if($cust['notes']): ?>
                <div class="alert alert-warning mt-3 mb-0">
                    <strong><i class="fas fa-sticky-note"></i> Admin Note:</strong><br>
                    <?php echo nl2br($cust['notes']); ?>
                </div>
                <?php endif; ?>
                
                <div class="d-grid gap-2 mt-3">
                    <a href="index.php?page=customers" class="btn btn-outline-secondary">กลับหน้ารายชื่อ</a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 text-primary"><i class="fas fa-key me-2"></i> สินค้าที่ครอบครอง (Owned Licenses)</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>License Key / Active Sites</th> <th>สถานะ</th>
                                <th>การใช้งาน</th>
                                <th class="text-end">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($keys && $keys->num_rows > 0): ?>
                                <?php while($row = $keys->fetch_assoc()): ?>
                                <?php 
                                    $limit = $row['max_activations_override'] ?? $row['default_max_activations'];
                                    $status_badge = 'bg-secondary';
                                    if ($row['status'] == 'active') $status_badge = 'bg-success';
                                    if ($row['status'] == 'revoked') $status_badge = 'bg-dark';
                                    if ($row['status'] == 'expired') $status_badge = 'bg-danger';
                                    
                                    // ดึงข้อมูลเว็บที่ Activate (Telemetry)
                                    $conn_temp = connectDB();
                                    $act_sql = "SELECT * FROM gustabe_license_activations WHERE license_id = {$row['id']} ORDER BY last_seen DESC";
                                    $act_res = $conn_temp->query($act_sql);
                                    $conn_temp->close();
                                ?>
                                <tr>
                                    <td class="fw-bold"><?php echo $row['p_name']; ?></td>
                                    <td>
                                        <code class="text-dark bg-light px-2 py-1 rounded border user-select-all"><?php echo $row['key_string']; ?></code>
                                        
                                        <?php if($act_res->num_rows > 0): ?>
                                            <div class="mt-2">
                                                <?php while($act = $act_res->fetch_assoc()): ?>
                                                    <div class="d-flex align-items-center small text-muted border-top pt-1 mt-1">
                                                        <i class="fas fa-globe me-1"></i> 
                                                        <a href="<?php echo $act['domain']; ?>" target="_blank" class="text-decoration-none text-muted me-2"><?php echo $act['domain']; ?></a>
                                                        
                                                        <?php if($act['wp_version']): ?>
                                                            <span class="badge bg-info text-dark me-1" style="font-size:0.65rem;">WP <?php echo $act['wp_version']; ?></span>
                                                        <?php endif; ?>
                                                        
                                                        <?php if($act['php_version']): ?>
                                                            <span class="badge bg-warning text-dark me-1" style="font-size:0.65rem;">PHP <?php echo $act['php_version']; ?></span>
                                                        <?php endif; ?>
                                                        
                                                        <span class="ms-auto" style="font-size:0.65rem;" title="Last Seen"><?php echo date('d/m H:i', strtotime($act['last_seen'])); ?></span>
                                                    </div>
                                                <?php endwhile; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?php echo $status_badge; ?>"><?php echo strtoupper($row['status']); ?></span></td>
                                    <td><?php echo $row['ac']; ?> / <?php echo $limit; ?></td>
                                    <td class="text-end">
                                        <?php if($row['status'] == 'active'): ?>
                                            <a href="index.php?page=customers&action=revoke_key&key_id=<?php echo $row['id']; ?>&cust_id=<?php echo $cust['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('ยืนยันที่จะระงับ Key นี้?');">
                                                Revoke
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">ลูกค้าท่านนี้ยังไม่มี License Key</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 text-muted"><i class="fas fa-history me-2"></i> ประวัติการใช้งานล่าสุด</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>เวลา</th>
                                <th>กิจกรรม</th>
                                <th>รายละเอียด</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($logs && $logs->num_rows > 0): ?>
                                <?php while($log = $logs->fetch_assoc()): ?>
                                    <?php 
                                        $text_color = 'text-dark';
                                        if (strpos($log['action'], 'failed') !== false) $text_color = 'text-danger';
                                        if (strpos($log['action'], 'success') !== false) $text_color = 'text-success';
                                    ?>
                                <tr>
                                    <td class="small text-muted"><?php echo date('d/m/Y H:i', strtotime($log['created_at'])); ?></td>
                                    <td class="fw-bold <?php echo $text_color; ?>"><?php echo $log['action']; ?></td>
                                    <td class="small"><?php echo $log['detail']; ?></td>
                                    <td class="small text-muted font-monospace"><?php echo $log['ip_address']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">ยังไม่มีประวัติกิจกรรม</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>