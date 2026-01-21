<?php
ob_start();
require_once '../../DB/db.php';
include '../../Inc/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['user'])) {
    header("Location: ../../index.php");
    exit;
}

$user_id = $_SESSION['user']['user_id'];
$msg = "";

// 1. ดึงข้อมูลรูปภาพล่าสุด
$stmt = $conn->prepare("SELECT profile_img FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$curr_user = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. LOGIC การอัปโหลดรูปโปรไฟล์
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_img']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_name = "profile_" . $user_id . "_" . time() . "." . $ext;
            $path = "../../uploads/profile/";

            // สร้างโฟลเดอร์ถ้ายังไม่มี
            if (!file_exists($path)) mkdir($path, 0777, true);

            // ลบรูปเก่า (ถ้ามีและไม่ใช่ไฟล์ว่าง)
            if (!empty($curr_user['profile_img']) && file_exists($path . $curr_user['profile_img'])) {
                unlink($path . $curr_user['profile_img']);
            }

            if (move_uploaded_file($_FILES['profile_img']['tmp_name'], $path . $new_name)) {
                $conn->prepare("UPDATE users SET profile_img = ? WHERE user_id = ?")->execute([$new_name, $user_id]);
                
                // อัปเดต Session ทันทีเพื่อให้ Header เปลี่ยนรูปตาม
                $_SESSION['user']['profile_img'] = $new_name;
                
                header("Location: profile.php?msg=success");
                exit;
            }
        } else {
            $msg = "invalid_file";
        }
    }
}

// 3. LOGIC การลบรูปโปรไฟล์ (กลับไปใช้ค่าว่าง)
if (isset($_GET['delete_img'])) {
    $path = "../../uploads/profile/";
    if (!empty($curr_user['profile_img']) && file_exists($path . $curr_user['profile_img'])) {
        unlink($path . $curr_user['profile_img']);
    }
    $conn->prepare("UPDATE users SET profile_img = NULL WHERE user_id = ?")->execute([$user_id]);
    $_SESSION['user']['profile_img'] = null;
    header("Location: profile.php?msg=deleted");
    exit;
}

// กำหนดรูปภาพที่แสดง
$display_img = !empty($_SESSION['user']['profile_img']) 
               ? "/PJ_Recall/uploads/profile/" . $_SESSION['user']['profile_img'] 
               : "/PJ_Recall/assets/img/default-avatar.png";
?>

<style>
    :root { --p-red: #b40000; }
    .profile-card { border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    .img-preview { width: 180px; height: 180px; object-fit: cover; border: 5px solid #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .btn-upload { background-color: var(--p-red); color: white; border-radius: 50px; padding: 10px 25px; transition: 0.3s; cursor: pointer; display: inline-block; }
    .btn-upload:hover { background-color: #8a0000; color: white; transform: translateY(-2px); }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5 text-center">
            
            <h3 class="fw-bold mb-4">จัดการรูปโปรไฟล์</h3>

            <?php if(isset($_GET['msg'])): ?>
                <?php if($_GET['msg'] == 'success'): ?>
                    <div class="alert alert-success rounded-pill border-0 shadow-sm mb-4">อัปเดตรูปโปรไฟล์สำเร็จ!</div>
                <?php elseif($_GET['msg'] == 'deleted'): ?>
                    <div class="alert alert-warning rounded-pill border-0 shadow-sm mb-4">ลบรูปโปรไฟล์แล้ว</div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="card profile-card p-5 bg-white">
                <div class="mb-4">
                    <img src="<?= $display_img ?>?v=<?= time() ?>" class="rounded-circle img-preview mb-3">
                    <h5 class="fw-bold"><?= htmlspecialchars($_SESSION['user']['full_name']) ?></h5>
                    <span class="badge bg-light text-muted border px-3 rounded-pill"><?= strtoupper($_SESSION['user']['role']) ?></span>
                </div>

                <form action="" method="POST" enctype="multipart/form-data" id="uploadForm">
                    <label class="btn-upload mb-2 shadow-sm">
                        <i class="bi bi-cloud-arrow-up-fill me-2"></i> อัปโหลดรูปใหม่
                        <input type="file" name="profile_img" hidden onchange="this.form.submit()" accept="image/*">
                    </label>
                </form>

                <?php if(!empty($_SESSION['user']['profile_img'])): ?>
                    <a href="?delete_img=1" class="btn btn-link text-danger mt-2 text-decoration-none small" onclick="return confirm('คุณต้องการลบรูปโปรไฟล์นี้ใช่หรือไม่?')">
                        <i class="bi bi-trash3 me-1"></i> ลบรูปภาพปัจจุบัน
                    </a>
                <?php endif; ?>

                <hr class="my-4">
                
                <p class="text-muted small">แนะนำ: รูปภาพควรเป็นสี่เหลี่ยมจัตุรัสเพื่อให้แสดงผลได้สวยงามที่สุด (JPG, PNG, GIF)</p>
            </div>

            <div class="mt-4">
                <a href="javascript:history.back()" class="btn btn-outline-secondary btn-sm rounded-pill px-4">
                    <i class="bi bi-arrow-left me-1"></i> กลับไปหน้าก่อนหน้า
                </a>
            </div>

        </div>
    </div>
</div>

<?php include '../../Inc/footer.php'; ob_end_flush(); ?>