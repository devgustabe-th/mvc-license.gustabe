<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0 text-dark">Dashboard Overview</h2>
        <p class="text-muted small mb-0">ภาพรวมสถานะระบบและการใช้งานล่าสุด</p>
    </div>
    <div>
        <button class="btn btn-sm btn-outline-secondary" onclick="location.reload();"><i class="fas fa-sync-alt me-1"></i> Refresh</button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0dcaf0;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold mb-1">Websites Active</h6>
                        <h2 class="mb-0 fw-bold text-dark"><?php echo number_format($count_active); ?></h2>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3 text-info">
                        <i class="fas fa-globe fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #198754;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold mb-1">Total Keys</h6>
                        <h2 class="mb-0 fw-bold text-dark"><?php echo number_format($count_keys); ?></h2>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success">
                        <i class="fas fa-key fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #0d6efd;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold mb-1">Products</h6>
                        <h2 class="mb-0 fw-bold text-dark"><?php echo number_format($count_products); ?></h2>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary">
                        <i class="fas fa-box fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #D90429;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold mb-1">7-Day Growth</h6>
                        <h2 class="mb-0 fw-bold text-danger">+<?php echo number_format($count_new_active); ?></h2>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger">
                        <i class="fas fa-chart-line fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="mb-0 text-dark fw-bold"><i class="fas fa-chart-area me-2 text-danger"></i> Activation Trends (30 Days)</h5>
            </div>
            <div class="card-body">
                
                <div style="position: relative; height: 350px; width: 100%;">
                    <canvas id="activationChart"></canvas>
                </div>
                
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="mb-0 text-dark fw-bold"><i class="fas fa-trophy me-2 text-warning"></i> Top Products</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php if ($top_products && $top_products->num_rows > 0): ?>
                        <?php $i=1; while($prod = $top_products->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3 border-0 border-bottom">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-light text-dark me-3 border rounded-pill" style="width:25px;"><?php echo $i++; ?></span>
                                    <span class="fw-medium text-dark"><?php echo $prod['name']; ?></span>
                                </div>
                                <span class="badge bg-primary rounded-pill"><?php echo $prod['active_count']; ?></span>
                            </li>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <li class="list-group-item text-center text-muted py-4">ยังไม่มีข้อมูลการใช้งาน</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-dark fw-bold"><i class="fas fa-history me-2 text-secondary"></i> Recent Activity</h5>
        <span class="badge bg-light text-dark border">Latest 8 Events</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 text-muted small text-uppercase" style="width: 15%;">Time</th>
                        <th class="text-muted small text-uppercase" style="width: 15%;">Action</th>
                        <th class="text-muted small text-uppercase">Detail</th>
                        <th class="text-muted small text-uppercase" style="width: 20%;">Key</th>
                        <th class="text-muted small text-uppercase text-end pe-4" style="width: 10%;">IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($logs_res && $logs_res->num_rows > 0): ?>
                        <?php while($log = $logs_res->fetch_assoc()): ?>
                            <?php 
                                // Color Logic
                                $badge_class = 'bg-secondary';
                                if ($log['action'] == 'activate_success') $badge_class = 'bg-success';
                                elseif ($log['action'] == 'activate_failed') $badge_class = 'bg-danger';
                                elseif ($log['action'] == 'deactivate') $badge_class = 'bg-warning text-dark';
                                elseif ($log['action'] == 'create_key') $badge_class = 'bg-info text-dark';
                            ?>
                            <tr>
                                <td class="ps-4 small text-muted"><?php echo date('d M H:i', strtotime($log['created_at'])); ?></td>
                                <td><span class="badge <?php echo $badge_class; ?> fw-normal"><?php echo $log['action']; ?></span></td>
                                <td class="small text-dark"><?php echo htmlspecialchars($log['detail']); ?></td>
                                <td>
                                    <?php if($log['key_string']): ?>
                                        <code class="text-primary bg-light px-2 py-1 rounded border small"><?php echo substr($log['key_string'], 0, 15) . '...'; ?></code>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 small text-muted font-monospace"><?php echo $log['ip_address']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">ยังไม่มีกิจกรรม</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // รับค่าจาก PHP มาใส่ JS
    const labels = <?php echo json_encode($chart_labels); ?>;
    const data = <?php echo json_encode($chart_data); ?>;

    const ctx = document.getElementById('activationChart').getContext('2d');
    
    // สร้าง Gradient สีแดง
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(217, 4, 41, 0.2)'); // สีแดงจางๆ
    gradient.addColorStop(1, 'rgba(217, 4, 41, 0)');   // ใส

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'New Activations',
                data: data,
                borderColor: '#D90429', // สีเส้นแดง
                backgroundColor: gradient, // สีพื้นหลังจางๆ
                borderWidth: 2,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#D90429',
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true,
                tension: 0.4 // เส้นโค้ง Smooth
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1a1a1a',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    displayColors: false,
                    padding: 10,
                    cornerRadius: 8
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { borderDash: [2, 4], color: '#f0f0f0' },
                    ticks: { precision: 0 } // ไม่เอาทศนิยม
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
});
</script>