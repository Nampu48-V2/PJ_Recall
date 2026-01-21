<?php
// register.php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/db.php';

$flash = getFlash();

if (isPost()) {
    $fullname = trim(post('fullname', ''));
    $studentId = trim(post('student_id', ''));
    $email = trim(post('email', ''));
    $password = post('password', '');
    $confirm = post('confirm', '');
    $gender = post('gender', null);

    // validate required
    if ($fullname === '' || $studentId === '' || $email === '' || $password === '' || $confirm === '') {
        setFlash('error', 'กรุณากรอกข้อมูลให้ครบ');
        redirect('register.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setFlash('error', 'รูปแบบอีเมลไม่ถูกต้อง');
        redirect('register.php');
    }

    if ($password !== $confirm) {
        setFlash('error', 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน');
        redirect('register.php');
    }

    $pdo = db();

    // check existing email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        setFlash('error', 'อีเมลนี้ถูกใช้แล้ว');
        redirect('register.php');
    }

    // check existing student_id
    $stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ?");
    $stmt->execute([$studentId]);
    if ($stmt->fetch()) {
        setFlash('error', 'รหัสนักศึกษานี้ถูกใช้แล้ว');
        redirect('register.php');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    // default role = student
    $roleId = 3;

    $stmt = $pdo->prepare("
        INSERT INTO users (fullname, student_id, email, password, gender, role_id) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$fullname, $studentId, $email, $hash, $gender, $roleId]);

    setFlash('success', 'สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ');
    redirect('login.php');
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register - Project Recall</title>
  <link rel="stylesheet" href="<?= e(url('css/register.css')) ?>">
</head>
<body>
<div class="wrap">
  <div class="hero" aria-hidden="true">
    <img src="<?= e(url(config('images.logo_path'))) ?>" alt="Project Recall">
  </div>
  <div class="panel">
    <div class="card" role="region" aria-label="Register form">
      <h1>ลงทะเบียน</h1>
      <p class="lead">สร้างบัญชีผู้ใช้ใหม่เพื่อเข้าใช้งาน</p>

      <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>">
          <?= e($flash['message']) ?>
      </div>
      <?php endif; ?>

<form method="post" action="<?= e(url('register.php')) ?>" id="regForm" novalidate>

    <!-- STEP 1 -->
    <div id="step1">

        <div class="field">
          <label for="fullname">ชื่อ - นามสกุล</label>
          <input id="fullname" name="fullname" type="text" required placeholder="กรอกชื่อเต็มของคุณ">
        </div>

        <div class="field">
          <label for="student_id">รหัสนักศึกษา</label>
          <input id="student_id" name="student_id" type="text" required placeholder="รหัสนักศึกษา">
        </div>

        <div class="field">
          <label for="email">อีเมล</label>
          <input id="email" name="email" type="email" required placeholder="you@example.com">
        </div>

        <div class="field">
          <label for="gender">เพศ</label>
          <select id="gender" name="gender" required>
            <option value="">-- เลือกเพศ --</option>
            <option value="male">ชาย</option>
            <option value="female">หญิง</option>
          </select>
        </div>

        <button type="button" id="nextBtn" class="btn-primary">ถัดไป</button>
    </div>


    <!-- STEP 2 -->
    <div id="step2" style="display:none;">

        <div class="field">
          <label for="password">รหัสผ่าน</label>
          <input id="password" name="password" type="password" required placeholder="รหัสผ่าน">
        </div>

        <div class="field">
          <label for="confirm">ยืนยันรหัสผ่าน</label>
          <input id="confirm" name="confirm" type="password" required placeholder="ยืนยันรหัสผ่าน">
        </div>

        <button type="submit" class="btn-primary">สมัครสมาชิก</button>
    </div>

</form>
      <div class="link-small">
        <a href="<?= e(url('login.php')) ?>">กลับไปหน้าเข้าสู่ระบบ</a>
      </div>
    </div>
  </div>
</div>
<script>
document.getElementById("nextBtn").addEventListener("click", function () {

    const fullname = document.getElementById("fullname").value.trim();
    const student_id = document.getElementById("student_id").value.trim();
    const email = document.getElementById("email").value.trim();
    const gender = document.getElementById("gender").value;

    if (!fullname || !student_id || !email || !gender) {
        alert("กรุณากรอกข้อมูลให้ครบถ้วน");
        return;
    }

    // ซ่อน Step1 → แสดง Step2
    document.getElementById("step1").style.display = "none";
    document.getElementById("step2").style.display = "block";
});
</script>

</body>
</html>
