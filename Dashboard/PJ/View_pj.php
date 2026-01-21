<?php
require '../../DB/db.php';
include '../../inc/auth.php'; 
if (session_status() === PHP_SESSION_NONE) session_start();

/* ===== 1. ประมวลผล AJAX Update Access ===== */
if (isset($_POST['update_access']) && isset($_POST['file_id'])) {
    $file_id = (int)$_POST['file_id'];
    $stmt = $conn->prepare("UPDATE project_files SET access_count = access_count + 1, last_access = NOW() WHERE file_id = :fid");
    $stmt->execute([':fid' => $file_id]);
    echo 'ok';
    exit;
}

if (!isset($_SESSION['user'])) {
    die("<div class='container mt-5 alert alert-danger text-center'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div>");
}

/* ===== 2. ข้อมูลผู้ใช้และสิทธิ์ ===== */
$user_role   = $_SESSION['user']['role'] ?? '';
$actual_role = strtolower($user_role);


// ปรับปรุงการรับค่า: รองรับทั้ง id (จาก admin) และ code (จากหน้าค้นหา)
$id_req = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$project_code_req = trim($_GET['code'] ?? '');

if (!$id_req && !$project_code_req) {
    die("<div class='container mt-5 alert alert-danger'>ไม่พบรหัสโครงงาน</div>");
}

