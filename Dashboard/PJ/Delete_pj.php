<?php
require '../../DB/db.php';
session_start();

/* ===== 1. ตรวจสอบสิทธิ์ (Admin เท่านั้น) ===== */
if (
    !isset($_SESSION['user']) || 
    !in_array($_SESSION['user']['role'], ['admin', 'adminsupport'])
) {
    die("<p style='color:red;'>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</p>");
}

/* ===== 2. ตรวจสอบ project_code ===== */
$project_code = $_GET['code'] ?? '';
if (empty($project_code)) {
    die("<p style='color:red;'>ไม่พบรหัสโครงงาน</p>");
}

try {
    $conn->beginTransaction(); // ใช้ Transaction เพื่อความปลอดภัยของข้อมูล

    /* ===== 3. ดึงข้อมูลโครงงาน (เพื่อนำไปทำ Log) ===== */
    $stmt = $conn->prepare("SELECT * FROM projects WHERE project_code = ?");
    $stmt->execute([$project_code]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        throw new Exception('ไม่พบโครงงานในระบบ');
    }

    $project_id = $project['id']; // ใช้ ID สำหรับลบตารางลูก

    /* ===== 4. บันทึก activity log ===== */
    $logStmt = $conn->prepare("
        INSERT INTO activity_log 
        (item_type, item_id, item_data, deleted_by, deleted_at) 
        VALUES ('project', ?, ?, ?, NOW())
    ");

    $logData = [
        'project_code'  => $project['project_code'],
        'title_th'      => $project['title_th'],
        'academic_year' => $project['academic_year'] ?? 'N/A', // เพิ่มข้อมูลปีการศึกษา
        'project_type'  => $project['project_type'] ?? 'N/A'   // เพิ่มข้อมูลประเภท
    ];

    $logStmt->execute([
        $project['project_code'],
        json_encode($logData, JSON_UNESCAPED_UNICODE),
        $_SESSION['user']['full_name']
    ]);

    /* ===== 5. ลบข้อมูลในตารางที่เกี่ยวข้อง ===== */
    // ลบรายชื่อสมาชิก
    $delUsers = $conn->prepare("DELETE FROM project_users WHERE project_id = ?");
    $delUsers->execute([$project_id]);

    // ลบข้อมูลไฟล์ (และอาจจะลบไฟล์จริงในเครื่องถ้าต้องการ)
    $delFiles = $conn->prepare("DELETE FROM project_files WHERE project_id = ?");
    $delFiles->execute([$project_id]);

    /* ===== 6. ลบโครงงานหลัก ===== */
    $delProject = $conn->prepare("DELETE FROM projects WHERE project_code = ?");
    $delProject->execute([$project_code]);

    $conn->commit();
    echo "<script>alert('ลบโครงการและข้อมูลที่เกี่ยวข้องเรียบร้อยแล้ว'); location.href='../US/admin.php';</script>";

} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    $msg = $e->getMessage();
    echo "<script>alert('เกิดข้อผิดพลาด: $msg'); location.href='../US/admin.php';</script>";
}