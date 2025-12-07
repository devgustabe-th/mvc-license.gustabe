<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h1 class="h2">🛠️ Developer Integration Center</h1>
        <p class="text-muted">เครื่องมือและคู่มือการเชื่อมต่อระบบ License สำหรับนักพัฒนา</p>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold text-primary">เลือก Product ที่จะพัฒนา:</label>
        <select id="productSelector" class="form-select form-select-lg border-primary shadow-sm">
            <?php if(empty($products)): ?>
                <option value="" data-slug="my-plugin">-- กรุณาสร้าง Product ก่อน --</option>
            <?php else: ?>
                <?php foreach($products as $p): ?>
                    <option value="<?php echo $p['id']; ?>" data-slug="<?php echo $p['slug']; ?>">
                        <?php echo $p['name']; ?> (<?php echo $p['slug']; ?>)
                    </option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
    </div>
</div>

<ul class="nav nav-tabs mb-4" id="integrationTabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="tab-sdk-btn" data-bs-toggle="tab" data-bs-target="#view-sdk" type="button" role="tab" aria-selected="true">
        <i class="fab fa-wordpress me-2"></i> WordPress SDK
    </button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="tab-api-btn" data-bs-toggle="tab" data-bs-target="#view-api" type="button" role="tab" aria-selected="false">
        <i class="fas fa-code me-2"></i> REST API Reference (ภาษาอื่น)
    </button>
  </li>
</ul>

<div class="tab-content" id="integrationTabsContent">
  
  <div class="tab-pane fade show active" id="view-sdk" role="tabpanel" aria-labelledby="tab-sdk-btn">
    <div class="alert alert-info small shadow-sm mb-4">
        <i class="fas fa-info-circle me-1"></i> ชุดเครื่องมือสำหรับพัฒนาปลั๊กอิน WordPress ให้รองรับระบบ License และ Auto-Update
    </div>
      <div class="row">
          <div class="col-md-4 mb-4">
              <div class="card h-100 border-0 shadow-sm">
                  <div class="card-body text-center">
                      <div class="mb-3 text-primary">
                          <i class="fas fa-file-archive fa-3x"></i>
                      </div>
                      <h5 class="card-title text-primary">1. ดาวน์โหลด SDK</h5>
                      <p class="small text-muted">ไฟล์คลาสมาตรฐาน (Updater & License Manager)</p>
                      
                      <a href="<?php echo BASE_URL; ?>public/downloads/sdk/gustabe_sdk.zip" class="btn btn-primary w-100 mb-3">
                          <i class="fas fa-download me-1"></i> ดาวน์โหลด SDK (.zip)
                      </a>
                      
                      <div class="text-start small bg-light p-3 rounded">
                          <strong>ในไฟล์ Zip ประกอบด้วย:</strong>
                          <ul class="mb-0 ps-3">
                              <li><code>class-plugin-updater_by_b.php</code></li>
                              <li><code>class-license-manager_by_b.php</code></li>
                          </ul>
                      </div>
                  </div>
              </div>
          </div>
          
          <div class="col-md-8">
              <div class="card h-100 border-0 shadow-sm">
                  <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                      <span><i class="fas fa-code me-2"></i> 2. วิธีการเรียกใช้ (วางในไฟล์หลัก plugin.php)</span>
                      <button class="btn btn-sm btn-outline-light copy-btn" data-target="codeWp">
                          <i class="far fa-copy"></i> Copy
                      </button>
                  </div>
                  <div class="card-body p-0">


                      <pre class="m-0 p-3 bg-light text-dark" style="max-height: 450px; overflow: auto; font-size: 0.85rem;"><code id="codeWp" class="language-php">&lt;?php
/*
 * วางโค้ดนี้ในไฟล์หลักของปลั๊กอิน (Main Plugin File)
 */

// 1. โหลดไฟล์ Class SDK (ปรับ path ตามที่คุณวางไฟล์)
require_once plugin_dir_path( __FILE__ ) . 'includes/class-license-manager_by_b.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-plugin-updater_by_b.php';

// 2. ตั้งค่า Configuration
$gustabe_api_url      = '<?php echo BASE_URL; ?>api.php';
$gustabe_product_slug = '<span class="slug-placeholder text-danger fw-bold">slug</span>'; 

// 3. เริ่มต้นระบบ License Manager
global $gustabe_manager;
if ( class_exists( 'dev_gustabe_License_Manager_by_b' ) ) {
    // ส่งค่าแค่ 3 ตัว: (File, URL, ProductSlug)
    $gustabe_manager = new dev_gustabe_License_Manager_by_b( 
        __FILE__, 
        $gustabe_api_url, 
        $gustabe_product_slug 
    );
}

// 4. เริ่มต้นระบบ Auto-Update (ทำงานเฉพาะเมื่อ License Active)
if ( class_exists( 'dev_gustabe_Plugin_Updater_by_b' ) && isset($gustabe_manager) && $gustabe_manager->is_active() ) {
    new dev_gustabe_Plugin_Updater_by_b( 
        __FILE__, 
        $gustabe_api_url, 
        $gustabe_product_slug, 
        $gustabe_manager->get_license_key()
    );
}

