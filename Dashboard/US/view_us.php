<?php
ob_start();
require_once '../../DB/db.php';
include '../../Inc/header.php'; 

if (session_status() === PHP_SESSION_NONE) session_start();

// ตรวจสอบสิทธิ์ (เฉพาะ Admin หรือ Teacher ที่ดูได้)
if(!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'teacher'])) {
    die("<div class='container mt-5 text-center'><div class='alert alert-danger shadow-sm'><h4>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div></div>");
}

$user_id = $_GET['id'] ?? 0;
if(!$user_id){
    die("<div class='container mt-5 text-center'>ไม่พบรหัสผู้ใช้</div>");
}

// ดึงข้อมูลผู้ใช้
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$user){
    die("<div class='container mt-5 text-center'>ไม่พบข้อมูลผู้ใช้ในระบบ</div>");
}

// กำหนดรูปโปรไฟล์
$profile_img = !empty($user['profile_img']) 
             ? "/PJ_Recall/uploads/profile/" . $user['profile_img'] 
             : "/PJ_Recall/assets/img/default-avatar.png";
?>

<style>
    :root { --p-red: #b40000; --d-red: #7a0000; }
    body { background-color: #f8f9fa; font-family: 'Noto Sans Thai', sans-serif; }
    
    .view-card { 
        border: none; 
        border-radius: 20px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.08); 
        background: #fff;
        overflow: hidden;
    }
    
    .view-header {
        background: linear-gradient(135deg, var(--p-red), var(--d-red));
        padding: 40px 20px;
        text-align: center;
        color: white;
    }

    .user-avatar {
        width: 130px;
        height: 130px;
        object-fit: cover;
        border: 5px solid rgba(255,255,255,0.3);
        border-radius: 50%;
        margin-bottom: 15px;
    }

    .info-label {
        color: #6c757d;
        font-size: 0.85rem;
        margin-bottom: 2px;
        font-weight: 500;
    }

    .info-value {
        color: #212529;
        font-weight: 600;
        margin-bottom: 15px;
        font-size: 1.05rem;
        border-bottom: 1px solid #f1f1f1;
        padding-bottom: 5px;
    }

    .btn-custom {
        border-radius: 10px;
        padding: 10px 25px;
        font-weight: 600;
        transition: 0.3s;
    }

    .btn-edit {
        background-color: var(--p-red);
        color: white;
        border: none;
    }

    .btn-edit:hover {
        background-color: var(--d-red);
        color: white;
        transform: translateY(-2px);
    }

    .btn-back {
        background-color: #f8f9fa;
        color: #6c757d;
        border: 1px solid #ddd;
    }

    .btn-back:hover {
        background-color: #eee;
        color: #333;
    }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="view-card">
                <div class="view-header">
                    <img src="<?= $profile_img ?>" class="user-avatar shadow">
                    <h3 class="fw-bold mb-1"><?= htmlspecialchars($user['full_name']) ?></h3>
                    <span class="badge rounded-pill bg-white text-danger px-3"><?= strtoupper($user['role']) ?></span>
                </div>

                <div class="card-body p-4 p-md-5">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-label">รหัสนักศึกษา / เลขบัตรประชาชน</div>
                            <div class="info-value"><?= htmlspecialchars($user['student_id'] ?: $user['id_card'] ?: '-') ?></div>

                            <div class="info-label">วันเดือนปีเกิด</div>
                            <div class="info-value"><?= htmlspecialchars($user['birth_date'] ?: '-') ?></div>

                            <div class="info-label">ระดับการศึกษา</div>
                            <div class="info-value"><?= htmlspecialchars($user['education_level'] ?: '-') ?></div>
                            
                            <div class="info-label">Email</div>
                            <div class="info-value text-primary"><?= htmlspecialchars($user['email'] ?: '-') ?></div>
                        </div>

                        <div class="col-md-6">
                            <div class="info-label">แผนกวิชา</div>
                            <div class="info-value"><?= htmlspecialchars($user['department'] ?: '-') ?></div>

                            <div class="info-label">วิทยาลัย</div>
                            <div class="info-value"><?= htmlspecialchars($user['college'] ?: '-') ?></div>

                            <div class="info-label">สถานะบัญชี</div>
                            <div class="info-value">
                                <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> ปกติ</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 justify-content-center mt-4">
                        <a href="admin.php" class="btn btn-back btn-custom">
                            <i class="bi bi-arrow-left me-2"></i> กลับหน้าหลัก
                        </a>
                        <a href="edit_us.php?id=<?= $user['user_id'] ?>" class="btn btn-edit btn-custom shadow-sm">
                            <i class="bi bi-pencil-square me-2"></i> แก้ไขข้อมูลผู้ใช้
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../Inc/footer.php'; ob_end_flush(); ?>