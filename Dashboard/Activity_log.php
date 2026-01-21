<?php
require '../DB/db.php';
include '../Inc/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// ตรวจสอบสิทธิ์ admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo "<div class='container mt-5 text-center'><div class='alert alert-danger shadow-sm'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div></div>";
    include '../Inc/footer.php';
    exit;
}

// ลบ log เกิน 5 ปีอัตโนมัติ (Cleanup)
$deleteBefore = date('Y-m-d H:i:s', strtotime('-5 years'));
$conn->prepare("DELETE FROM activity_log WHERE deleted_at < ?")->execute([$deleteBefore]);

// --- Logic การ Restore ข้อมูล ---
if (isset($_GET['restore_id'])) {
    $restoreId = intval($_GET['restore_id']);
    $stmt = $conn->prepare("SELECT * FROM activity_log WHERE id = ? AND restore_status = 0");
    $stmt->execute([$restoreId]);
    $log = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($log) {
        $data = json_decode($log['item_data'], true);
        $type = $log['item_type'];

        switch ($type) {
            case 'user':    $table = 'users'; break;
            case 'project': $table = 'projects'; break;
            case 'file':    $table = 'project_files'; break;
            default: die("ประเภทข้อมูลไม่รองรับ");
        }

        // ตรวจสอบเงื่อนไขพิเศษสำหรับโครงงาน
        if ($type === 'project' && !empty($data['creator_id'])) {
            $chk = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
            $chk->execute([$data['creator_id']]);
            if (!$chk->fetch()) {
                echo "<script>alert('ไม่สามารถกู้คืนโครงงานได้: เนื่องจากผู้สร้าง (User) ถูกลบออกจากระบบไปแล้ว'); window.location.href='activity_log.php';</script>";
                exit;
            }
        }

        $fields = array_keys($data);
        $values = array_values($data);
        $placeholders = implode(',', array_fill(0, count($fields), '?'));

        try {
            $sql = "INSERT INTO $table (" . implode(',', $fields) . ") VALUES ($placeholders)";
            $conn->prepare($sql)->execute($values);

            $conn->prepare("UPDATE activity_log SET restore_status = 1, restored_at = NOW() WHERE id = ?")
                 ->execute([$restoreId]);

            echo "<script>alert('กู้คืนข้อมูลสำเร็จ'); window.location.href='activity_log.php';</script>";
        } catch (Exception $e) {
            echo "<script>alert('เกิดข้อผิดพลาด: ข้อมูลนี้อาจมีอยู่ในระบบอยู่แล้ว'); window.location.href='activity_log.php';</script>";
        }
        exit;
    }
}