// 5. ตัวอย่างการเช็คสิทธิ์ (Feature Gate)
if ( isset($gustabe_manager) && $gustabe_manager->is_active() ) {
    // ✅ Active: ทำงานฟีเจอร์ Pro
}
?&gt;</code></pre>





                  </div>
              </div>
          </div>
      </div>
  </div>

  <div class="tab-pane fade" id="view-api" role="tabpanel" aria-labelledby="tab-api-btn">
      <div class="alert alert-warning small shadow-sm mb-4">
        <i class="fas fa-server me-1"></i> ใช้สำหรับนักพัฒนาที่ต้องการเขียนโปรแกรมภาษาอื่น (Python, C#, NodeJS) เพื่อเชื่อมต่อกับระบบ License
      </div>
      
      <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-dark text-white">
              <h6 class="mb-0"><i class="fas fa-link me-2"></i> API Base URL & Authentication</h6>
          </div>
          <div class="card-body">
              <p><strong>Base URL:</strong> <code><?php echo BASE_URL; ?>api.php</code></p>
              <p><strong>Method:</strong> <code>POST</code> (Recommended)</p>
              <p><strong>Authentication:</strong> ส่งพารามิเตอร์ <code>api_secret</code> ไปพร้อมกับ Request (ยกเว้น check_update)</p>
          </div>
      </div>

      <div class="accordion" id="apiDocsAccordion">
          
          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#acc-activate">
                <span class="badge bg-success me-2">POST</span> /api.php?endpoint=activate
              </button>
            </h2>
            <div id="acc-activate" class="accordion-collapse collapse show" data-bs-parent="#apiDocsAccordion">
              <div class="accordion-body">
                <p class="small text-muted">ใช้สำหรับเปิดใช้งาน License Key บนเครื่องลูกค้า</p>
                <table class="table table-sm table-bordered">
                    <thead class="table-light"><tr><th>Parameter</th><th>Required</th><th>Description</th></tr></thead>
                    <tbody>
                        <tr><td><code>license_key</code></td><td>Yes</td><td>รหัส License Key</td></tr>
                        <tr><td><code>domain</code></td><td>Yes</td><td>ชื่อโดเมนหรือ Machine ID</td></tr>
                        <tr><td><code>product_slug</code></td><td>Yes</td><td>รหัสสินค้า (Slug) เช่น <span class="slug-placeholder text-danger">slug</span></td></tr>
                        <tr><td><code>api_secret</code></td><td>Yes</td><td>รหัสลับ API</td></tr>
                    </tbody>
                </table>
                <strong>Success Response:</strong>
                <pre class="bg-light p-2 border rounded mt-2">{"status":"success", "message":"Activated Successfully", "expiry_date":"2025-12-31"}</pre>
              </div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#acc-update">
                <span class="badge bg-info text-dark me-2">POST/GET</span> /api.php?endpoint=check_update
              </button>
            </h2>
            <div id="acc-update" class="accordion-collapse collapse" data-bs-parent="#apiDocsAccordion">
              <div class="accordion-body">
                <p class="small text-muted">ใช้สำหรับตรวจสอบเวอร์ชันใหม่ (ไม่ต้องใช้ api_secret)</p>
                <table class="table table-sm table-bordered">
                    <thead class="table-light"><tr><th>Parameter</th><th>Required</th><th>Description</th></tr></thead>
                    <tbody>
                        <tr><td><code>product_slug</code></td><td>Yes</td><td>รหัสสินค้า</td></tr>
                        <tr><td><code>current_version</code></td><td>Yes</td><td>เวอร์ชันปัจจุบัน (เช่น 1.0.0)</td></tr>
                        <tr><td><code>license_key</code></td><td>No</td><td>ส่งเพื่อเก็บ Telemetry</td></tr>
                        <tr><td><code>domain</code></td><td>No</td><td>ส่งเพื่อเก็บ Telemetry</td></tr>
                    </tbody>
                </table>
                <strong>Success Response:</strong>
                <pre class="bg-light p-2 border rounded mt-2">{"new_version":"1.0.5", "package":"https://...", "url":"..."}</pre>
              </div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#acc-validate">
                <span class="badge bg-success me-2">POST</span> /api.php?endpoint=validate
              </button>
            </h2>
            <div id="acc-validate" class="accordion-collapse collapse" data-bs-parent="#apiDocsAccordion">
              <div class="accordion-body">
                <p class="small text-muted">ใช้ตรวจสอบสถานะ Key ว่ายังใช้งานได้หรือไม่</p>
                <table class="table table-sm table-bordered">
                    <thead class="table-light"><tr><th>Parameter</th><th>Required</th><th>Description</th></tr></thead>
                    <tbody>
                        <tr><td><code>license_key</code></td><td>Yes</td><td>รหัส License Key</td></tr>
                        <tr><td><code>domain</code></td><td>Yes</td><td>ชื่อโดเมน</td></tr>
                        <tr><td><code>api_secret</code></td><td>Yes</td><td>รหัสลับ API</td></tr>
                    </tbody>
                </table>
                <strong>Success Response:</strong>
                <pre class="bg-light p-2 border rounded mt-2">{"status":"valid", "message":"Valid", "expiry_date":"..."}</pre>
              </div>
            </div>
          </div>

      </div>
  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Slug update logic
    const selector = document.getElementById('productSelector');
    const slugSpans = document.querySelectorAll('.slug-placeholder');

    function updateSlug() {
        const selectedOption = selector.options[selector.selectedIndex];
        const slug = selectedOption.getAttribute('data-slug');
        slugSpans.forEach(span => { span.textContent = slug; });
    }

    if(selector) {
        selector.addEventListener('change', updateSlug);
        updateSlug(); 
    }

    // Copy Button Logic
    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const codeBlock = document.getElementById(targetId);
            const text = codeBlock.innerText;

            navigator.clipboard.writeText(text).then(() => {
                const originalHtml = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check"></i> Copied!';
                this.classList.replace('btn-outline-light', 'btn-success');
                
                setTimeout(() => {
                    this.innerHTML = originalHtml;
                    this.classList.replace('btn-success', 'btn-outline-light');
                }, 1500);
            });
        });
    });
});
</script>