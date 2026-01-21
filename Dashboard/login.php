<?php
require_once '../DB/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$error = "";

// =======================
// ดึง email / password จาก cookie (ถ้ามี)
// =======================
$saved_email = $_COOKIE['remember_email'] ?? '';
$saved_pass  = $_COOKIE['remember_pass'] ?? '';

// =======================
// login ปกติ
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if ($email === '' || $password === '') {
        $error = "กรุณากรอก Email และรหัสผ่านให้ครบถ้วน";
    } else {
        $stmt = $conn->prepare("
            SELECT user_id, full_name, email, password, role, department, profile_img
            FROM users 
            WHERE email = ?
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            $_SESSION['user'] = [
                'user_id'    => $user['user_id'],
                'full_name'  => $user['full_name'],
                'email'      => $user['email'],
                'role'       => $user['role'],
                'department' => $user['department'],
                'profile_img'=> $user['profile_img'] ?? 'default.png'
            ];

            // =======================
            // จำ email + password ไว้ในฟอร์ม
            // =======================
            if ($remember) {
                setcookie('remember_email', $email, time() + (30 * 24 * 60 * 60), '/', '', false, true);
                setcookie('remember_pass',  $password, time() + (30 * 24 * 60 * 60), '/', '', false, true);
            } else {
                setcookie('remember_email', '', time() - 3600, '/');
                setcookie('remember_pass',  '', time() - 3600, '/');
            }

            header("Location: index.php");
            exit;
        } else {
            $error = "Email หรือรหัสผ่านไม่ถูกต้อง";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - Project Recall</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="icon" href="/PJ_Recall/assets/logo_no_bg.ico" type="image/x-icon">
    <style>
        :root {
            --p-red: #b40000;
            --d-red: #7a0000;
            --s-yellow: #ffc400;
        }

        * {
            box-sizing: border-box;
            font-family: 'Noto Sans Thai', sans-serif !important;
        }

        body {
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            /* พื้นหลังไล่เฉดสีแดง */
            background: linear-gradient(135deg, var(--p-red) 0%, var(--d-red) 100%);
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }

        .login-form {
            background: #ffffff;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            gap: 15px;
            /* เส้นสีเหลืองด้านบน */
            border-top: 8px solid var(--s-yellow);
        }

        .login-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .login-header h2 {
            margin: 0;
            color: var(--d-red);
            font-weight: 700;
            font-size: 1.8rem;
        }

        .login-header p {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }

        .input-box {
            position: relative;
        }

        .input-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
        }

        .login-form input[type="email"],
        .login-form input[type="password"] {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border: 2px solid #eee;
            border-radius: 10px;
            font-size: 1rem;
            transition: 0.3s;
        }

        .login-form input:focus {
            outline: none;
            border-color: var(--p-red);
            box-shadow: 0 0 8px rgba(180, 0, 0, 0.1);
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            color: #555;
            cursor: pointer;
            user-select: none;
        }

        .login-form button {
            margin-top: 10px;
            padding: 14px;
            background: var(--p-red);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 10px rgba(180, 0, 0, 0.3);
        }

        .login-form button:hover {
            background: #e60000;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(180, 0, 0, 0.4);
        }

        .error-msg {
            background: #fff0f0;
            color: #d8000c;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            font-size: 0.9rem;
            border: 1px solid #ffbaba;
            font-weight: 600;
        }

        .back-home {
            text-align: center;
            margin-top: 20px;
        }

        .back-home a {
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            opacity: 0.8;
            transition: 0.3s;
        }

        .back-home a:hover {
            opacity: 1;
            color: var(--s-yellow);
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-form">
        <div class="login-header">
            <h2>ยินดีต้อนรับ</h2>
            <p>กรุณาเข้าสู่ระบบเพื่อใช้งาน</p>
        </div>

        <?php if($error): ?>
            <div class="error-msg">
                <i class="bi bi-exclamation-circle me-1"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email</label>
                <div class="input-box">
                    <i class="bi bi-envelope"></i>
                    <input type="email" name="email" 
                           placeholder="yourname@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? $saved_email) ?>" 
                           required>
                </div>
            </div>

            <div class="form-group" style="margin-top: 15px;">
                <label>รหัสผ่าน</label>
                <div class="input-box">
                    <i class="bi bi-lock"></i>
                    <input type="password" name="password" 
                           placeholder="••••••••"
                           value="<?= htmlspecialchars($saved_pass) ?>" 
                           required>
                </div>
            </div>

            <label class="remember-me" style="margin-top: 15px;">
                <input type="checkbox" name="remember" id="remember" 
                    <?= ($saved_email && $saved_pass) ? 'checked' : '' ?>>
                จำฉันไว้ในระบบ
            </label>

            <button type="submit">เข้าสู่ระบบ</button>
        </form>
    </div>

    <div class="back-home">
        <a href="index.php"><i class="bi bi-arrow-left"></i> กลับสู่หน้าหลัก</a>
    </div>
</div>

</body>
</html>