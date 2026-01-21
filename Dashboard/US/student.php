<?php
ob_start();
require_once '../../DB/db.php';
include '../../Inc/header.php'; 

if (session_status() === PHP_SESSION_NONE) session_start();

/* ===== 1. ตรวจสอบสิทธิ์ (เฉพาะ Student เท่านั้น) ===== */
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    die("<div class='container mt-5 text-center'><div class='alert alert-danger shadow-sm'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div></div>");
}

// ป้องกัน Undefined Index ด้วย Null Coalescing Operator (??)
$user_id       = $_SESSION['user']['user_id'] ?? 0;
$user_fullname = $_SESSION['user']['full_name'] ?? 'ไม่ระบุชื่อ';
$user_role     = $_SESSION['user']['role'] ?? 'student';
$user_id = $_SESSION['user']['user_id'] ?? 0;

// ดึงรหัสนักศึกษาจากฐานข้อมูลโดยตรง (ป้องกันกรณี Session ไม่มีค่า)
$stmt_user = $conn->prepare("SELECT student_id FROM users WHERE user_id = ?");
$stmt_user->execute([$user_id]);
$user_data = $stmt_user->fetch(PDO::FETCH_ASSOC);

// กำหนดตัวแปรไว้ใช้แสดงผล
$student_id = $user_data['student_id'] ?? '-';

// --- ตั้งค่ารูปโปรไฟล์ให้ปลอดภัย ---
$profile_img = $_SESSION['user']['profile_img'] ?? '';
$student_img = !empty($profile_img) 
             ? "/PJ_Recall/uploads/profile/" . $profile_img 
             : "/PJ_Recall/assets/img/default-avatar.png";

/* ===== 2. ดึงข้อมูลสรุป (Stats) ===== */
$stmt_count = $conn->prepare("SELECT COUNT(*) FROM projects WHERE creator_id = ?");
$stmt_count->execute([$user_id]);
$my_project_count = $stmt_count->fetchColumn();

$stmt_approved = $conn->prepare("SELECT COUNT(*) FROM projects WHERE creator_id = ? AND status='approved'");
$stmt_approved->execute([$user_id]);
$approved_count = $stmt_approved->fetchColumn();

