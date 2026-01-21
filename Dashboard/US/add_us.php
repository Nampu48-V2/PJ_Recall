<?php
require_once '../../DB/db.php'; // เชื่อมต่อฐานข้อมูล
require_once '../../Inc/header.php'; // รวมส่วนหัว HTML
// 0. เริ่ม session
if (session_status() === PHP_SESSION_NONE) session_start();

// 1. ระบบตรวจสอบสิทธิ์ (Security Guard)
$login_role = $_SESSION['user']['role'] ?? '';
if ($login_role !== 'admin' && $login_role !== 'teacher') {
    die("<div class='container mt-5'><div class='alert alert-danger text-center'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4><a href='../dashboard' class='btn btn-primary mt-3'>กลับหน้าหลัก</a></div></div>");
}

// 2. การตั้งค่าตัวแปรพื้นฐาน
$departments = ["เทคโนโลยีสารสนเทศ","การบัญชี","คหกรรมศาสตร์","ช่างยนต์","ช่างไฟฟ้ากำลัง","ช่างโยธา","ช่างอิเล็กทรอนิกส์","ช่างเชื่อมโลหะ","ช่างกลโรงงาน","สามัญสัมพันธ์"];
$roles = ['student', 'teacher', 'admin'];
$error = $success = '';

// 3. Logic การเพิ่มผู้ใช้ทีละคน (Manual Add)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_name'])) {
    $full_name       = trim($_POST['full_name'] ?? '');
    $student_id      = trim($_POST['student_id'] ?? '');
    $id_card         = trim($_POST['id_card'] ?? '');
    $birth_date      = $_POST['birth_date'] ?? '';
    $department      = $_POST['department'] ?? '';
    $education_level = $_POST['education_level'] ?? '';
    $role            = $_POST['role'] ?? '';
    $college         = "วิทยาลัยเทคนิคสว่างแดนดิน";
    $email           = trim($_POST['email'] ?? '');
// ตรวจสอบข้อมูลพื้นฐาน
    if (!$full_name || !$birth_date || !$department || !$education_level || !$role) {
        $error = "กรุณากรอกข้อมูลพื้นฐานให้ครบถ้วน";
    }
// ตรวจสอบเงื่อนไขเพิ่มเติมตามบทบาท
    if (!$error) {
        if ($role === 'student') {
            if (!$student_id) { $error = "กรุณากรอกรหัสนักศึกษา"; } 
            else { 
                $email = strtolower($student_id) . '@swdtcmail.com'; 
                $id_card = null; 
            }
        } else {
            if (!$id_card || !$email) { $error = "ครูหรือแอดมินต้องระบุเลขบัตรประชาชนและ Email"; }
            $student_id = null;
        }
    }
