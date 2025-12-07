<?php
// api_tester.php (Fixed Version: แก้ปัญหาค่าว่างทับค่าจริง)
require_once 'app/config/config.php';
$default_secret = API_SECRET_KEY; 
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>API Tester - Gustabe License</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; padding: 40px 0; }
        .card { box-shadow: 0 4px 6px rgba(0,0,0,0.1); border: none; }
        pre { background: #2d2d2d; color: #ccc; padding: 15px; border-radius: 5px; max-height: 600px; overflow: auto; }
        .string { color: #a5c261; } .number { color: #b6b422; } .boolean { color: #6c71c4; } .null { color: #6c71c4; } .key { color: #da4939; }
        .field-group { display: none; }
    </style>
</head>
<body>

<div class="container">
    <div class="row">
        <div class="col-md-5">
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">🚀 เครื่องมือยิง API (Tester)</h5>
                </div>
                <div class="card-body">
                    <form id="apiForm">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-danger">API Secret Key</label>
                            <input type="password" name="api_secret" class="form-control" value="<?php echo $default_secret; ?>">
                        </div>

                        <hr>

                        <div class="mb-3">
                            <label class="form-label fw-bold">เลือกคำสั่ง (Endpoint)</label>
                            <select name="endpoint" class="form-select border-primary" id="endpointSelector">
                                <option value="">-- กรุณาเลือก --</option>
                                <option value="get_all_products">1. Get All Products (ดึงรายชื่อสินค้า)</option>
                                <option value="create_key">2. Create Key (สร้างคีย์)</option>
                                <option value="activate">3. Activate (เปิดใช้งาน)</option>
                                <option value="validate">4. Validate (ตรวจสอบ)</option>
                                <option value="deactivate">5. Deactivate (ยกเลิก)</option>
                                <option value="check_update">6. Check Update (เช็คเวอร์ชัน)</option>
                            </select>
                        </div>

                        <div id="dynamicFields" class="p-3 bg-light rounded border">
                            <p class="text-muted small text-center mb-0" id="defaultMsg">กรุณาเลือกคำสั่งด้านบน</p>

                            <div class="field-group" id="group_create_key">
                                <div class="mb-2"><label>Product Slug</label><input type="text" name="product_slug" class="form-control input-field" value="dev-gustabe-pro-plugin-by-b"></div>
                                <div class="mb-2"><label>Email</label><input type="email" name="customer_email" class="form-control input-field" value="test@example.com"></div>
                                <div class="mb-2"><label>Name</label><input type="text" name="customer_name" class="form-control input-field" value="Test User"></div>
                            </div>

                            <div class="field-group" id="group_activate">
                                <div class="mb-2"><label class="text-primary fw-bold">License Key</label><input type="text" name="license_key" class="form-control input-field" placeholder="XXXX-XXXX-XXXX-XXXX"></div>
                                <div class="mb-2"><label class="text-primary fw-bold">Domain</label><input type="text" name="domain" class="form-control input-field" value="http://test.com"></div>
                                <div class="mb-2"><label>Product Slug</label><input type="text" name="product_slug" class="form-control input-field" value="dev-gustabe-pro-plugin-by-b"></div>
                            </div>

                            <div class="field-group" id="group_check_update">
                                <div class="mb-2"><label>Product Slug</label><input type="text" name="product_slug" class="form-control input-field" value="dev-gustabe-pro-plugin-by-b"></div>
                                <div class="mb-2"><label>Current Version</label><input type="text" name="current_version" class="form-control input-field" value="1.0.0"></div>
                            </div>
                        </div>

                        <hr>
                        <button type="submit" class="btn btn-success w-100 py-2">🚀 ส่งคำสั่ง (Execute)</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">📡 ผลลัพธ์จาก Server</h5>
                    <span class="badge bg-secondary">JSON Response</span>
                </div>
                <div class="card-body bg-dark">
                    <div id="responseArea" style="color:#888; font-family:monospace;">Waiting...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Logic: เมื่อเปลี่ยน Dropdown ให้ Disable input ที่ไม่ได้ใช้
document.getElementById('endpointSelector').addEventListener('change', function() {
    // 1. ซ่อนทุกกลุ่ม
    document.querySelectorAll('.field-group').forEach(el => el.style.display = 'none');
    document.getElementById('defaultMsg').style.display = 'none';
    
    // 2. ปิดการใช้งาน Input ทั้งหมดก่อน (สำคัญ!)
    document.querySelectorAll('.input-field').forEach(input => input.disabled = true);

    const val = this.value;
    let activeGroup = null;

    // 3. เปิดกลุ่มที่เลือก และเปิดใช้งาน Input ในกลุ่มนั้น
    if (val === 'create_key') activeGroup = 'group_create_key';
    else if (['activate', 'validate', 'deactivate'].includes(val)) activeGroup = 'group_activate';
    else if (val === 'check_update') activeGroup = 'group_check_update';
    
    if (activeGroup) {
        const group = document.getElementById(activeGroup);
        group.style.display = 'block';
        // เปิดใช้งานเฉพาะ Input ในกลุ่มนี้
        group.querySelectorAll('input').forEach(input => input.disabled = false);
    } else {
        // กรณี get_all_products หรือยังไม่เลือก
        if (val === '') document.getElementById('defaultMsg').style.display = 'block';
        else document.getElementById('defaultMsg').innerHTML = "ไม่ต้องระบุข้อมูลเพิ่ม กดส่งได้เลย";
        document.getElementById('defaultMsg').style.display = 'block';
    }
});

// ส่งข้อมูล
document.getElementById('apiForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const responseArea = document.getElementById('responseArea');
    
    responseArea.innerHTML = '<span style="color:yellow;">⏳ Sending request...</span>';

    fetch('api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        responseArea.innerHTML = '<pre>' + syntaxHighlight(JSON.stringify(data, undefined, 4)) + '</pre>';
    })
    .catch(error => {
        responseArea.innerHTML = '<div class="alert alert-danger">Error: ' + error + '</div>';
    });
});

function syntaxHighlight(json) {
    json = json.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    return json.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
        var cls = 'number';
        if (/^"/.test(match)) {
            if (/:$/.test(match)) { cls = 'key'; } else { cls = 'string'; }
        } else if (/true|false/.test(match)) { cls = 'boolean'; } else if (/null/.test(match)) { cls = 'null'; }
        return '<span class="' + cls + '">' + match + '</span>';
    });
}
</script>

</body>
</html>