/* ===== 3. ดึงรายการโครงงานของตนเอง ===== */
$projects_stmt = $conn->prepare("
    SELECT * FROM projects 
    WHERE creator_id = ? 
    ORDER BY created_at DESC
");
$projects_stmt->execute([$user_id]);
$projects = $projects_stmt->fetchAll(PDO::FETCH_ASSOC);

// เตรียม SQL สำหรับดึงสมาชิก (ประหยัด Resource โดยเตรียมไว้ล่วงหน้า)
$members_stmt = $conn->prepare("SELECT user_name FROM project_users WHERE project_id = ?");
?>

<style>
    :root { --p-red: #b40000; --d-red: #7a0000; --s-yellow: #ffc400; }
    body { background-color: #f8f9fa; font-family: 'Noto Sans Thai', sans-serif; }
    .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
    .student-sidebar { top: 110px; z-index: 100; }
    .status-badge-pill { border-radius: 50px; padding: 5px 14px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
    .table thead { background: linear-gradient(135deg, var(--p-red), var(--d-red)); color: white; border: none; }
    .table-hover tbody tr:hover { background-color: rgba(180, 0, 0, 0.02); }
    .btn-action { border-radius: 8px; transition: 0.2s; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; }
    .project-title { font-size: 0.95rem; transition: 0.2s; text-decoration: none; color: #2d3436; }
    .project-title:hover { color: var(--p-red); }
    .locked-icon { color: #fdcb6e; }
</style>

<div class="container-fluid py-4 px-lg-5">
    <div class="row">
        <div class="col-lg-3 mb-4">
            <div class="card card-custom p-4 text-center sticky-top student-sidebar">
                <div class="position-relative d-inline-block mx-auto mb-3">
                    <img src="<?= $student_img ?>" class="rounded-circle border shadow-sm" 
                         style="width:110px; height:110px; object-fit:cover; border: 4px solid #fff !important;">
                    <a href="/PJ_Recall/Pages/Setting/profile.php" class="btn btn-sm btn-dark rounded-circle position-absolute" 
                       style="bottom: 5px; right: 5px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-pencil-fill" style="font-size: 12px;"></i>
                    </a>
                </div>
                
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($user_fullname) ?></h5>
                <p class="text-muted small mb-2">รหัสนักศึกษา: <span class="badge bg-light text-dark border"><?= htmlspecialchars($student_id) ?></span></p>
                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span class="badge bg-primary px-3 rounded-pill">STUDENT</span>
                </div>
                
                <div class="row g-2 mt-2">
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light shadow-sm">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">งานทั้งหมด</small>
                            <span class="fw-bold h5 mb-0"><?= number_format($my_project_count) ?></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light shadow-sm">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">ผ่านการอนุมัติ</small>
                            <span class="fw-bold h5 mb-0 text-success"><?= number_format($approved_count) ?></span>
                        </div>
                    </div>
                </div>
                
                <hr class="my-4">
                <div class="text-start">
                    <a href="/PJ_Recall/Pages/Setting/profile.php" class="nav-link mb-2 text-dark"><i class="bi bi-person-gear me-2"></i> ตั้งค่าข้อมูลส่วนตัว</a>
                    <a href="../logout.php" class="nav-link text-danger mt-3" onclick="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?')">
                        <i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="card card-custom p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-folder2-open me-2 text-danger"></i>รายการโครงงานของฉัน
                        </h4>
                        <small class="text-muted">จัดการและติดตามสถานะโครงงานที่ยื่นเสนอ</small>
                    </div>
                    <a href="../PJ/add_pj.php" class="btn btn-danger px-4 rounded-pill shadow-sm" style="background: var(--p-red);">
                        <i class="bi bi-plus-lg me-1"></i> ยื่นโครงงานใหม่
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th class="py-3 ps-3 text-center" style="width: 120px;">รหัสโครงงาน</th>
                                <th class="py-3">รายละเอียดโครงงาน</th>
                                <th class="py-3">สมาชิกในทีม</th>
                                <th class="py-3 text-center" style="width: 130px;">สถานะ</th>
                                <th class="py-3 text-center" style="width: 130px;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($projects as $p):
                                $members_stmt->execute([$p['project_id']]);
                                $members = $members_stmt->fetchAll(PDO::FETCH_ASSOC);
                                $is_approved = ($p['status'] == 'approved');
                            ?>
                            <tr>
                                <td class="text-center">
                                    <code class="fw-bold text-danger"><?= htmlspecialchars($p['project_code'] ?: 'PENDING') ?></code>
                                </td>
                                <td>
                                    <a href="../PJ/view_pj.php?id=<?= $p['project_id'] ?>" class="project-title fw-bold d-block mb-1">
                                        <?= $is_approved ? '<i class="bi bi-patch-check-fill text-success me-1"></i>' : '' ?>
                                        <?= htmlspecialchars($p['title_th']) ?>
                                    </a>
                                    <div class="text-muted small italic" style="font-size: 0.8rem;"><?= htmlspecialchars($p['title_en']) ?></div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <?php if(empty($members)): ?>
                                            <small class="text-muted italic">ยังไม่มีสมาชิก</small>
                                        <?php else: ?>
                                            <?php foreach($members as $m): ?>
                                                <small class="text-dark"><i class="bi bi-person-circle me-1 text-secondary"></i><?= htmlspecialchars($m['user_name']) ?></small>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <?php
                                        $s = $p['status'];
                                        $badge_class = ($s == 'approved') ? 'bg-success' : (($s == 'pending') ? 'bg-warning text-dark' : 'bg-danger');
                                        $text = ($s == 'approved') ? 'อนุมัติแล้ว' : (($s == 'pending') ? 'รอดำเนินการ' : 'ให้แก้ไข');
                                    ?>
                                    <span class="badge status-badge-pill <?= $badge_class ?> shadow-sm"><?= $text ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group gap-1">
                                        <a href="../PJ/view_pj.php?id=<?= $p['project_id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="ดูรายละเอียด">
                                            <i class="bi bi-eye-fill"></i>
                                        </a>

                                        <?php if(!$is_approved): ?>
                                            <a href="../PJ/edit_pj.php?id=<?= $p['project_id'] ?>" class="btn btn-sm btn-outline-warning btn-action" title="แก้ไขข้อมูล">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                            <a href="cancel_project.php?id=<?= $p['project_id'] ?>" class="btn btn-sm btn-outline-danger btn-action" onclick="return confirm('ยืนยันการลบโครงงานนี้? ข้อมูลจะไม่สามารถกู้คืนได้ (ยกเว้นแอดมิน)')" title="ลบ">
                                                <i class="bi bi-trash3-fill"></i>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-light btn-action border text-muted" disabled title="อนุมัติแล้ว ไม่สามารถแก้ไขได้">
                                                <i class="bi bi-lock-fill"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if(empty($projects)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
                                        <p class="mb-0">ไม่พบข้อมูลโครงงานที่คุณสร้าง</p>
                                        <a href="../PJ/add_pj.php" class="btn btn-link btn-sm text-danger text-decoration-none mt-2">เริ่มสร้างโครงงานแรกของคุณ</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../Inc/footer.php'; ob_end_flush(); ?>