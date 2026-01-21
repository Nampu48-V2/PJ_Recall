<?php
ob_start();
require_once '../../DB/db.php';
include '../../Inc/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// 1. ตรวจสอบสิทธิ์ Admin (คงไว้ตามโค้ดเดิม)
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("<div class='container mt-5 text-center'><div class='alert alert-danger shadow-sm'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div></div>");
}


// --- ส่วนที่ปรับใหม่: กำหนด Path รูปโปรไฟล์ของ Admin ที่ Login อยู่ ---
$admin_img = !empty($_SESSION['user']['profile_img']) 
             ? "/PJ_Recall/uploads/profile/" . $_SESSION['user']['profile_img'] 
             : "/PJ_Recall/assets/img/default-avatar.png";

// 2. LOGIC การจัดการ (คงไว้ตามโค้ดเดิม)
if (isset($_GET['delete_user'])) {
    $id = (int)$_GET['delete_user'];
    if ($id != $_SESSION['user']['user_id']) {
        $conn->prepare("DELETE FROM users WHERE user_id = ?")->execute([$id]);
        header("Location: admin.php?tab=user&msg=user_deleted");
        exit;
    }
}

if (isset($_GET['delete_pj'])) {
    $pj_id = (int)$_GET['delete_pj'];
    $conn->prepare("DELETE FROM projects WHERE project_id = ?")->execute([$pj_id]);
    header("Location: admin.php?tab=project&msg=pj_deleted");
    exit;
}

if (isset($_GET['set_status']) && isset($_GET['pj_id'])) {
    $status = $_GET['set_status'];
    $pj_id = (int)$_GET['pj_id'];
    $conn->prepare("UPDATE projects SET status = ? WHERE project_id = ?")->execute([$status, $pj_id]);
    header("Location: admin.php?tab=project&msg=status_updated");
    exit;
}

// 3. ตั้งค่า Pagination & Search (คงไว้ตามโค้ดเดิม)
$tab = $_GET['tab'] ?? 'dashboard';
$limit = 15; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// 4. LOGIC ดึงข้อมูล (คงไว้ตามโค้ดเดิม)
$items = [];
$total_rows = 0;

