<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$user = $_SESSION['user'] ?? null;
$user_logged_in = !empty($user);

$full_name = "";
$display_role = "";
$target_file = "";
$actual_role = "";
$profile_img_path = ""; 

if($user_logged_in){
    $full_name = $user['full_name'] ?? '';
    $actual_role = $user['role'] ?? ''; 

    // --- จัดการรูปโปรไฟล์ ---
    if (!empty($user['profile_img'])) {
        $profile_img_path = "/PJ_Recall/uploads/profile/" . $user['profile_img'];
    } else {
        $profile_img_path = "/PJ_Recall/assets/img/default-avatar.png"; 
    }

    // --- ตรวจสอบเงื่อนไขบทบาท ---
    if ($actual_role === 'admin') {
        $display_role = 'ADMIN';
        $target_file  = 'admin.php';
    } 
    elseif ($actual_role === 'teacher') { 
        $display_role = 'TEACHER';
        $target_file  = 'teacher.php';
    } 
    else { 
        $display_role = 'STUDENT';
        $target_file  = 'student.php';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- favicon -->
    <link rel="icon" href="/PJ_Recall/assets/logo_no_bg.ico" type="image/x-icon">
    <style>
        :root { --p-red: #b40000; --d-red: #7a0000; --s-yellow: #ffc400; }
        * { font-family: 'Noto Sans Thai', sans-serif !important; }
        body { background-color: #fdfdfd; margin: 0; }

        .custom-navbar {
            background: linear-gradient(135deg, var(--p-red) 0%, var(--d-red) 100%);
            height: 100px; display: flex; align-items: center;
            border-bottom: 5px solid var(--s-yellow);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            position: sticky; top: 0; z-index: 1050;
        }
        .logo a { display: flex; align-items: center; gap: 12px; text-decoration: none; font-size: 1.5rem; }
        .logo img { height: 70px; filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.2)); }
        
        .user-profile-toggle {
            display: flex; align-items: center; gap: 12px; cursor: pointer;
            padding: 6px 15px; background: rgba(255,255,255,0.15);
            border-radius: 50px; transition: 0.3s; color: white;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .user-profile-toggle:hover { background: rgba(255,255,255,0.25); }

        .nav-avatar {
            width: 40px; height: 40px; object-fit: cover;
            border-radius: 50%; border: 2px solid var(--s-yellow); background-color: white;
        }

        .nav-dropdown {
            display: none; position: absolute; right: 0; top: 115%;
            background: white; min-width: 240px; border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2); border: 1px solid #eee;
            overflow: hidden; animation: fadeIn 0.2s ease-out;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .nav-dropdown a { display: flex; align-items: center; padding: 14px 20px; color: #444; text-decoration: none; transition: 0.2s; font-size: 0.95rem; }
        .nav-dropdown a:hover { background-color: #fff5f5; color: var(--p-red); }
        .nav-dropdown i { font-size: 1.1rem; }

        .btn-login-outline {
            color: white; text-decoration: none; border: 2px solid var(--s-yellow);
            padding: 8px 25px; border-radius: 50px; font-weight: 600; transition: 0.3s;
        }
        .btn-login-outline:hover { background: var(--s-yellow); color: var(--d-red); }
    </style>
</head>
<body>

<nav class="custom-navbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="logo">
            <a href="/PJ_Recall/dashboard/index.php">
                <span class="text-white fw-light">PROJECT</span>
                <img src="/PJ_Recall/assets/logo_no_bg.png" alt="Logo">
                <span style="color: var(--s-yellow);" class="fw-bold">RECALL</span>
            </a>
        </div>

        <div class="nav-menu">
            <?php if(!$user_logged_in): ?>
                <a href="/PJ_Recall/Dashboard/login.php" class="btn-login-outline">เข้าสู่ระบบ</a>
            <?php else: ?>
                <div class="position-relative">
                    <div class="user-profile-toggle" id="menuToggle">
                        <div class="text-end d-none d-md-block" style="line-height:1.1">
                            <small class="d-block" style="color: var(--s-yellow); font-size: 0.75rem; font-weight: bold;"><?= $display_role ?></small>
                            <span style="font-size: 0.9rem; font-weight: 600;"><?= htmlspecialchars($full_name) ?></span>
                        </div>
                        <img src="<?= $profile_img_path ?>" alt="Avatar" class="nav-avatar">
                    </div>

                    <div class="nav-dropdown" id="navDropdown">
                        <div class="px-4 py-3 bg-light border-bottom d-md-none">
                            <p class="mb-0 fw-bold text-dark"><?= htmlspecialchars($full_name) ?></p>
                            <small class="text-muted"><?= $display_role ?></small>
                        </div>
                        
                        <a href="/PJ_Recall/dashboard/index.php"><i class="bi bi-house-door me-3"></i> หน้าแรก</a>
                        
                        <a href="/PJ_Recall/Dashboard/US/<?= $target_file ?>"><i class="bi bi-layout-text-sidebar-reverse me-3"></i> แผงควบคุม</a>
                        
                        <?php if($actual_role === 'admin'): ?>
                            <a href="/PJ_Recall/dashboard/activity_log.php"><i class="bi bi-trash3 me-3"></i> ถังขยะ / บันทึกงาน</a>
                        <?php endif; ?>

                        <hr class="my-0" style="opacity: 0.1;">
                        <a href="/PJ_Recall/Dashboard/logout.php" class="text-danger"><i class="bi bi-box-arrow-left me-3"></i> ออกจากระบบ</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    const menuToggle = document.getElementById('menuToggle');
    const navDropdown = document.getElementById('navDropdown');
    
    if(menuToggle) {
        menuToggle.onclick = (e) => {
            e.stopPropagation();
            const isVisible = navDropdown.style.display === 'block';
            navDropdown.style.display = isVisible ? 'none' : 'block';
        };
    }

    document.onclick = (e) => { 
        if(navDropdown && !navDropdown.contains(e.target) && e.target !== menuToggle) {
            navDropdown.style.display = 'none';
        }
    };
</script>