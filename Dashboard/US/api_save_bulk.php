<?php
header('Content-Type: application/json');
require_once '../../DB/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// 1. ตรวจสอบสิทธิ์
$login_role = $_SESSION['user']['role'] ?? '';
if ($login_role !== 'admin' && $login_role !== 'teacher') {
    echo json_encode(['status' => 'error', 'message' => 'คุณไม่มีสิทธิ์เข้าถึง']);
    exit;
}

// 2. รับ JSON
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['users']) || !is_array($data['users'])) {
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ถูกต้อง']);
    exit;
}

$success_count = 0;
$error_count = 0;
$college = "วิทยาลัยเทคนิคสว่างแดนดิน";



try {
    $stmt = $conn->prepare("
        INSERT INTO users (
            full_name,
            student_id,
            id_card,
            birth_date,
            department,
            education_level,
            email,
            password,
            college,
            role
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($data['users'] as $user) {

        $full_name = trim($user['full_name'] ?? '');
        $u_key     = trim($user['u_key'] ?? '');
        $b_date    = $user['birth_date'] ?? '';
        $dept      = trim($user['department'] ?? '');
        $role      = $user['role'] ?? '';

        $education_raw   = $user['education_level'] ?? null;
        $excel_email = trim($user['email'] ?? '');

        if (!$full_name || !$b_date || !$dept || !$role) {
            $error_count++;
            continue;
        }

        /* ===== แก้หัวใจของปัญหา ===== */
        if (is_array($education_raw) && isset($education_raw['text'])) {
            // teacher / admin
            $email = trim($education_raw['text']);
            $education_level = ($role === 'admin') ? 'ผู้ดูแลระบบ' : 'อาจารย์';
        } else {
            // student
            $education_level = $education_raw ?: 'ไม่ระบุ';
            $email = $excel_email;
        }
        // 🔽 แปลงค่าย่อ → ค่าเต็ม (ก่อนบันทึก DB)
        if (in_array($education_level, ['ปวช', 'ปวช.'])) {
            $education_level = 'ประกาศนียบัตรวิชาชีพ';
        } elseif (in_array($education_level, ['ปวส', 'ปวส.'])) {
            $education_level = 'ประกาศนียบัตรวิชาชีพชั้นสูง';
        }


        // กำหนดค่า student_id / id_card / email
        if ($role === 'student') {
            $student_id = $u_key;
            $id_card = null;
            $email = strtolower($student_id) . "@swdtcmail.com";
        } else {
            $student_id = null;
            $id_card = $u_key;
            if (!$email) {
                $email = $id_card . "@swdtc.ac.th";
            }
        }

        // เช็ค email ซ้ำ
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->rowCount() > 0) {
            $error_count++;
            continue;
        }

        // password จากวันเกิด
        $d = explode('-', $b_date);
        if (count($d) !== 3) {
            $error_count++;
            continue;
        }
        $password_raw = $d[2] . $d[1] . $d[0];
        $hashed_password = password_hash($password_raw, PASSWORD_DEFAULT);
        // บันทึกลงฐานข้อมูล
        $ok = $stmt->execute([
            $full_name,
            $student_id,
            $id_card,
            $b_date,
            $dept,
            $education_level,
            $email,
            $hashed_password,
            $college,
            $role
        ]);
        // นับผลลัพธ์
        if ($ok) $success_count++;
        else $error_count++;
    }
    // ส่งผลลัพธ์
    echo json_encode([
        'status' => 'success',
        'message' => "นำเข้าสำเร็จ $success_count รายการ" .
            ($error_count ? " (ข้าม $error_count รายการ)" : "")
    ]);
// 3. จัดการข้อผิดพลาดฐานข้อมูล
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
}
