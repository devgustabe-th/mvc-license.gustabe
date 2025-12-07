<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0 text-dark">💰 Financial Dashboard</h2>
        <p class="text-muted small mb-0">ภาพรวมรายรับ-รายจ่าย และกำไรสุทธิ (ย้อนหลัง 6 เดือน)</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3"> <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted text-uppercase fw-bold small mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">รายรับ (Revenue)</p>
                        <h4 class="text-success fw-bold mb-0">
                            +<?php echo number_format($month_revenue, 2); ?>
                        </h4>
                    </div>
                    <div class="bg-success bg-opacity-10 text-success rounded p-2">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted text-uppercase fw-bold small mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">รายจ่าย (Expense)</p>
                        <h4 class="text-danger fw-bold mb-0">
                            -<?php echo number_format($month_expense, 2); ?>
                        </h4>
                    </div>
                    <div class="bg-danger bg-opacity-10 text-danger rounded p-2">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted text-uppercase fw-bold small mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">กำไรสุทธิ (Net Profit)</p>
                        <h4 class="text-primary fw-bold mb-0">
                            <?php echo number_format($month_profit, 2); ?>
                        </h4>
                    </div>
                    <div class="bg-primary bg-opacity-10 text-primary rounded p-2">
                        <i class="fas fa-wallet"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 text-dark fw-bold"><i class="fas fa-chart-line me-2"></i> Cash Flow (กระแสเงินสด)</h6>
                <div class="small">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success me-1">รายรับ</span>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">รายจ่าย</span>
                </div>
            </div>
            <div class="card-body">
                <div style="height: 350px; position: relative; width: 100%;">
                    <canvas id="cashFlowChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-0">
                <h6 class="mb-0 text-dark fw-bold"><i class="fas fa-chart-bar me-2"></i> Net Profit (กำไรสุทธิ)</h6>
            </div>
            <div class="card-body">
                <div style="height: 350px; position: relative; width: 100%;">
                    <canvas id="netProfitChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 text-dark fw-bold"><i class="fas fa-list me-2"></i> ธุรกรรมล่าสุด</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Date</th>
                        <th>Order ID</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th class="text-end pe-4">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($transactions && $transactions->num_rows > 0): ?>
                        <?php while($row = $transactions->fetch_assoc()): ?>
                            <?php 
                                $type_badge = ($row['transaction_type']=='new_sale') 
                                    ? '<span class="badge bg-success bg-opacity-10 text-success">Sale</span>' 
                                    : '<span class="badge bg-info bg-opacity-10 text-info">Renew</span>';
                            ?>
                            <tr>
                                <td class="ps-4 small text-muted"><?php echo date('d M H:i', strtotime($row['created_at'])); ?></td>
                                <td class="fw-medium small"><?php echo $row['order_id']; ?></td>
                                <td class="small"><?php echo $row['product_name']; ?></td>
                                <td><?php echo $type_badge; ?></td>
                                <td class="text-end pe-4 fw-bold text-success">+<?php echo number_format($row['amount'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">ยังไม่มีรายการ</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // รับค่าจาก PHP
    const labels = <?php echo json_encode($chart_labels); ?>;
    const revData = <?php echo json_encode($chart_revenue); ?>;
    const expData = <?php echo json_encode($chart_expense); ?>;
    const profData = <?php echo json_encode($chart_profit); ?>;

    // 1. Cash Flow Chart (Line: รายรับ vs รายจ่าย)
    const ctx1 = document.getElementById('cashFlowChart').getContext('2d');
    
    // Gradient สีเขียว (รายรับ)
    const gradGreen = ctx1.createLinearGradient(0, 0, 0, 400);
    gradGreen.addColorStop(0, 'rgba(25, 135, 84, 0.2)');
    gradGreen.addColorStop(1, 'rgba(25, 135, 84, 0)');

    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'รายรับ',
                    data: revData,
                    borderColor: '#198754', // เขียว
                    backgroundColor: gradGreen,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#198754',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'รายจ่าย',
                    data: expData,
                    borderColor: '#dc3545', // แดง
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#dc3545',
                    tension: 0.4,
                    fill: false,
                    borderDash: [5, 5] // เส้นประสำหรับรายจ่าย (ดูแตกต่าง)
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { display: false }, // ซ่อน Legend (เพราะใส่ไว้ที่ Header Card แล้ว)
                tooltip: { mode: 'index', intersect: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { borderDash: [2, 4] } },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. Net Profit Chart (Bar: แบบตลาดหุ้น เขียว/แดง)
    const ctx2 = document.getElementById('netProfitChart').getContext('2d');
    
    // Logic สี: ถ้ากำไร > 0 เป็นเขียว, ถ้าขาดทุน < 0 เป็นแดง
    const profitColors = profData.map(value => value >= 0 ? '#198754' : '#dc3545');

    new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Net Profit',
                data: profData,
                backgroundColor: profitColors,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { 
                    grid: { borderDash: [2, 4] },
                    ticks: {
                        callback: function(value) { return value.toLocaleString(); } // ใส่คอมม่า
                    }
                },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>