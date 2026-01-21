<?php
require '../../DB/db.php';
session_start();

/* ===== 1. ตรวจสอบสิทธิ์ (admin เท่านั้น) ===== */
if (!isset($_SESSION['user'])) {
    die('unauthorized');
}

// แปลง role ตามเงื่อนไขของคุณ
$role = $_SESSION['user']['role'];
if ($role === 'employee') $role = 'teacher';
if ($role === 'user')     $role = 'student';

/* ===== 1. ตรวจสอบสิทธิ์ (admin หรือ ครูที่ปรึกษาหลัก) ===== */
$user_id = $_SESSION['user']['user_id'];
$canApprove = false;

if ($role === 'admin') {

    $canApprove = true;

} elseif ($role === 'teacher') {

    $stmt = $conn->prepare("
        SELECT 1
        FROM projects p
        INNER JOIN project_teacher_project ptp
            ON p.project_id = ptp.project_id
        WHERE p.project_code = ?
          AND ptp.advisor_main_id = ?
        LIMIT 1
    ");
    $stmt->execute([$project_code, $user_id]);

    if ($stmt->fetch()) {
        $canApprove = true;
    }
}

if (!$canApprove) {
    die('unauthorized');
}


/* ===== 2. ตรวจสอบค่าที่ส่งมา ===== */
$project_code = trim($_POST['project_code'] ?? '');
$action       = trim($_POST['action'] ?? '');

if (empty($project_code) || !in_array($action, ['approve', 'reject'])) {
    die('invalid request');
}

/* ===== 3. ประมวลผลสถานะ ===== */
$status = ($action === 'approve') ? 'approved' : 'rejected';
// ถ้าอนุมัติให้ลงเวลา NOW() ถ้าปฏิเสธให้เป็นค่าเดิมหรือ NULL (ในที่นี้คือถ้าไม่อนุมัติ ไม่ต้องอัปเดตเวลา approved_at)
$time_update = ($action === 'approve') ? ", approved_at = NOW()" : "";

try {
    // ใช้ $conn ตามที่ปรากฏในไฟล์ก่อนหน้านะครับ (ถ้าใน db.php เป็น $pdo ให้เปลี่ยนกลับ)
    $stmt = $conn->prepare("
        UPDATE projects
        SET status = ? $time_update
        WHERE project_code = ? AND status = 'pending'
    ");
    
    $stmt->execute([$status, $project_code]);

    // ตรวจสอบว่ามีการอัปเดตจริงไหม
    if ($stmt->rowCount() > 0) {
        $_SESSION['msg_success'] = "ดำเนินการเรียบร้อยแล้ว";
    } else {
        $_SESSION['msg_error'] = "ไม่สามารถดำเนินการได้ หรือโครงงานนี้ถูกจัดการไปแล้ว";
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

/* ===== 4. Redirect กลับไปหน้าจัดการ ===== */
header("Location: ../US/admin.php");
exit;
?>