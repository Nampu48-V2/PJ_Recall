<?php
ob_start();
require_once '../../DB/db.php';
include '../../Inc/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// 1. ระบบตรวจสอบสิทธิ์ (เฉพาะ Admin)
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("<div class='container mt-5 text-center'><div class='alert alert-danger shadow-sm'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div></div>");
}

$user_id = $_GET['id'] ?? 0;
if(!$user_id){
    die("<div class='container mt-5 text-center'>ไม่พบรหัสผู้ใช้</div>");
}

// 2. การตั้งค่าตัวแปรพื้นฐาน
$departments = ["เทคโนโลยีสารสนเทศ","การบัญชี","คหกรรมศาสตร์","ช่างยนต์","ช่างไฟฟ้ากำลัง","ช่างโยธา","ช่างอิเล็กทรอนิกส์","ช่างเชื่อมโลหะ","ช่างกลโรงงาน","สามัญสัมพันธ์"];
$roles = ['student', 'teacher', 'admin'];
$error = $success = '';

// ดึงข้อมูลผู้ใช้ปัจจุบัน
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$user){
    die("<div class='container mt-5 text-center'>ไม่พบข้อมูลผู้ใช้ในระบบ</div>");
}

// 3. Logic การบันทึกการแก้ไข
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_name'])) {
    $full_name       = trim($_POST['full_name'] ?? '');
    $student_id      = trim($_POST['student_id'] ?? '');
    $id_card         = trim($_POST['id_card'] ?? '');
    $birth_date      = $_POST['birth_date'] ?? '';
    $department      = $_POST['department'] ?? '';
    $education_level = $_POST['education_level'] ?? '';
    $role            = $_POST['role'] ?? 'student';
    $college         = "วิทยาลัยเทคนิคสว่างแดนดิน";
    $email           = trim($_POST['email'] ?? '');

    if (!$full_name || !$birth_date || !$department || !$role) {
        $error = "กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน";
    }

    if (!$error) {
        if ($role === 'student') {
            if (!$student_id) { 
                $error = "นักศึกษาจำเป็นต้องระบุรหัสนักศึกษา"; 
            } else { 
                $email = strtolower($student_id) . '@swdtcmail.com'; 
                $id_card = null; 
            }
        } else {
            if (!$id_card || !$email) { 
                $error = "บุคลากร/Admin จำเป็นต้องระบุเลขบัตรประชาชนและ Email"; 
            }
            $student_id = null;
        }
    }

    if (!$error) {
        try {
            $update = $conn->prepare("
                UPDATE users SET 
                full_name=?, student_id=?, id_card=?, birth_date=?, 
                department=?, education_level=?, email=?, college=?, role=? 
                WHERE user_id=?
            ");
            $update->execute([
                $full_name, $student_id, $id_card, $birth_date, 
                $department, $education_level, $email, $college, $role, $user_id
            ]);
            $success = "บันทึกการแก้ไขข้อมูลเรียบร้อยแล้ว";
            
            // ดึงข้อมูลใหม่มาแสดงในฟอร์ม
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<style>
    :root { --p-red: #b40000; --s-yellow: #ffc400; }
    body { background-color: #f8f9fa; font-family: 'Sarabun', sans-serif; }
    .user-form-card {
        max-width: 850px; margin: 40px auto; background: #fff;
        border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        border-top: 8px solid var(--s-yellow); overflow: hidden;
    }
    .card-header-custom { background: white; padding: 25px; border-bottom: 1px solid #eee; text-align: center; }
    .card-header-custom h2 { color: var(--p-red); font-weight: 700; margin: 0; }
    .card-header-custom small { color: #888; }
    .card-body { padding: 35px; }
    .form-label { font-weight: 600; color: #444; margin-bottom: 8px; }
    .btn-submit { background: var(--p-red); color: white; border: none; padding: 12px 30px; border-radius: 10px; font-weight: 600; width: 100%; transition: 0.3s; }
    .btn-submit:hover { background: #8e0000; transform: translateY(-2px); }
    .btn-back { background: #6c757d; color: white; border: none; padding: 12px 30px; border-radius: 10px; font-weight: 600; width: 100%; text-decoration: none; display: inline-block; text-align: center; transition: 0.3s; }
    .btn-back:hover { background: #5a6268; color: white; }
</style>

<!-- หน้าแก้ไขข้อมูลผู้ใช้ -->
<div class="container pb-5">
    <div class="user-form-card shadow">
        <div class="card-header-custom">
            <h2><i class="bi bi-person-gear me-2"></i>แก้ไขข้อมูลสมาชิก</h2> 
            <small>รหัสผู้ใช้: #<?= $user['id_card'] ?? $user['student_id'] ?> | สร้างเมื่อ: <?= date('d/m/Y', strtotime($user['created_at'])) ?></small>
        </div>      

        <div class="card-body">
            <?php if($error): ?> <div class="alert alert-danger border-0 shadow-sm"><?=$error?></div> <?php endif; ?>
            <?php if($success): ?> <div class="alert alert-success border-0 shadow-sm"><?=$success?></div> <?php endif; ?>

            <form method="post">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">ชื่อ-นามสกุล</label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">ประเภทผู้ใช้ (Role)</label>
                        <select name="role" id="roleSelect" class="form-select border-primary" onchange="toggleFields()">
                            <?php foreach($roles as $r): ?>
                                <option value="<?=$r?>" <?=($user['role']===$r)?'selected':''?>><?= strtoupper($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6" id="student_id_box">
                        <label class="form-label text-primary">รหัสนักศึกษา</label>
                        <input type="text" name="student_id" id="student_input" class="form-control" value="<?= htmlspecialchars($user['student_id'] ?? '') ?>">
                    </div>

                    <div class="col-md-6 d-none" id="id_card_box">
                        <label class="form-label text-danger">เลขบัตรประชาชน</label>
                        <input type="text" name="id_card" id="id_card_input" class="form-control" maxlength="13" value="<?= htmlspecialchars($user['id_card'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">วันเดือนปีเกิด (ค.ศ.)</label>
                        <input type="date" name="birth_date" class="form-control" value="<?=$user['birth_date']?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">ระดับการศึกษา / ตำแหน่ง</label>
                        <select name="education_level" class="form-select">
                            <option value="ประกาศนียบัตรวิชาชีพ" <?=($user['education_level']==='ประกาศนียบัตรวิชาชีพ')?'selected':''?>>ปวช.</option>
                            <option value="ประกาศนียบัตรวิชาชีพชั้นสูง" <?=($user['education_level']==='ประกาศนียบัตรวิชาชีพชั้นสูง')?'selected':''?>>ปวส.</option>
                            <option value="อาจารย์" <?=($user['education_level']==='อาจารย์')?'selected':''?>>อาจารย์</option>
                            <option value="ผู้ดูแลระบบ" <?=($user['education_level']==='ผู้ดูแลระบบ')?'selected':''?>>ผู้ดูแลระบบ</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">แผนกวิชา</label>
                        <select name="department" class="form-select" required>
                            <?php foreach($departments as $d): ?>
                                <option value="<?=$d?>" <?=($user['department']===$d)?'selected':''?>><?=$d?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">วิทยาลัย</label>
                        <input type="text" name="college" class="form-control bg-light" value="<?=htmlspecialchars($user['college'])?>" readonly>
                    </div>

                    <div class="col-md-12" id="email_box">
                        <label class="form-label">อีเมลติดต่อ</label>
                        <input type="email" name="email" id="email_input" class="form-control" value="<?= htmlspecialchars($user['email']) ?>">
                        <small class="text-muted" id="emailNote">*ระบบจะอิงตามรหัสนักศึกษาให้อัตโนมัติ</small>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <a href="admin.php?tab=user" class="btn-back">ยกเลิกและกลับ</a>
                            </div>
                            <div class="col-md-6">
                                <button type="submit" class="btn-submit">บันทึกการแก้ไข</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleFields() {
        const role = document.getElementById('roleSelect').value;
        const studentBox = document.getElementById('student_id_box');
        const idCardBox = document.getElementById('id_card_box');
        const emailInput = document.getElementById('email_input');
        const emailNote = document.getElementById('emailNote');

        if (role === 'student') {
            studentBox.classList.remove('d-none');
            idCardBox.classList.add('d-none');
            emailInput.readOnly = true;
            emailInput.classList.add('bg-light');
            emailNote.classList.remove('d-none');
        } else {
            studentBox.classList.add('d-none');
            idCardBox.classList.remove('d-none');
            emailInput.readOnly = false;
            emailInput.classList.remove('bg-light');
            emailNote.classList.add('d-none');
        }
    }

    // เรียกทำงานทันทีที่โหลดหน้าเพื่อตั้งค่าเริ่มต้น
    document.addEventListener('DOMContentLoaded', toggleFields);
</script>

<?php 
include '../../Inc/footer.php'; 
ob_end_flush(); 
?>