// แปลงค่าย่อ → ค่าเต็ม (บันทึก DB ให้เป็นมาตรฐาน)
    if ($education_level === 'ปวช') {
        $education_level = 'ประกาศนียบัตรวิชาชีพ';
    } elseif ($education_level === 'ปวส') {
        $education_level = 'ประกาศนียบัตรวิชาชีพชั้นสูง';
    } elseif ($education_level === 'อาจารย์') {
        $education_level = 'อาจารย์';
    } elseif ($education_level === 'ผู้ดูแลระบบ') {
        $education_level = 'ผู้ดูแลระบบ';
    }
    
    if (!$error) { 
        $d = explode('-', $birth_date);
        if (count($d) === 3) {
            $password_raw = $d[2] . $d[1] . $d[0]; // DDMMYYYY
            $password = password_hash($password_raw, PASSWORD_DEFAULT);
        } else { $error = "รูปแบบวันที่ไม่ถูกต้อง"; }
    }
        // ตรวจสอบ email ซ้ำ
    if (!$error) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email=?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) { $error = "Email นี้มีอยู่ในระบบแล้ว ($email)"; }
    }

    if (!$error) {
        try {
            $stmt = $conn->prepare("INSERT INTO users (full_name, student_id, id_card, birth_date, department, education_level, email, password, college, role) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$full_name, $student_id, $id_card, $birth_date, $department, $education_level, $email, $password, $college, $role]);
            $success = "เพิ่มผู้ใช้สำเร็จ! <br><b>Email:</b> $email <br><b>รหัสผ่าน:</b> $password_raw";
        } catch (Exception $e) { $error = "เกิดข้อผิดพลาด: " . $e->getMessage(); }
    }
    // แปลงค่าย่อ → ค่าเต็ม (บันทึก DB ให้เป็นมาตรฐาน)

}
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<style>
    :root { --p-red: #b40000; --s-yellow: #ffc400; }
    body { background-color: #f8f9fa; font-family: 'Noto Sans Thai', sans-serif; }
    .user-form-card {
        max-width: 850px; margin: 40px auto; background: #fff;
        border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        border-top: 8px solid var(--s-yellow); overflow: hidden;
    }
    .card-header-custom { background: white; padding: 25px; border-bottom: 1px solid #eee; text-align: center; }
    .card-header-custom h2 { color: var(--p-red); font-weight: 700; margin: 0; }
    .card-body { padding: 35px; }
    .form-label { font-weight: 600; color: #444; margin-bottom: 8px; }
    .btn-submit { background: var(--p-red); color: white; border: none; padding: 12px 30px; border-radius: 10px; font-weight: 600; width: 100%; transition: 0.3s; }
    .btn-submit:hover { background: #8e0000; transform: translateY(-2px); }
    .btn-api-excel { background: #1D6F42; color: white; border: none; padding: 12px; border-radius: 10px; width: 100%; margin-top: 10px; transition: 0.3s; font-weight: 600; }
    .btn-api-excel:hover { background: #155231; }
    
    #excelWrapper {
        display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
        width: 95%; max-width: 1000px; max-height: 90vh; background: white; z-index: 1050;
        border-radius: 15px; box-shadow: 0 0 50px rgba(0,0,0,0.3); padding: 25px; overflow-y: auto;
    }
    #excelOverlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1040; }
    .preview-table { width: 100%; border-collapse: collapse; }
    .preview-table th { background: #f8f9fa; color: #333; padding: 12px; border: 1px solid #dee2e6; position: sticky; top: 0; }
    .preview-table td { padding: 10px; border: 1px solid #dee2e6; font-size: 0.9rem; }
    /* มาใหม่ */
    /* ===== Excel Preview Table ===== */
.preview-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed; /* ⭐ สำคัญ ช่องเท่ากัน */
    font-size: 0.9rem;
}

.preview-table th,
.preview-table td {
    border: 1px solid #dee2e6;
    padding: 10px 12px;
    text-align: center;
    vertical-align: middle;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.preview-table th {
    background: #f1f3f5;
    font-weight: 700;
}

.preview-table tr:nth-child(even) {
    background-color: #fafafa;
}

.preview-table tr:hover {
    background-color: #fff3cd;
}

/* กำหนดความกว้างแต่ละคอลัมน์ */
.preview-table th:nth-child(1),
.preview-table td:nth-child(1) { width: 50px; }

.preview-table th:nth-child(2),
.preview-table td:nth-child(2) { width: 22%; }

.preview-table th:nth-child(3),
.preview-table td:nth-child(3) { width: 14%; }

.preview-table th:nth-child(4),
.preview-table td:nth-child(4) { width: 12%; }

.preview-table th:nth-child(5),
.preview-table td:nth-child(5) { width: 18%; }

.preview-table th:nth-child(6),
.preview-table td:nth-child(6) { width: 18%; }

.preview-table th:nth-child(7),
.preview-table td:nth-child(7) { width: 16%; }


</style>

<div class="container pb-5">
    <div class="user-form-card shadow">
        <div class="card-header-custom">
            <h2><i class="bi bi-person-plus-fill me-2"></i>เพิ่มผู้ใช้ใหม่เข้าสู่ระบบ</h2> 
        </div>
        
        <div class="card-body">
            <?php if($error): ?> <div class="alert alert-danger"><?=$error?></div> <?php endif; ?>
            <?php if($success): ?> <div class="alert alert-success"><?=$success?></div> <?php endif; ?>

            <form method="post">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">ชื่อ-นามสกุล</label>
                        <input type="text" name="full_name" class="form-control" placeholder="เช่น นายสมชาย ใจดี" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">ประเภทผู้ใช้ (Role)</label>
                        <select name="role" id="roleSelect" class="form-select" onchange="toggleFieldsManual()">
                            <?php foreach($roles as $r): ?>
                                <option value="<?=$r?>"><?=strtoupper($r)?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6" id="student_id_box">
                        <label class="form-label">รหัสนักศึกษา</label>
                        <input type="text" name="student_id" class="form-control">
                    </div>
                    <div class="col-md-6 d-none" id="id_card_box">
                        <label class="form-label">เลขบัตรประชาชน</label>
                        <input type="text" name="id_card" class="form-control" maxlength="13">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">วันเดือนปีเกิด (ค.ศ.)</label>
                        <input type="date" name="birth_date" class="form-control" required>
                    </div>
                    <div class="col-md-6"> <!-- Education Level -->
                        <label class="form-label">ระดับการศึกษา / ตำแหน่ง</label>
                        <select name="education_level" class="form-select">
                            <option value="ประกาศนียบัตรวิชาชีพ">ปวช.</option>
                            <option value="ประกาศนียบัตรวิชาชีพชั้นสูง">ปวส.</option>
                            <option value="อาจารย์">อาจารย์</option>
                            <option value="ผู้ดูแลระบบ">ผู้ดูแลระบบ</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">แผนกวิชา</label>
                        <select name="department" class="form-select">
                            <?php foreach($departments as $d): ?>
                                <option value="<?=$d?>"><?=$d?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 d-none" id="email_box">
                        <label class="form-label">อีเมลติดต่อ</label>
                        <input type="email" name="email" class="form-control">
                    </div>

                    <div class="col-12 mt-4">
                        <button type="submit" class="btn-submit">บันทึกข้อมูลและเพิ่มผู้ใช้</button>
                        <button type="button" class="btn-api-excel" onclick="importViaNodeJS()">
                            <i class="bi bi-file-earmark-excel me-2"></i>นำเข้าจาก Excel อัตโนมัติ (เลือกรายคนได้)
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="container my-5">
    <h3 class="mb-3">รายการผู้ใช้ในระบบ</h3>
    <div id="usersTableWrapper"></div>
</div>
<!-- Excel Import Overlay & Wrapper -->
<div id="excelOverlay" onclick="closeWrapper()"></div>
<div id="excelWrapper">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold m-0" style="color: #1D6F42;"><i class="bi bi-table me-2"></i>ข้อมูลจากไฟล์ Excel</h4>
        <button class="btn-close" onclick="closeWrapper()"></button>
    </div>
    
    <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-outline-dark btn-sm fw-bold" onclick="toggleSelectAll(true)">เลือกทั้งหมด</button>
        <button type="button" class="btn btn-outline-dark btn-sm fw-bold" onclick="toggleSelectAll(false)">ยกเลิกทั้งหมด</button>
        <button type="button" class="btn btn-success btn-sm fw-bold px-3 shadow-sm" onclick="saveSelectedUsers()"><i class="bi bi-cloud-arrow-up-fill me-1"></i> เพิ่มผู้ใช้ที่เลือก</button>
    </div>

    <div class="row g-2 mb-3 border-bottom pb-3">
        <div class="col-md-4">
            <label class="small fw-bold">กรองตามตำแหน่ง:</label>
            <select id="filterRole" class="form-select form-select-sm">
                <option value="">-- ทั้งหมด --</option>
                <option value="student">student</option>
                <option value="teacher">teacher</option>
                <option value="admin">admin</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="small fw-bold">เลือก Sheet:</label>
            <select id="filterSheet" class="form-select form-select-sm" onchange="renderTable()">
                <option value="">-- ทั้งหมด --</option>
            </select>
        </div>
    </div>

    <div class="table-responsive" style="max-height: 400px; border: 1px solid #eee; border-radius: 10px;">
        <table class="preview-table">
            <thead>
                <tr class="text-center">
                    <th><i class="bi bi-check2-square"></i></th>
                    <th>ชื่อ-นามสกุล</th>
                    <th>รหัส/เลขบัตร</th>
                    <th>วันเกิด</th>
                    <th>แผนก</th>
                    <th>ระดับการศึกษา / ตำแหน่ง</th>
                    <th>อีเมล</th>
                </tr>
            </thead>
            <tbody id="previewBody"></tbody>
        </table>
    </div>
    <div class="mt-4 text-end">
        <button type="button" class="btn btn-secondary px-4" onclick="closeWrapper()">ยกเลิก</button>
    </div>
</div>

<script>
    // --- Manual Form Logic ---
    function toggleFieldsManual() {
        const role = document.getElementById('roleSelect').value;
        document.getElementById('student_id_box').classList.toggle('d-none', role !== 'student');
        document.getElementById('id_card_box').classList.toggle('d-none', role === 'student');
        document.getElementById('email_box').classList.toggle('d-none', role === 'student');
    }

    // --- Excel API Logic ---
    let allExcelData = {}; 
    let flatUsers = [];    

    // ฟังก์ชันจัดการวันที่: แก้เลข 38xxx และ พ.ศ.
    function formatDateForInput(dateVal) {
        if (!dateVal) return '';
        if (!isNaN(dateVal) && typeof dateVal !== 'object' && dateVal !== "") {
            const date = new Date(Math.round((dateVal - 25569) * 86400 * 1000));
            return date.toISOString().split('T')[0];
        }
        if (typeof dateVal === 'string' && dateVal.includes('/')) {
            let p = dateVal.split('/');
            if (p.length === 3) {
                let y = parseInt(p[2]);
                if (y > 2400) y -= 543;
                return `${y}-${p[1].padStart(2,'0')}-${p[0].padStart(2,'0')}`;
            }
        }
        return dateVal;
    }

    // อัปเดต Sheet Dropdown ให้สัมพันธ์กับ Role
    document.getElementById('filterRole').addEventListener('change', function() {
        const selectedRole = this.value;
        const sheetSelect = document.getElementById('filterSheet');
        sheetSelect.innerHTML = '<option value="">-- ทั้งหมด --</option>';
        
        let sheets = new Set();
        if (selectedRole && allExcelData[selectedRole]) {
            Object.keys(allExcelData[selectedRole]).forEach(s => sheets.add(s));
        } else if (!selectedRole) {
            Object.keys(allExcelData).forEach(r => {
                Object.keys(allExcelData[r]).forEach(s => sheets.add(s));
            });
        }
        sheets.forEach(s => sheetSelect.innerHTML += `<option value="${s}">${s}</option>`);
        renderTable();
    });

    async function importViaNodeJS() {
        Swal.fire({ title: 'กำลังเชื่อมต่อ API...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            const res = await fetch('http://127.0.0.1:3000/api/get-excel');
            allExcelData = await res.json();
            // Trigger รายชื่อ Sheet ครั้งแรก
            document.getElementById('filterRole').dispatchEvent(new Event('change'));
            document.getElementById('excelOverlay').style.display = 'block';
            document.getElementById('excelWrapper').style.display = 'block';
            Swal.close();
        } catch (err) {
            Swal.fire('Error', 'ไม่สามารถเชื่อมต่อ Node.js ได้ (Port 3000)', 'error');
        }
    }

    function renderTable() {
        const tbody = document.getElementById('previewBody');
        const roleFilter = document.getElementById('filterRole').value;
        const sheetFilter = document.getElementById('filterSheet').value;
        tbody.innerHTML = '';
        flatUsers = [];

        Object.keys(allExcelData).forEach(role => {
            if (roleFilter && role !== roleFilter) return;
            Object.keys(allExcelData[role]).forEach(sheet => {
                if (sheetFilter && sheet !== sheetFilter) return;
                allExcelData[role][sheet].forEach(u => {
                    flatUsers.push({
                        full_name: u.user || '',
                        u_key: u.id_card || '', 
                        birth_date: formatDateForInput(u.dmy).split('T')[0],
                        department: u.department || '',
                        education_level: u.education_level || '',
                        role: role,
                        email: u.email || ''
                    });
                });
            });
        });

        tbody.innerHTML = flatUsers.map((u, i) => `
            <tr>
                <td class="text-center"><input type="checkbox" class="user-check" data-index="${i}"></td>
                <td class="text-start">${u.full_name}</td>
                <td class="text-center">${u.u_key}</td>
                <td class="text-center">${u.birth_date}</td>
                <td class="text-start">${u.department}</td>
                <td class="text-start">${u.education_level}</td>
                <td>
                    ${
                        u.role === 'student'
                            ? '<span class="text-muted">Auto</span>'
                            : (u.email ? u.email : '<span class="text-muted">-</span>')
                    }
                </td>

            </tr>
        `).join('');
    }

    async function saveSelectedUsers() {
        const selected = Array.from(document.querySelectorAll('.user-check:checked')).map(ck => flatUsers[ck.dataset.index]);
        if (!selected.length) return Swal.fire('เตือน', 'กรุณาเลือกอย่างน้อย 1 รายการ', 'warning');

        Swal.fire({ title: 'กำลังบันทึก...', didOpen: () => Swal.showLoading() });
        const res = await fetch('api_save_bulk.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ users: selected })
        });
        const data = await res.json();
        Swal.fire(data.status === 'success' ? 'สำเร็จ' : 'ล้มเหลว', data.message, data.status)
        .then(() => { if(data.status === 'success') location.reload(); });
    }

    function toggleSelectAll(status) { document.querySelectorAll('.user-check').forEach(ck => ck.checked = status); }
    function closeWrapper() { document.getElementById('excelOverlay').style.display = 'none'; document.getElementById('excelWrapper').style.display = 'none'; }
    
    function loadUsers(page = 1) {
        fetch(`fetch_users_table.php?page=${page}`).then(res => res.text()).then(html => document.getElementById('usersTableWrapper').innerHTML = html);
    }
    document.addEventListener('DOMContentLoaded', () => { loadUsers(1); toggleFieldsManual(); });
</script>

<?php include '../../Inc/footer.php'; ?>