/* ===== 3. ดึงข้อมูลโครงงาน ===== */
if ($id_req > 0) {
    // ดึงด้วย ID (คลิกมาจากหน้า Admin)
    $stmt = $conn->prepare("
        SELECT 
            p.*,
            ptp.advisor_main,
            ptp.advisor_co,
            ptp.advisor_main_id,
            ptp.advisor_co_id
        FROM projects p
        LEFT JOIN project_teacher_project ptp
            ON p.project_id = ptp.project_id
        WHERE p.project_id = :id
    ");
    $stmt->execute([':id' => $id_req]);

} else {
    // ดึงด้วย Code (ค้นหาจากหน้าหลัก)
    $stmt = $conn->prepare("
        SELECT 
            p.*,
            ptp.advisor_main,
            ptp.advisor_co,
            ptp.advisor_main_id,
            ptp.advisor_co_id
        FROM projects p
        LEFT JOIN project_teacher_project ptp
            ON p.project_id = ptp.project_id
        WHERE p.project_code = :code
    ");
    $stmt->execute([':code' => $project_code_req]);
}


$project = $stmt->fetch(PDO::FETCH_ASSOC);

$is_admin   = ($actual_role === 'admin');
$is_advisor = false;
$show_code  = false;

if ($actual_role === 'teacher') {
    $user_id = $_SESSION['user']['user_id'];

    if (
        $user_id == ($project['advisor_main_id'] ?? 0) ||
        $user_id == ($project['advisor_co_id'] ?? 0)
    ) {
        $is_advisor = true;
    }
}

if ($is_admin || $is_advisor) {
    $show_code = true;
}


if (!$project) {
    die("<div class='container mt-5 alert alert-danger'>ไม่พบข้อมูลโครงการ</div>");
}

$project_id = $project['project_id'];

/* ===== ตรวจสอบว่าเป็นครูที่ปรึกษาโครงงานหรือไม่ ===== */
$is_advisor = false;

if ($actual_role === 'teacher') {
    $user_id = $_SESSION['user']['user_id'];

    if (
        $user_id == ($project['advisor_main_id'] ?? 0) ||
        $user_id == ($project['advisor_co_id'] ?? 0)
    ) {
        $is_advisor = true;
    }
}


// ดึงผู้จัดทำ
$stmtUsers = $conn->prepare("SELECT user_name FROM project_users WHERE project_id = :pid");
$stmtUsers->execute([':pid' => $project_id]);
$authors = $stmtUsers->fetchAll(PDO::FETCH_COLUMN);

// ดึงไฟล์
$stmtFiles = $conn->prepare("SELECT * FROM project_files WHERE project_id = :pid");
$stmtFiles->execute([':pid' => $project_id]);
$files = $stmtFiles->fetchAll(PDO::FETCH_ASSOC);

include '../../inc/header.php';
?>

<style>
    .detail-container {
        max-width: 1100px; margin: 30px auto; background: #fff;
        border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.1);
        overflow: hidden; border: 1px solid #eee;
    }
    .status-bar {
        background: <?= $project['status'] === 'approved' ? '#28a745' : ($project['status'] === 'pending' ? '#ffc107' : '#dc3545') ?>;
        height: 6px; width: 100%;
    }
    .info-group { margin-bottom: 1.2rem; padding: 10px; background: #fcfcfc; border-radius: 8px; border: 1px solid #f0f0f0; }
    .info-label { font-weight: 700; color: #888; font-size: 0.75rem; text-transform: uppercase; display: block; margin-bottom: 4px; }
    .info-value { color: #333; font-size: 1rem; font-weight: 500; }
    .section-title { 
        border-left: 5px solid #b40000; padding-left: 15px; 
        margin: 30px 0 15px 0; font-weight: 700; color: #b40000;
        background: linear-gradient(90deg, #fff5f5 0%, #fff 100%);
        padding-top: 5px; padding-bottom: 5px;
    }
    .content-text { line-height: 1.8; color: #444; text-align: justify; }
</style>

<div class="container py-4">
    <div class="detail-container">
        <div class="status-bar"></div>
        <div class="p-4 p-md-5">
            
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div class="flex-grow-1">
                    <h2 class="fw-bold text-dark mb-1"><?= htmlspecialchars($project['title_th']) ?></h2>
                    <h5 class="text-muted fst-italic fw-light"><?= htmlspecialchars($project['title_en']) ?></h5>
                </div>
                <?php if($show_code): ?>
                    <div class="ms-3">
                        <span class="badge bg-dark px-3 py-2 shadow-sm" style="letter-spacing: 1px;">
                            <i class="bi bi-qr-code me-1"></i> CODE: <?= htmlspecialchars($project['project_code']) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="info-group">
                        <span class="info-label">ปีการศึกษา</span>
                        <div class="info-value"><?= htmlspecialchars($project['academic_year'] ?? '-') ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-group">
                        <span class="info-label">ประเภท</span>
                        <div class="info-value"><?= htmlspecialchars($project['project_type'] ?? '-') ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-group">
                        <span class="info-label">ระดับการศึกษา</span>
                        <div class="info-value"><?= htmlspecialchars($project['education_level'] ?? '-') ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-group text-center">
                        <span class="info-label">สถานะโครงการ</span>
                        <span class="badge rounded-pill bg-<?= $project['status'] === 'approved' ? 'success' : ($project['status'] === 'pending' ? 'warning text-dark' : 'danger') ?>">
                            <?= strtoupper($project['status']) ?>
                        </span>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="info-group">
                        <span class="info-label">สาขาวิชา/แผนกวิชา</span>
                        <div class="info-value"><?= htmlspecialchars($project['department'] ?? '-') ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-group">
                        <span class="info-label">ระยะเวลาดำเนินงาน</span>
                        <div class="info-value"><i class="bi bi-calendar-event me-2 text-primary"></i><?= htmlspecialchars($project['duration'] ?? '-') ?></div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="info-group h-100">
                        <span class="info-label">คณะผู้จัดทำ</span>
                        <div class="info-value text-primary">
                            <ul class="list-unstyled mb-0">
                                <?php foreach($authors as $name): ?>
                                    <li><i class="bi bi-person-fill me-2"></i><?= htmlspecialchars($name) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-group h-100">
                        <span class="info-label">ครูที่ปรึกษาโครงงาน</span>
                        <div class="info-value">
                            <div class="mb-1"><i class="bi bi-person-check-fill me-2 text-success"></i><?= htmlspecialchars($project['advisor_main'] ?? '-') ?> (หลัก)</div>
                            <?php if(!empty($project['advisor_co'])): ?>
                                <div><i class="bi bi-person-plus me-2 text-secondary"></i><?= htmlspecialchars($project['advisor_co']) ?> (ร่วม)</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="section-title">บทคัดย่อ (Abstract)</h5>
            <div class="content-text p-3 bg-light rounded border">
                <?= nl2br(htmlspecialchars($project['abstract'] ?? 'ไม่มีข้อมูล')) ?>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h5 class="section-title">วัตถุประสงค์ของโครงงาน</h5>
                    <div class="content-text ps-3">
                        <?= nl2br(htmlspecialchars($project['objective'] ?? '-')) ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <h5 class="section-title">ขอบเขตของโครงงาน</h5>
                    <div class="content-text ps-3">
                        <?= nl2br(htmlspecialchars($project['scope'] ?? '-')) ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h5 class="section-title">วัสดุ อุปกรณ์ / เทคโนโลยีที่ใช้</h5>
                    <div class="content-text ps-3">
                        <?= nl2br(htmlspecialchars($project['tools'] ?? '-')) ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <h5 class="section-title">จุดเด่นของโครงงาน (Highlight)</h5>
                    <div class="content-text ps-3">
                        <?= nl2br(htmlspecialchars($project['highlight'] ?? '-')) ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h5 class="section-title">วิธีดำเนินการ (Working Principle)</h5>
                    <div class="content-text ps-3">
                        <?= nl2br(htmlspecialchars($project['working_principle'] ?? '-')) ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <h5 class="section-title">ประโยชน์ที่ได้รับ (Benefit)</h5>
                    <div class="content-text ps-3">
                        <?= nl2br(htmlspecialchars($project['benefit'] ?? '-')) ?>
                    </div>
                </div>
            </div>

            <?php if(!empty($project['github_link'])): ?>
                <div class="mt-4 p-3 border rounded d-flex align-items-center bg-white shadow-sm border-start border-4 border-dark">
                    <i class="bi bi-github fs-2 me-3"></i>
                    <div>
                        <span class="info-label">Source Code / Repository</span>
                        <a href="<?= htmlspecialchars($project['github_link']) ?>" target="_blank" class="text-decoration-none fw-bold text-dark">
                            <?= htmlspecialchars($project['github_link']) ?> <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if(!empty($files)): ?>
                <h5 class="section-title">เอกสารประกอบและไฟล์ดาวน์โหลด</h5>
                <div class="table-responsive rounded shadow-sm border">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">ชื่อไฟล์เอกสาร</th>
                                <th class="text-center">ยอดดาวน์โหลด</th>
                                <th class="text-center">เข้าถึงล่าสุด</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($files as $f): 
                                $file_url = "/PJ_Recall/uploads/projects/" . $f['file_path'];
                            ?>
                            <tr>
                                <td class="ps-3">
                                    <a href="<?= htmlspecialchars($file_url) ?>" download onclick="updateAccess(<?= $f['file_id'] ?>)" class="text-danger fw-bold text-decoration-none">
                                        <i class="bi bi-file-earmark-arrow-down me-2 fs-5"></i><?= htmlspecialchars($f['file_name']) ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border px-3" id="count-<?= $f['file_id'] ?>">
                                        <?= $f['access_count'] ?> ครั้ง
                                    </span>
                                </td>
                                <td class="text-center">
                                    <small class="text-muted">
                                        <?= $f['last_access'] ? date('d/m/Y H:i', strtotime($f['last_access'])) : 'ยังไม่ถูกเข้าถึง' ?>
                                    </small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="mt-5 d-flex justify-content-between align-items-center border-top pt-4">
                <button onclick="history.back()" class="btn btn-outline-dark px-4 shadow-sm">
                    <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
                </button>
                
                <?php if($is_admin || $is_advisor): ?>
                    <a href="../PJ/edit_pj.php?id=<?= $project_id ?>" class="btn btn-warning px-4 fw-bold shadow-sm text-dark">
                        <i class="bi bi-pencil-square me-2"></i>แก้ไขข้อมูลโครงงาน
                    </a>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script>
function updateAccess(fileId) {
    const params = new URLSearchParams();
    params.append('update_access', '1');
    params.append('file_id', fileId);
    fetch('', { method: 'POST', body: params });
    
    let countElem = document.getElementById('count-' + fileId);
    if(countElem) {
        let current = parseInt(countElem.innerText) || 0;
        countElem.innerText = (current + 1) + " ครั้ง";
    }
}
</script>

<?php include '../../inc/footer.php'; ?>