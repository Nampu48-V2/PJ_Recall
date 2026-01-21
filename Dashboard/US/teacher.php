<?php
ob_start();
require_once '../../DB/db.php';
include '../../Inc/header.php'; 

if (session_status() === PHP_SESSION_NONE) session_start();

/* ===== 1. ตรวจสอบสิทธิ์ (Teacher หรือ Admin) ===== */
if(!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['teacher', 'admin'])) {
    die("<div class='container mt-5 text-center'><div class='alert alert-danger shadow-sm'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div></div>");
}


$user_id       = $_SESSION['user']['user_id'];
$user_fullname = $_SESSION['user']['full_name'];
$user_role     = $_SESSION['user']['role'];

// --- ตั้งค่ารูปโปรไฟล์ให้เชื่อมโยงกับระบบกลาง ---
$teacher_img = !empty($_SESSION['user']['profile_img']) 
             ? "/PJ_Recall/uploads/profile/" . $_SESSION['user']['profile_img'] 
             : "/PJ_Recall/assets/img/default-avatar.png";

/* ===== 2. LOGIC การจัดการ (เฉพาะ ADMIN) ===== */
if ($user_role === 'admin') {
    if (isset($_GET['delete_pj'])) {
        $pj_id = (int)$_GET['delete_pj'];
        $conn->prepare("DELETE FROM projects WHERE project_id = ?")->execute([$pj_id]);
        header("Location: teacher.php?msg=deleted");
        exit;
    }
}

