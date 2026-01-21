<?php
require '../../DB/db.php';
include '../../inc/auth.php'; // ตรวจสอบ Login
if (session_status() === PHP_SESSION_NONE) session_start();

// ตรวจสอบสิทธิ์ (เฉพาะ Admin)
if ($_SESSION['user']['role'] !== 'admin') {
    die("คุณไม่มีสิทธิ์ลบไฟล์นี้");
}

if (isset($_GET['file_id']) && isset($_GET['project_id'])) {
    $file_id = (int)$_GET['file_id'];
    $project_id = (int)$_GET['project_id'];

    // 1. ดึงข้อมูลไฟล์ทั้งหมดก่อนลบ เพื่อเก็บลง Log (ต้องเก็บ project_id ไว้ด้วย)
    $stmt = $conn->prepare("SELECT * FROM project_files WHERE file_id = :fid");
    $stmt->execute([':fid' => $file_id]);
    $fileData = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fileData) {
        try {
            $conn->beginTransaction();

            // 2. บันทึกลง activity_log ก่อนลบจากตารางหลัก
            // เก็บข้อมูลทั้งหมดเป็น JSON รวมถึง project_id เพื่อให้หน้า Activity Log ดึงข้อมูลโครงงานขึ้นมาโชว์ได้
            $logStmt = $conn->prepare("INSERT INTO activity_log (item_type, item_id, item_data, deleted_by, deleted_at) VALUES (?, ?, ?, ?, NOW())");
            
            $logStmt->execute([
                'file', 
                $file_id, 
                json_encode($fileData, JSON_UNESCAPED_UNICODE), // เก็บข้อมูลไฟล์ทั้งหมดเป็น JSON
                $_SESSION['user']['full_name'] ?? $_SESSION['user']['email'] // ชื่อผู้ลบ
            ]);

            // 3. ลบข้อมูลใน Database (ตารางหลัก)
            // หมายเหตุ: ในระบบกู้คืน เราจะไม่ unlink ไฟล์จริงออก จนกว่าจะสั่งล้างถังขยะถาวร 
            // หรือหากต้องการประหยัดพื้นที่ให้ย้ายไฟล์ไปไว้ในโฟลเดอร์ temp แทน
            $del = $conn->prepare("DELETE FROM project_files WHERE file_id = :fid");
            $del->execute([':fid' => $file_id]);

            $conn->commit();

            // 4. กลับไปยังหน้าแก้ไขโครงการเดิม
            header("Location: edit_pj.php?id=" . $project_id . "&status=deleted");
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            die("เกิดข้อผิดพลาดในการลบ: " . $e->getMessage());
        }
    } else {
        echo "ไม่พบข้อมูลไฟล์ในระบบ";
    }
} else {
    echo "พารามิเตอร์ไม่ครบถ้วน";
}