// ดึงข้อมูล Log ทั้งหมด (ย้อนหลัง 5 ปี)
$fiveYearsAgo = date('Y-m-d H:i:s', strtotime('-5 years'));
$stmt = $conn->prepare("SELECT * FROM activity_log WHERE deleted_at >= ? ORDER BY deleted_at DESC");
$stmt->execute([$fiveYearsAgo]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_logs = count($logs);
$restored_count = count(array_filter($logs, fn($l) => $l['restore_status'] == 1));
?>

<style>
    :root { --p-red: #b40000; --s-yellow: #ffc400; }
    body { background-color: #f8f9fa; }
    .admin-header { background: #fff; border-bottom: 3px solid var(--s-yellow); padding: 25px 0; margin-bottom: 30px; }
    .stat-card { border: none; border-left: 5px solid var(--s-yellow); border-radius: 10px; background: #fff; transition: 0.3s; }
    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .nav-tabs { border-bottom: 2px solid #dee2e6; }
    .nav-tabs .nav-link { color: #555; font-weight: 600; border: none; padding: 12px 25px; transition: 0.3s; }
    .nav-tabs .nav-link.active { color: var(--p-red); border-bottom: 3px solid var(--p-red); background: none; }
    .table thead { background-color: var(--p-red); color: white; }
    .btn-restore { background-color: #28a745; color: white; border-radius: 6px; border: none; padding: 6px 16px; font-size: 0.85rem; font-weight: 600; transition: 0.3s; display: inline-block; }
    .btn-restore:hover { background-color: #218838; transform: scale(1.05); color: white; }
    .project-info-box { background: #f0f2f5; padding: 5px 10px; border-radius: 6px; border-left: 3px solid var(--p-red); }
    .badge-status { font-weight: 500; font-size: 0.8rem; }
</style>

<div class="admin-header shadow-sm">
    <div class="container">
        <h2 class="fw-bold mb-1"><i class="bi bi-trash3-fill text-danger me-2"></i>ถังขยะระบบ (Recycle Bin)</h2>
        <p class="text-muted mb-0">จัดการและกู้คืนข้อมูลที่ถูกลบย้อนหลัง 5 ปี (ระบุรหัสโครงงานสำหรับไฟล์)</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card stat-card shadow-sm p-3">
                <div class="small text-muted text-uppercase fw-bold">รายการที่ถูกลบทั้งหมด</div>
                <div class="h3 fw-bold mb-0"><?= number_format($total_logs) ?> <span class="fs-6 fw-normal">รายการ</span></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card shadow-sm p-3" style="border-left-color: #28a745;">
                <div class="small text-muted text-uppercase fw-bold">กู้คืนสำเร็จแล้ว</div>
                <div class="h3 fw-bold mb-0 text-success"><?= number_format($restored_count) ?> <span class="fs-6 fw-normal text-dark">รายการ</span></div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" id="binTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="user-tab" data-bs-toggle="tab" data-bs-target="#user-pane" type="button"><i class="bi bi-people me-2"></i>ผู้ใช้</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="project-tab" data-bs-toggle="tab" data-bs-target="#project-pane" type="button"><i class="bi bi-journal-text me-2"></i>โครงงาน</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="file-tab" data-bs-toggle="tab" data-bs-target="#file-pane" type="button"><i class="bi bi-file-earmark-arrow-up me-2"></i>ไฟล์แนบ</button>
        </li>
    </ul>

    <div class="tab-content card border-0 shadow-sm p-4" style="border-radius: 15px;">
        
        <div class="tab-pane fade show active" id="user-pane">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>วันเวลาที่ลบ</th>
                            <th>รหัสประจำตัว</th>
                            <th>ชื่อผู้ใช้/อีเมล</th>
                            <th>ผู้ลบ</th>
                            <th>สถานะ</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): if ($log['item_type'] !== 'user') continue; $data = json_decode($log['item_data'], true); ?>
                        <tr>
                            <td class="small"><?= date('d/m/Y H:i', strtotime($log['deleted_at'])) ?></td>
                            <td><?= htmlspecialchars($data['student_id'] ?? '-') ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($data['full_name'] ?? $data['email'] ?? '-') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($log['deleted_by']) ?></span></td>
                            <td>
                                <?= $log['restore_status'] 
                                    ? '<span class="badge bg-success-subtle text-success badge-status">กู้คืนแล้ว</span>' 
                                    : '<span class="badge bg-secondary-subtle text-secondary badge-status">รอกู้คืน</span>' ?>
                            </td>
                            <td class="text-center">
                                <?php if (!$log['restore_status']): ?>
                                    <a href="?restore_id=<?= $log['id'] ?>" class="btn-restore text-decoration-none" onclick="return confirm('กู้คืนข้อมูลผู้ใช้รายนี้?')">Restore</a>
                                <?php else: ?>
                                    <button disabled class="btn btn-sm btn-light text-muted border-0">สำเร็จ</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="project-pane">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>วันเวลาที่ลบ</th>
                            <th>รหัสโครงงาน</th>
                            <th>ชื่อโครงงาน</th>
                            <th>ผู้ลบ</th>
                            <th>สถานะ</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): if ($log['item_type'] !== 'project') continue; $data = json_decode($log['item_data'], true); ?>
                        <tr>
                            <td class="small"><?= date('d/m/Y H:i', strtotime($log['deleted_at'])) ?></td>
                            <td><code><?= htmlspecialchars($data['project_code'] ?? '-') ?></code></td>
                            <td class="fw-bold" style="max-width: 300px;"><?= htmlspecialchars($data['title_th'] ?? $data['title_en'] ?? '-') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($log['deleted_by']) ?></span></td>
                            <td><?= $log['restore_status'] ? '<span class="badge bg-success">กู้คืนแล้ว</span>' : '<span class="badge bg-secondary">รอกู้คืน</span>' ?></td>
                            <td class="text-center">
                                <?php if (!$log['restore_status']): ?>
                                    <a href="?restore_id=<?= $log['id'] ?>" class="btn-restore text-decoration-none" onclick="return confirm('กู้คืนโครงงานนี้?')">Restore</a>
                                <?php else: ?>
                                    <button disabled class="btn btn-sm btn-light">สำเร็จ</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="file-pane">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>วันเวลาที่ลบ</th>
                            <th>ชื่อไฟล์</th>
                            <th>มาจากโครงงาน (รหัส/ชื่อ)</th>
                            <th>ผู้ลบ</th>
                            <th>สถานะ</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($logs as $log): 
                            if ($log['item_type'] !== 'file') continue; 
                            $data = json_decode($log['item_data'], true);
                            
                            // ดึงข้อมูลโครงงานที่ไฟล์นี้เคยสังกัดอยู่
                            $p_stmt = $conn->prepare("SELECT project_code, title_th FROM projects WHERE project_id = ?");
                            $p_stmt->execute([$data['project_id'] ?? 0]);
                            $project = $p_stmt->fetch(PDO::FETCH_ASSOC);
                        ?>
                        <tr>
                            <td class="small"><?= date('d/m/Y H:i', strtotime($log['deleted_at'])) ?></td>
                            <td class="text-primary fw-bold">
                                <i class="bi bi-file-earmark-medical-fill me-1"></i>
                                <?= htmlspecialchars($data['file_name'] ?? '-') ?>
                            </td>
                            <td>
                                <?php if ($project): ?>
                                    <div class="project-info-box shadow-sm">
                                        <small class="d-block text-danger fw-bold">Code: <?= htmlspecialchars($project['project_code']) ?></small>
                                        <span class="small text-dark"><?= htmlspecialchars($project['title_th']) ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted italic small"><i class="bi bi-exclamation-triangle me-1"></i>ไม่พบข้อมูลโครงงานหลัก</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($log['deleted_by']) ?></span></td>
                            <td>
                                <?= $log['restore_status'] 
                                    ? '<span class="badge bg-success">กู้คืนแล้ว</span>' 
                                    : '<span class="badge bg-secondary">รอกู้คืน</span>' ?>
                            </td>
                            <td class="text-center">
                                <?php if (!$log['restore_status']): ?>
                                    <a href="?restore_id=<?= $log['id'] ?>" class="btn-restore text-decoration-none" onclick="return confirm('กู้คืนไฟล์นี้กลับสู่โครงงาน?')">Restore</a>
                                <?php else: ?>
                                    <button disabled class="btn btn-sm btn-light">สำเร็จ</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        </div>
</div>

<?php include '../Inc/footer.php'; ?>