/* ===== 2.x LOGIC อนุมัติโครงงาน (Admin + Advisor หลัก) ===== */
if (isset($_GET['set_status'], $_GET['pj_id'])) {

    $status = $_GET['set_status'];
    $pj_id  = (int)$_GET['pj_id'];

    // ดึงข้อมูลโครงงาน เพื่อตรวจสอบสิทธิ์
    $stmtChk = $conn->prepare("
        SELECT advisor_main_id
        FROM project_teacher_project
        WHERE project_id = ?
    ");
    $stmtChk->execute([$pj_id]);
    $pj = $stmtChk->fetch(PDO::FETCH_ASSOC);

    $canApprove = false;

    if ($user_role === 'admin') {
        $canApprove = true;
    } elseif (
        $user_role === 'teacher' &&
        $pj &&
        $pj['advisor_main_id'] == $user_id
    ) {
        // ครูที่ปรึกษาหลักเท่านั้น
        $canApprove = true;
    }

    if ($canApprove && in_array($status, ['approved', 'rejected'])) {
        $conn->prepare("
            UPDATE projects 
            SET status = ? 
            WHERE project_id = ?
        ")->execute([$status, $pj_id]);
    }

    header("Location: teacher.php");
    exit;
}


/* ===== 3. ดึงข้อมูลสรุป ===== */
$project_count = $conn->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$pending_count = $conn->query("SELECT COUNT(*) FROM projects WHERE status='pending'")->fetchColumn();

/* ===== 4. ดึงรายการโครงงาน ===== */
if ($user_role === 'admin') {

    // admin เห็นทั้งหมด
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
        ORDER BY p.created_at DESC
    ");
    $stmt->execute();

} else {

    // teacher เห็นเฉพาะโครงงานที่ตัวเองเป็นที่ปรึกษา
$stmt = $conn->prepare("
    SELECT 
        p.*,
        ptp.advisor_main,
        ptp.advisor_co,
        ptp.advisor_main_id,
        ptp.advisor_co_id
    FROM projects p
    INNER JOIN project_teacher_project ptp
        ON p.project_id = ptp.project_id
    WHERE ptp.advisor_main_id = :uid1
       OR ptp.advisor_co_id = :uid2
    ORDER BY p.created_at DESC
");

$stmt->execute([
    ':uid1' => $user_id,
    ':uid2' => $user_id
]);


}

$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);


$members_stmt = $conn->prepare("SELECT user_name, student_id FROM project_users WHERE project_id = ?");
?>

<style>
    :root { --p-red: #b40000; --d-red: #7a0000; --s-yellow: #ffc400; }
    body { background-color: #f8f9fa; font-family: 'Noto Sans Thai', sans-serif; }
    .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
    .teacher-sidebar { top: 120px; }
    .status-badge-pill { border-radius: 50px; padding: 4px 12px; font-size: 0.8rem; font-weight: 600; }
    .table thead { background: linear-gradient(135deg, var(--p-red), var(--d-red)); color: white; }
    .btn-action { border-radius: 8px; transition: 0.2s; }
</style>

<div class="container-fluid py-4 px-lg-5">
    <div class="row">
        <div class="col-lg-3 mb-4">
            <div class="card card-custom p-4 text-center sticky-top teacher-sidebar">
                <div class="position-relative d-inline-block mx-auto mb-3">
                    <img src="<?= $teacher_img ?>" class="rounded-circle border shadow-sm" 
                         style="width:110px; height:110px; object-fit:cover; border: 4px solid #fff !important;">
                    <a href="/PJ_Recall/Pages/Setting/profile.php" class="btn btn-sm btn-dark rounded-circle position-absolute" 
                       style="bottom: 5px; right: 5px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-pencil-fill" style="font-size: 12px;"></i>
                    </a>
                </div>
                
                <h5 class="fw-bold mb-1"><?= htmlspecialchars($user_fullname) ?></h5>
                <span class="badge bg-warning text-dark mb-3 px-3 rounded-pill"><?= strtoupper($user_role) ?></span>
                
                <div class="row g-2 mt-2">
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <small class="text-muted d-block">ทั้งหมด</small>
                            <span class="fw-bold"><?= $project_count ?></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <small class="text-muted d-block">รอดำเนินการ</small>
                            <span class="fw-bold text-danger"><?= $pending_count ?></span>
                        </div>
                    </div>
                </div>
                
                <hr>
                <div class="text-start">
                    <a href="/PJ_Recall/Pages/Setting/profile.php" class="nav-link mb-2 text-dark"><i class="bi bi-person-gear me-2"></i> ตั้งค่าข้อมูลส่วนตัว</a>
                    <a href="../logout.php" class="nav-link text-danger mt-3" onclick="return confirm('ออกจากระบบหรือไม่?')">
                        <i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="card card-custom p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-stack me-2 text-danger"></i>จัดการโครงงานทั้งหมด</h4>
                    <a href="../PJ/add_pj.php" class="btn btn-danger btn-sm px-3 rounded-pill" style="background: var(--p-red);">
                        <i class="bi bi-plus-lg me-1"></i> เพิ่มโครงงาน
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th class="py-3 ps-3 text-center" style="width: 100px;">รหัส</th>
                                <th class="py-3">ชื่อโครงงาน</th>
                                <th class="py-3">ผู้จัดทำ</th>
                                <th class="py-3">ที่ปรึกษา</th>
                                <th class="py-3 text-center">สถานะ</th>
                                <th class="py-3 text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($projects as $p):
                                $members_stmt->execute([$p['project_id']]);
                                $members = $members_stmt->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <tr>
                                <td class="text-center">
                                    <span class="text-muted small fw-bold"><?= htmlspecialchars($p['project_code'] ?: 'N/A') ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark mb-0" style="font-size: 0.95rem;"><?= htmlspecialchars($p['title_th']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($p['title_en']) ?></div>
                                </td>
                                <td>
                                    <?php foreach($members as $m): ?>
                                        <div class="small text-dark">• <?= htmlspecialchars($m['user_name']) ?></div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <div class="small">
                                        <strong>หลัก:</strong>
                                        <?= htmlspecialchars($p['advisor_main'] ?? 'ยังไม่กำหนด') ?>
                                    </div>
                                    <?php if(!empty($p['advisor_co'])): ?>
                                        <div class="small text-muted">
                                            <strong>ร่วม:</strong> <?= htmlspecialchars($p['advisor_co']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <?php
                                $canApproveUI = false;

                                if ($user_role === 'admin') {

                                    $canApproveUI = true;

                                } elseif (
                                    $user_role === 'teacher' &&
                                    $user_id == $p['advisor_main_id']
                                ) {

                                    // ครูที่ปรึกษาหลักเท่านั้น
                                    $canApproveUI = true;
                                }
                                ?>

                                <td class="text-center">
                                    <?php
                                        $s = $p['status'];
                                        $badge_class = ($s == 'approved') ? 'bg-success' : (($s == 'pending') ? 'bg-warning text-dark' : 'bg-danger');
                                        $text = ($s == 'approved') ? 'อนุมัติแล้ว' : (($s == 'pending') ? 'รอดำเนินการ' : 'ปฏิเสธ');
                                    ?>
                                    <span class="badge status-badge-pill <?= $badge_class ?>"><?= $text ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group gap-1">
                                        <a href="../PJ/view_pj.php?id=<?= $p['project_id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="ดูรายละเอียด">
                                            <i class="bi bi-eye-fill"></i>
                                        </a>

                                        <?php if($canApproveUI): ?>
                                            <?php if($canApproveUI && $p['status'] == 'pending'): ?>

                                                <a href="?set_status=approved&pj_id=<?= $p['project_id'] ?>"
                                                class="btn btn-sm btn-success btn-action"
                                                onclick="return confirm('อนุมัติโครงงาน?')">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                </a>

                                                <a href="?set_status=rejected&pj_id=<?= $p['project_id'] ?>"
                                                class="btn btn-sm btn-danger btn-action"
                                                onclick="return confirm('ปฏิเสธโครงงาน?')">
                                                    <i class="bi bi-x-circle-fill"></i>
                                                </a>

                                            <?php endif; ?>
                                            <a href="?delete_pj=<?= $p['project_id'] ?>" class="btn btn-sm btn-outline-danger btn-action" onclick="return confirm('ลบโครงงานนี้?')">
                                                <i class="bi bi-trash3-fill"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php
                                            $can_edit = false;

                                            if ($user_role === 'admin') {
                                                $can_edit = true;
                                            } elseif (
                                                $user_role === 'teacher' &&
                                                (
                                                    $user_id == $p['advisor_main_id'] ||
                                                    $user_id == $p['advisor_co_id']
                                                )
                                            ) {
                                                $can_edit = true;
                                            }
                                            ?>

                                            <?php if($can_edit && $p['status'] !== 'approved'): ?>
                                                <a href="../PJ/edit_pj.php?id=<?= $p['project_id'] ?>" 
                                                class="btn btn-sm btn-outline-warning btn-action">
                                                    <i class="bi bi-pencil-fill"></i>
                                                </a>
                                            <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($projects)): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลโครงงานในระบบ</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../Inc/footer.php'; ob_end_flush(); ?>