if ($tab === 'user') {
    $where = "";
    $params = [];

    if ($search) {
        $where = "WHERE 
            full_name    LIKE ?
            OR student_id LIKE ?
            OR id_card    LIKE ?
            OR role       LIKE ?
        ";
        $params = array_fill(0, 4, "%$search%");
    }
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM users $where");
    $stmt_count->execute($params);
    $total_rows = $stmt_count->fetchColumn();
    $stmt_data = $conn->prepare("SELECT * FROM users $where ORDER BY user_id DESC LIMIT $limit OFFSET $offset");
    $stmt_data->execute($params);
    $items = $stmt_data->fetchAll(PDO::FETCH_ASSOC);
} elseif ($tab === 'project') {
    $where = "";
    $params = [];

    if ($search) {
        $where = "WHERE 
            title_th        LIKE ?
            OR title_en     LIKE ?
            OR project_code LIKE ?
            OR advisor_main LIKE ?
            OR advisor_co   LIKE ?
            OR status       LIKE ?
        ";
        $params = array_fill(0, 6, "%$search%");
    }
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM projects $where");
    $stmt_count->execute($params);
    $total_rows = $stmt_count->fetchColumn();
    $stmt_data = $conn->prepare("SELECT * FROM projects $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $stmt_data->execute($params);
    $items = $stmt_data->fetchAll(PDO::FETCH_ASSOC);
}

$total_pages = ceil($total_rows / $limit);

$stats = [
    'u' => $conn->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'p' => $conn->query("SELECT COUNT(*) FROM projects")->fetchColumn(),
    'wait' => $conn->query("SELECT COUNT(*) FROM projects WHERE status='pending'")->fetchColumn()
];
?>

<style>
    :root { --p-red: #b40000; --s-yellow: #ffc400; }
    body { background-color: #f8f9fa; font-family: 'Sarabun', sans-serif; }
    .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
    .sidebar-nav .nav-link { color: #444; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: 0.2s; }
    .sidebar-nav .nav-link.active { background: var(--p-red) !important; color: #fff !important; box-shadow: 0 4px 10px rgba(180,0,0,0.2); }
    .pagination .page-link { color: var(--p-red) !important; border: none; margin: 0 3px; border-radius: 5px; }
    .pagination .page-item.active .page-link { background: var(--p-red) !important; color: #fff !important; }
    .badge-student { background-color: #0d6efd; color: #fff; }
    .badge-teacher { background-color: #ffc107; color: #000; }
    .badge-admin { background-color: #dc3545; color: #fff; }
    .user-avatar-list { width: 35px; height: 35px; object-fit: cover; border-radius: 50%; }
</style>

<div class="container-fluid py-4 px-lg-5">
    <div class="row">
        <div class="col-lg-3 mb-4">
            <div class="card card-custom p-3 sticky-top" style="top: 20px;">
                <div class="text-center mb-3">
                    <img src="<?= $admin_img ?>" class="rounded-circle border mb-2 shadow-sm" style="width:80px; height:80px; object-fit:cover; border: 3px solid #fff !important;">
                    <h6 class="mb-0 fw-bold"><?= htmlspecialchars($_SESSION['user']['full_name']) ?></h6>
                    <span class="badge bg-danger">ADMINISTRATOR</span>
                </div>
                <hr>
                <nav class="nav flex-column sidebar-nav">
                    <a class="nav-link <?= $tab=='dashboard'?'active':'' ?>" href="admin.php?tab=dashboard"><i class="bi bi-speedometer2 me-2"></i> หน้าแรก</a>
                    <a class="nav-link <?= $tab=='user'?'active':'' ?>" href="admin.php?tab=user"><i class="bi bi-people me-2"></i> จัดการผู้ใช้งาน</a>
                    <a class="nav-link <?= $tab=='project'?'active':'' ?>" href="admin.php?tab=project"><i class="bi bi-journal-text me-2"></i> จัดการโครงงาน</a>
                    <hr>
                    <a class="nav-link text-dark" href="/PJ_Recall/Pages/Setting/profile.php"><i class="bi bi-person-gear me-2"></i> ตั้งค่าโปรไฟล์</a>
                    <a class="nav-link text-danger mt-1" href="../logout.php" onclick="return confirm('ยืนยันออกจากระบบ?')"><i class="bi bi-box-arrow-left me-2"></i> ออกจากระบบ</a>
                </nav>
            </div>
        </div>

        <div class="col-lg-9">
            <?php if($tab == 'dashboard'): ?>
                <h4 class="fw-bold mb-4">ภาพรวมระบบ</h4>
                <div class="row g-3 mb-4">
                    <div class="col-md-4"><div class="card card-custom p-4 bg-white border-start border-primary border-5 text-center"><small class="text-muted">ผู้ใช้ทั้งหมด</small><h2 class="fw-bold mb-0"><?= number_format($stats['u']) ?></h2></div></div>
                    <div class="col-md-4"><div class="card card-custom p-4 bg-white border-start border-success border-5 text-center"><small class="text-muted">โครงงานทั้งหมด</small><h2 class="fw-bold mb-0"><?= number_format($stats['p']) ?></h2></div></div>
                    <div class="col-md-4"><div class="card card-custom p-4 bg-white border-start border-warning border-5 text-center"><small class="text-muted">รออนุมัติ</small><h2 class="fw-bold text-danger mb-0"><?= number_format($stats['wait']) ?></h2></div></div>
                </div>
                <div class="card card-custom p-5 text-center bg-white">
                    <img src="https://img.freepik.com/free-vector/data-report-concept-illustration_114360-883.jpg" style="max-width:250px; opacity: 0.7;" class="mx-auto">
                    <p class="text-muted mt-3">พร้อมสำหรับการจัดการข้อมูลสมาชิกและโครงงาน</p>
                </div>

            <?php else: ?>
                <div class="card card-custom p-4 bg-white">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                        <h4 class="fw-bold mb-0"><?= $tab=='user'?'จัดการสมาชิก':'จัดการโครงงาน' ?> (<?= number_format($total_rows) ?>)</h4>
                        <div class="d-flex gap-2">
                            <form method="GET" class="d-flex gap-1">
                                <input type="hidden" name="tab" value="<?= $tab ?>">
                                <input type="text" name="search" class="form-control form-control-sm" placeholder="ค้นหา..." value="<?= htmlspecialchars($search) ?>">
                                <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-search"></i></button>
                            </form>
                            <a href="<?= $tab=='user'?'add_us.php':'../PJ/add_pj.php' ?>" class="btn btn-primary btn-sm rounded-pill px-3">+ เพิ่มใหม่</a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <?php if($tab == 'user'): ?>
                                        <th>รูป</th><th>ชื่อ-นามสกุล</th><th class="text-center">สิทธิ์</th><th>รหัส/อีเมล</th><th class="text-center">จัดการ</th>
                                    <?php else: ?>
                                        <th>รหัส</th><th>ชื่อโครงงาน</th><th class="text-center">สถานะ</th><th class="text-center">จัดการ</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($items) > 0): foreach($items as $row): ?>
                                <tr>
                                    <?php if($tab == 'user'): ?>
                                        <td>
                                            <img src="<?= !empty($row['profile_img']) ? '/PJ_Recall/uploads/profile/'.$row['profile_img'] : '/PJ_Recall/assets/img/default-avatar.png' ?>" class="user-avatar-list border">
                                        </td>
                                        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                                        <td class="text-center">
                                            <?php 
                                                $role = strtolower($row['role']);
                                                if($role == 'admin') echo '<span class="badge badge-admin rounded-pill px-3">ADMIN</span>';
                                                elseif($role == 'teacher') echo '<span class="badge badge-teacher rounded-pill px-3">TEACHER</span>';
                                                else echo '<span class="badge badge-student rounded-pill px-3">STUDENT</span>';
                                            ?>
                                        </td>
                                        <td><small><?= $row['student_id'] ?: $row['id_card'] ?><br><span class="text-muted"><?= $row['email'] ?></span></small></td>
                                        <td class="text-center">
                                            <div class="btn-group gap-1">
                                                <a href="view_us.php?id=<?= $row['user_id'] ?>" class="btn btn-sm btn-outline-info border-0" title="ดูรายละเอียด"><i class="bi bi-eye"></i></a>
                                                
                                                <a href="edit_us.php?id=<?= $row['user_id'] ?>" class="btn btn-sm btn-outline-primary border-0"><i class="bi bi-pencil"></i></a>
                                                <a href="?tab=user&delete_user=<?= $row['user_id'] ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('ต้องการลบผู้ใช้นี้?')"><i class="bi bi-trash"></i></a>
                                            </div>
                                        </td>
                                    <?php else: ?>
                                        <td><span class="badge bg-light text-dark border"><?= $row['project_code'] ?: 'N/A' ?></span></td>
                                        <td><div class="text-truncate" style="max-width:250px;"><strong><?= htmlspecialchars($row['title_th']) ?></strong></div></td>
                                        <td class="text-center">
                                            <span class="badge bg-<?= $row['status']=='approved'?'success':($row['status']=='pending'?'warning':'danger') ?> px-3 rounded-pill">
                                                <?= strtoupper($row['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group gap-1">
                                                <a href="../PJ/view_pj.php?id=<?= $row['project_id'] ?>" class="btn btn-sm btn-outline-info border-0" title="ดูรายละเอียด"><i class="bi bi-eye"></i></a>

                                                <?php if($row['status'] == 'pending'): ?>
                                                    <a href="?tab=project&set_status=approved&pj_id=<?= $row['project_id'] ?>" class="btn btn-sm btn-success" title="อนุมัติ" onclick="return confirm('อนุมัติโครงงาน?')"><i class="bi bi-check-circle"></i></a>
                                                    <a href="?tab=project&set_status=rejected&pj_id=<?= $row['project_id'] ?>" class="btn btn-sm btn-danger" title="ปฏิเสธ" onclick="return confirm('ปฏิเสธโครงงาน?')"><i class="bi bi-x-circle"></i></a>
                                                <?php endif; ?>
                                                <a href="../PJ/edit_pj.php?id=<?= $row['project_id'] ?>" class="btn btn-sm btn-outline-dark border-0"><i class="bi bi-pencil"></i></a>
                                                <a href="?tab=project&delete_pj=<?= $row['project_id'] ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('ต้องการลบโครงงานนี้?')"><i class="bi bi-trash"></i></a>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; else: ?>
                                    <tr><td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลที่ต้องการ</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if($total_pages > 1): ?>
                    <nav class="mt-4"><ul class="pagination justify-content-center">
                        <?php for($i=1; $i<=$total_pages; $i++): ?>
                            <li class="page-item <?= $i==$page?'active':'' ?>">
                                <a class="page-link shadow-sm" href="?tab=<?= $tab ?>&page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul></nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../Inc/footer.php'; ob_end_flush(); ?>