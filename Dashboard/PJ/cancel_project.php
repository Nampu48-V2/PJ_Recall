<?php
require_once '../../DB/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// ตรวจสอบ Login และสิทธิ์
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    die("Unauthorized access");
}

if (isset($_GET['id'])) {
    $pj_id = (int)$_GET['id'];
    $user_id = $_SESSION['user']['user_id'];

    // 1. ตรวจสอบว่าเป็นเจ้าของโครงงาน และสถานะต้องไม่ใช่ approved
    $stmt = $conn->prepare("SELECT status FROM projects WHERE project_id = ? AND creator_id = ?");
    $stmt->execute([$pj_id, $user_id]);
    $project = $stmt->fetch();

    if ($project) {
        if ($project['status'] !== 'approved') {
            // 2. ดำเนินการลบข้อมูล (รวมถึงข้อมูลสมาชิกที่เกี่ยวข้องถ้ามี ON DELETE CASCADE)
            $del = $conn->prepare("DELETE FROM projects WHERE project_id = ?");
            $del->execute([$pj_id]);

            header("Location: student.php?msg=success_deleted");
        } else {
            die("ไม่สามารถลบโครงงานที่อนุมัติแล้วได้");
        }
    } else {
        die("ไม่พบข้อมูลโครงงาน หรือคุณไม่มีสิทธิ์ลบ");
    }
} else {
    header("Location: student.php");
}
exit;