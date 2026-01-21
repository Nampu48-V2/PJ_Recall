<!-- หน้าปฏิเสธโครงงาน -->

<?php
require '../../DB/db.php'; // ปรับ Path ให้ตรงกับโครงสร้าง

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== 1. ตรวจสอบสิทธิ์ (Admin และผู้ช่วยเท่านั้น) =====
$user = $_SESSION['user'] ?? null;
// ปรับเงื่อนไขให้ครอบคลุม role ที่คุณมีในระบบ
if (!$user || !in_array($user['role'], ['admin', 'adminsupport'])) {
    die("<script>alert('คุณไม่มีสิทธิ์เข้าถึงส่วนนี้'); window.location.href='../US/admin.php';</script>");
}

// ===== 2. ตรวจสอบค่าที่ส่งมา (รองรับทั้ง GET และ POST เพื่อความยืดหยุ่น) =====
$project_id = isset($_REQUEST['project_id']) ? intval($_REQUEST['project_id']) : 0;

if ($project_id <= 0) {
    echo "<script>alert('ไม่พบรหัสโครงงานที่ถูกต้อง'); window.location.href='../US/admin.php';</script>";
    exit;
}

try {
    // ===== 3. ดึงข้อมูลโครงการเก็บไว้ก่อน (เพื่อทำ Log) =====
    $stmt = $conn->prepare("SELECT * FROM projects WHERE project_id = :pid");
    $stmt->execute([':pid' => $project_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        throw new Exception("ไม่พบข้อมูลโครงงานในระบบ");
    }

    // เริ่ม Transaction เพื่อความปลอดภัยของข้อมูล
    $conn->beginTransaction();

    // ===== 4. อัปเดตสถานะเป็น rejected =====
    $update = $conn->prepare("UPDATE projects SET status = 'rejected' WHERE project_id = :pid");
    $update->execute([':pid' => $project_id]);

    // ===== 5. บันทึก activity_log (เก็บข้อมูลเดิมไว้ในกรณีต้องการกู้คืน) =====
    $logStmt = $conn->prepare("
        INSERT INTO activity_log (item_type, item_id, item_data, deleted_by, deleted_at)
        VALUES (:item_type, :item_id, :item_data, :deleted_by, NOW())
    ");
    
    $logStmt->execute([
        ':item_type' => 'project_rejected',
        ':item_id'   => $project['project_id'],
        ':item_data' => json_encode($project, JSON_UNESCAPED_UNICODE), // รองรับภาษาไทยใน JSON
        ':deleted_by' => $user['full_name'] ?? ($user['username'] ?? 'System Admin')
    ]);

    // ยืนยันการทำงานทั้งหมด
    $conn->commit();

    echo "<script>alert('ปฏิเสธโครงงาน " . addslashes($project['title_th']) . " เรียบร้อยแล้ว'); window.location.href='../US/admin.php?tab=project';</script>";

} catch (Exception $e) {
    // หากเกิดข้อผิดพลาด ให้ยกเลิกสิ่งที่ทำค้างไว้
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo "<script>alert('เกิดข้อผิดพลาด: " . addslashes($e->getMessage()) . "'); window.location.href='../US/admin.php?tab=project';</script>";
}
?>