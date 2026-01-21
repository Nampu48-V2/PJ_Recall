<?php
// login.php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/db.php';

$flash = getFlash();

if (isPost()) {
    $email = trim(post('email', ''));
    $password = post('password', '');

    if ($email === '' || $password === '') {
        setFlash('error', 'กรุณากรอกอีเมลและรหัสผ่าน');
        redirect('login.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setFlash('error', 'รูปแบบอีเมลไม่ถูกต้อง');
        redirect('login.php');
    }

    $pdo = db();
    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        setFlash('error', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
        redirect('login.php');
    }

    // success: set session user
    $_SESSION['user'] = [
        'id' => $user['id'],
        'fullname' => $user['fullname'],
        'email' => $user['email'],
        'role' => $user['role_name']
    ];

    redirect('home.php');
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Project Recall</title>
  <link rel="stylesheet" href="<?= e(url('css/login.css')) ?>">
</head>
<body>
  <div class="wrap">
    <div class="hero" aria-hidden="true">
      <img src="<?= e(url(config('images.logo_path'))) ?>" alt="Project Recall">
    </div>
    <div class="panel">
      <div class="card" role="region" aria-label="Login form">
        <h1>เข้าสู่ระบบ</h1>
        <p class="lead">โปรดกรอกข้อมูลเพื่อเข้าสู่ระบบ</p>
        <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('login.php')) ?>" novalidate>
          <div class="field">
            <label for="email">อีเมล</label>
            <input id="email" name="email" type="email" required placeholder="you@example.com">
          </div>
          <div class="field">
            <label for="password">รหัสผ่าน</label>
            <input id="password" name="password" type="password" required placeholder="รหัสผ่านของคุณ">
          </div>
          <div class="row">
            <label class="checkbox"><input type="checkbox" name="remember"> จดจำฉัน</label>
            <a href="<?= e(url('forget.php')) ?>" style="color:#666;text-decoration:none">ลืมรหัสผ่าน?</a>
          </div>
          <button type="submit" class="btn-primary">เข้าสู่ระบบ</button>
        </form>
        <div class="link-small"><a href="<?= e(url('register.php')) ?>">ลงทะเบียน</a></div>
      </div>
    </div>
  </div>
</body>
</html>
