<?php
require '../../DB/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// ===== 1. ตรวจสอบ login =====
$user_session = $_SESSION['user'] ?? null;
if (!$user_session) {
    die("<p style='color:red;'>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</p>");
}

$current_user_id = $user_session['user_id'] ?? 0;
$role = $user_session['role'] ?? '';

// ===== 2. รับ project_code =====
$project_code = $_POST['project_code'] ?? '';
if (!$project_code) {
    die("<p style='color:red;'>ไม่พบรหัสโครงการ</p>");
}

// ===== 3. ดึงข้อมูลโครงการพร้อมตรวจสอบเจ้าของ =====
// ตรวจสอบจาก creator_id หรือ สมาชิกใน project_users
$stmt = $conn->prepare("
    SELECT p.* FROM projects p
    LEFT JOIN project_users pu ON p.id = pu.project_id
    WHERE p.project_code = ?
");
$stmt->execute([$project_code]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die("<p style='color:red;'>ไม่พบโครงการนี้ในระบบ</p>");
}

// ===== 4. เงื่อนไขห้ามลบ =====
if ($project['status'] === 'approved' && !in_array($role, ['admin'])) {
    die("<p style='color:red;'>โครงการนี้ได้รับการอนุมัติแล้ว ไม่สามารถยกเลิกได้ (ติดต่อผู้ดูแลระบบ)</p>");
}

// ===== 5. ตรวจสอบสิทธิ์การลบ =====
$can_cancel = false;

if (in_array($role, ['admin', 'admin support'])) {
    $can_cancel = true;
} else {
    // เช็คว่าเป็นคนสร้างโครงการ หรือเป็นหนึ่งในสมาชิกหรือไม่
    if ($project['creator_id'] == $current_user_id) {
        $can_cancel = true;
    }
    // เพิ่มเติม: เช็คจากแผนกวิชา (สำหรับหัวหน้าแผนก/ครู)
    if ($role === 'employee' && $project['department'] === $user_session['department']) {
        $can_cancel = true;
    }
}

if (!$can_cancel) {
    die("<p style='color:red;'>คุณไม่มีสิทธิ์ยกเลิกโครงการนี้</p>");
}

// ===== 6. ดำเนินการลบโครงการ =====
try {
    $conn->beginTransaction();

    // ลบไฟล์ในโฟลเดอร์ (Optional: ถ้าต้องการลบไฟล์จริงออกจาก Disk)
    $stmtFile = $conn->prepare("SELECT file_path FROM project_files WHERE project_id = ?");
    $stmtFile->execute([$project['id']]);
    $files = $stmtFile->fetchAll();
    foreach ($files as $f) {
        $path = "../../uploads/projects/" . $f['file_path'];
        if (file_exists($path)) unlink($path);
    }

    // ลบข้อมูลในตารางที่เกี่ยวข้อง (ถ้าไม่ได้ตั้ง Cascade Delete ใน DB)
    $conn->prepare("DELETE FROM project_files WHERE project_id = ?")->execute([$project['id']]);
    $conn->prepare("DELETE FROM project_users WHERE project_id = ?")->execute([$project['id']]);
    
    // ลบโครงการหลัก
    $stmtDelete = $conn->prepare("DELETE FROM projects WHERE id = ?");
    $stmtDelete->execute([$project['id']]);

    $conn->commit();

    echo "<script>
        alert('ยกเลิกและลบข้อมูลโครงการเรียบร้อยแล้ว');
        window.location.href='../US/admin.php';
    </script>";
} catch (Exception $e) {
    $conn->rollBack();
    die("เกิดข้อผิดพลาดในการลบ: " . $e->getMessage());
}
exit;