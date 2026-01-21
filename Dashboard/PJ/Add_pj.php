<?php
ob_start();
require_once '../../DB/db.php';
include '../../inc/header.php';

if (session_status() === PHP_SESSION_NONE) session_start();

/* ===== 1. ตรวจสอบสิทธิ์การเข้าถึง ===== */
$user_session = $_SESSION['user'] ?? null;
$role = $user_session['role'] ?? '';
$creator_id = $user_session['user_id'] ?? null;
$user_fullname = $user_session['full_name'] ?? '';
$current_student_id = '';
$current_edu_level  = '';

if ($creator_id) {
    $stmt_sid = $conn->prepare("SELECT student_id, education_level FROM users WHERE user_id = ?");
    $stmt_sid->execute([$creator_id]);
    $userRow = $stmt_sid->fetch(PDO::FETCH_ASSOC);

    $current_student_id = $userRow['student_id'] ?? '';

    $current_edu_level = $userRow['education_level'] ?? '';

}


// --- เพิ่มส่วนนี้: กำหนดค่าเริ่มต้นตาม Role ---
$default_author_name = ($role === 'student') ? $user_fullname : ''; 
$default_advisor = in_array($role, ['teacher','admin']) ? $user_fullname : '';

if(!$user_session || !in_array($role, ['student', 'teacher', 'admin', 'user'])) {
    die("<div class='container mt-5 text-center'><h4 class='text-danger'>คุณไม่มีสิทธิ์เข้าถึงหน้านี้</h4></div>");
}

/* ===== ดึงรายชื่อครูทั้งหมด ===== */
$stmtTeacher = $conn->prepare("
    SELECT user_id, full_name 
    FROM users 
    WHERE role IN ('teacher','admin')
    ORDER BY full_name
");
$stmtTeacher->execute();
$teacherList = $stmtTeacher->fetchAll(PDO::FETCH_ASSOC);

/* ===== 2. ตัวแปรเริ่มต้น ===== */
$levelList = [
    'ประกาศนียบัตรวิชาชีพ',
    'ประกาศนียบัตรวิชาชีพชั้นสูง'
];
$departList = ["เทคโนโลยีสารสนเทศ", "การบัญชี", "คหกรรมศาสตร์", "ช่างยนต์", "ช่างไฟฟ้ากำลัง", "ช่างโยธา", "ช่างอิเล็กทรอนิกส์", "ช่างเชื่อมโลหะ", "ช่างกลโรงงาน", "สามัญสัมพันธ์"];
$typeList = ["สิ่งประดิษฐ์", "ซอฟต์แวร์/แอปพลิเคชัน", "งานวิจัย", "สื่อการเรียนการสอน", "เชิงธุรกิจ/บริการ"];

$initial_status = ($role === 'teacher' || $role === 'admin') ? 'approved' : 'pending';

// ===== map ชื่อครู -> user_id =====
$advisor_main_id = null;
$advisor_co_id   = null;

if (!empty($_POST['advisor_main'])) {
    $stmtA = $conn->prepare("SELECT user_id FROM users WHERE full_name = ? AND role IN ('teacher','admin')");
    $stmtA->execute([trim($_POST['advisor_main'])]);
    $advisor_main_id = $stmtA->fetchColumn();
}

if (!empty($_POST['advisor_co'])) {
    $stmtB = $conn->prepare("SELECT user_id FROM users WHERE full_name = ? AND role IN ('teacher','admin')");
    $stmtB->execute([trim($_POST['advisor_co'])]);
    $advisor_co_id = $stmtB->fetchColumn();
}

if ($role === 'teacher') {
    $advisor_main_id = $creator_id;
    $_POST['advisor_main'] = $user_fullname;
}

/* ===== 3. ประมวลผลการบันทึก ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // --- A. สร้าง project_code อัตโนมัติ ---
        $yearPrefix = (date('Y') + 543) % 100;
        $stmtCode = $conn->prepare("SELECT MAX(project_code) as max_code FROM projects WHERE project_code LIKE ?");
        $stmtCode->execute([$yearPrefix . '%']);
        $rowCode = $stmtCode->fetch();
        $max_code = $rowCode['max_code'];
        $project_code = $max_code ? $max_code + 1 : ($yearPrefix * 10000) + 1;

        // --- B. บันทึกลงตาราง projects ---
        $sql_pj = "INSERT INTO projects 
        (
        project_code, title_th, title_en, education_level, department, 
        creator_id, objective, scope, tools, working_principle, 
        highlight, benefit, duration, github_link, abstract, 
        status, academic_year, project_type, created_at
        ) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $conn->prepare($sql_pj);
        $stmt->execute([
        $project_code,
        trim($_POST['title_th']),
        trim($_POST['title_en']),
        $_POST['education_level'],
        $_POST['department'],
        $creator_id,
        trim($_POST['objective']),
        trim($_POST['scope']),
        trim($_POST['tools']),
        trim($_POST['working_principle']),
        trim($_POST['highlight']),
        trim($_POST['benefit']),
        trim($_POST['duration']),
        trim($_POST['github_link']),
        trim($_POST['abstract']),
        $initial_status,
        trim($_POST['academic_year']),
        $_POST['project_type']
        ]);

        $project_id = $conn->lastInsertId();
        
        // --- E. บันทึกครูที่ปรึกษาโครงงาน ---
        $stmtAdvisor = $conn->prepare("
            INSERT INTO project_teacher_project
            (project_id, advisor_main_id, advisor_main, advisor_co_id, advisor_co)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmtAdvisor->execute([
        $project_id,
        $advisor_main_id,
        trim($_POST['advisor_main']),
        $advisor_co_id ?: null,
        !empty($_POST['advisor_co']) ? trim($_POST['advisor_co']) : null
        ]);

        // --- C. บันทึกผู้จัดทำ ---
        $stmtUserInsert = $conn->prepare(
            "INSERT INTO project_users (project_id, user_name, student_id, education_level) 
            VALUES (?, ?, ?, ?)"
        );

        if (isset($_POST['authors'])) {
            foreach ($_POST['authors'] as $i => $name) {

                // ===== ล็อกชื่อ + รหัส สำหรับนักศึกษา =====
                if ($role === 'student' && $i === 0) {
                    $author_name = $user_fullname;
                    $student_id  = $current_student_id;
                    $education_level       = $_POST['education_level'];
                } else {
                    // ครู / admin หรือสมาชิกเพิ่มเติม
                    $author_name = trim($name);
                    $student_id  = trim($_POST['student_ids'][$i] ?? '');
                    $education_level       = $_POST['education_levels'][$i] ?? '';
                }

                if (!empty($author_name)) {
                    $stmtUserInsert->execute([
                        $project_id,
                        $author_name,
                        $student_id,
                        $education_level
                    ]);
                }
            }
        }

        // --- D. จัดการไฟล์ (รองรับหลายไฟล์ และห้าม .docx) ---
        if (!empty($_FILES['project_files']['name'][0])) {
            $uploadDir = "../../uploads/projects/";
            if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            foreach ($_FILES['project_files']['tmp_name'] as $key => $tmpName) {
                if ($_FILES['project_files']['error'][$key] == 0) {
                    $fileName = $_FILES['project_files']['name'][$key];
                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    
                    // เช็คไฟล์ที่อนุญาต (ไม่มี docx)
                    $allowed = ['pdf', 'zip', 'rar', 'jpg', 'png', 'jpeg'];
                    if (in_array($ext, $allowed)) {
                        $newFileName = uniqid('pj_') . "_" . time() . "." . $ext;
                        if (move_uploaded_file($tmpName, $uploadDir . $newFileName)) {
                            $stmtFile = $conn->prepare("INSERT INTO project_files (project_id, file_name, file_path) VALUES (?, ?, ?)");
                            $stmtFile->execute([$project_id, $fileName, $newFileName]);
                        }
                    }
                }
            }
        }

        $conn->commit();
        // --- เปลี่ยนจาก Redirect เป็นการตั้งค่าข้อความสำเร็จ ---
        $success_msg = "เพิ่มโครงงานสำเร็จเรียบร้อยแล้ว! รหัสโครงงานของคุณคือ: <strong>" . $project_code . "</strong>";
        
    } catch (Exception $e) {
        $conn->rollBack();
        $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เพิ่มโครงงาน - Project Recall</title>
    <style>
        .project-form { max-width: 950px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .form-label { font-weight: 600; color: #333; margin-top: 10px; }
        .author-block { background: #f9f9f9; padding: 15px; border-radius: 10px; margin-bottom: 10px; border-left: 5px solid #dc3545; position: relative; }
        .required { color: red; }
        hr { margin: 25px 0; opacity: 0.1; }
        .btn-save { background-color: #dc3545; border: none; padding: 12px 30px; }
        .btn-save:hover { background-color: #bb2d3b; }
    </style>
</head>
<body>

<div class="container">
    <div class="project-form">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0 text-dark fw-bold"><i class="bi bi-journal-plus text-danger"></i> เพิ่มโครงงานใหม่</h2>
            <a href="../index.php" class="btn btn-outline-secondary btn-sm shadow-sm">
                <i class="bi bi-arrow-left"></i> กลับหน้าหลัก
            </a>
        </div>

        <?php if(isset($success_msg)): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i> <?= $success_msg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm mb-4"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">ชื่อโครงงาน (ภาษาไทย) <span class="required">*</span></label>
                    <input type="text" name="title_th" class="form-control" placeholder="ชื่อภาษาไทย" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">ชื่อโครงงาน (English)</label>
                    <input type="text" name="title_en" class="form-control" placeholder="English Project Name">
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">ปีการศึกษา <span class="required">*</span></label>
                    <input type="text" name="academic_year" class="form-control" placeholder="เช่น 2568" maxlength="4" required oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">ประเภทโครงงาน</label>
                    <select name="project_type" class="form-select">
                        <?php foreach($typeList as $t): ?>
                            <option value="<?=$t?>"><?=$t?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">ระดับการศึกษา <span class="required">*</span></label>
                    <select name="education_level" class="form-select" required
                        <?= ($role === 'student') ? 'readonly disabled' : '' ?>>
                        
                        <option value="ประกาศนียบัตรวิชาชีพ"
                            <?= ($current_edu_level === 'ประกาศนียบัตรวิชาชีพ') ? 'selected' : '' ?>>
                            ปวช.
                        </option>

                        <option value="ประกาศนียบัตรวิชาชีพชั้นสูง"
                            <?= ($current_edu_level === 'ประกาศนียบัตรวิชาชีพชั้นสูง') ? 'selected' : '' ?>>
                            ปวส.
                        </option>
                    </select>

                    <?php if($role === 'student'): ?>
                        <input type="hidden" name="education_level" value="<?=$current_edu_level?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">แผนกวิชา <span class="required">*</span></label>
                    <select name="department" class="form-select" required>
                        <?php foreach($departList as $d): ?>
                            <option value="<?=$d?>"><?=$d?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <hr>
            <h5 class="mb-3 fw-bold text-danger">ข้อมูลผู้จัดทำ</h5>
            <div id="authors-container">
                <div class="author-block">
                    <div class="row g-2">
                        <div class="col-md-5">
                            <label class="small">ชื่อ-นามสกุล</label>
                            <input type="text" name="authors[]" class="form-control"
                                value="<?= htmlspecialchars($default_author_name) ?>"
                                placeholder="ชื่อ-นามสกุล"
                                required
                                <?= ($role === 'student') ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4">  
                            <label class="small">รหัสนักศึกษา</label>
                            <input type="text" name="student_ids[]" class="form-control"
                            value="<?= htmlspecialchars($current_student_id) ?>"
                            placeholder="รหัสนักศึกษา"
                            <?= ($role === 'student') ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-3">
                            <label class="small">ระดับ</label>
                            <select name="education_levels[]" class="form-select" <?= ($role === 'student') ? 'disabled' : '' ?>>
                                <?php foreach($levelList as $lv): ?>
                                    <option value="<?=$lv?>" <?= ($lv === $current_edu_level) ? 'selected' : '' ?>>
                                        <?= ($lv === 'ประกาศนียบัตรวิชาชีพ') ? 'ปวช.' : 'ปวส.' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if($role === 'student'): ?>
                                <input type="hidden" name="education_levels[]" value="<?=$current_edu_level?>">
                            <?php endif; ?>


                        </div>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-dark mb-3" onclick="addAuthor()">+ เพิ่มสมาชิก</button>

            <div class="row mt-2">
                <div class="col-md-6 mb-3">
                    <label class="form-label">
                        ครูที่ปรึกษาโครงงาน <span class="required">*</span>
                    </label>
                    <select name="advisor_main" class="form-select" required>
                        <option value="">-- เลือกครูที่ปรึกษา --</option>
                        <?php foreach ($teacherList as $t): ?>
                            <option value="<?= htmlspecialchars($t['full_name']) ?>"
                                <?= ($t['full_name'] === $default_advisor) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">
                        ครูที่ปรึกษาโครงงานร่วม
                    </label>
                    <select name="advisor_co" class="form-select">
                        <option value="">-- ไม่มี / ไม่เลือก --</option>
                        <?php foreach ($teacherList as $t): ?>
                            <option value="<?= htmlspecialchars($t['full_name']) ?>">
                                <?= htmlspecialchars($t['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>


            <hr>
            <div class="mb-3">
                <label class="form-label">บทคัดย่อ (Abstract)</label>
                <textarea name="abstract" class="form-control" rows="5" placeholder="พิมพ์เนื้อหาบทคัดย่อที่นี่..."></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">วัตถุประสงค์</label>
                    <textarea name="objective" class="form-control" rows="3"></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">ขอบเขตของโครงงาน</label>
                    <textarea name="scope" class="form-control" rows="3"></textarea>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">วัสดุ อุปกรณ์ / เครื่องมือ (Tools)</label>
                    <textarea name="tools" class="form-control" rows="3" placeholder="เช่น PHP, MySQL, Arduino"></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">จุดเด่นของโครงงาน (Highlight)</label>
                    <textarea name="highlight" class="form-control" rows="3"></textarea>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">วิธีดำเนินการ/หลักการทำงาน</label>
                    <textarea name="working_principle" class="form-control" rows="3"></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">ประโยชน์ที่ได้รับ</label>
                    <textarea name="benefit" class="form-control" rows="3"></textarea>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">ระยะเวลาดำเนินงาน</label>
                <input type="text" name="duration" class="form-control" placeholder="เช่น 20 ต.ค. 68 – 30 ม.ค. 69">
            </div>

            <hr>
            <div class="mb-4">
                <label class="form-label"><i class="bi bi-github"></i> ลิงก์ GitHub / แหล่งอ้างอิง</label>
                <input type="url" name="github_link" class="form-control" placeholder="https://github.com/username/project">
            </div>

            <div class="card bg-light border-0 rounded-3 mb-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-2">ไฟล์ประกอบโครงงาน <span class="required">*</span></h6>
                    <p class="text-muted small mb-3">อนุญาตไฟล์: .pdf, .zip, .rar และรูปภาพ (ห้ามไฟล์ .docx)</p>
                    <input type="file" name="project_files[]" class="form-control" accept=".pdf,.zip,.rar,.jpg,.png,.jpeg" multiple required>
                </div>
            </div>

            <div class="text-end pt-3">
                <a href="../index.php" class="btn btn-light border px-4 me-2">ยกเลิก</a>
                <button type="submit" class="btn btn-save text-white fw-bold shadow-sm">
                    <i class="bi bi-cloud-arrow-up-fill"></i> บันทึกและส่งโครงงาน
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function addAuthor() {
    const container = document.getElementById('authors-container');
    const div = document.createElement('div');
    div.className = 'author-block';
    div.innerHTML = `
        <div class="row g-2">
            <div class="col-md-5"><input type="text" name="authors[]" class="form-control" placeholder="ชื่อ-นามสกุล" required></div>
            <div class="col-md-4"><input type="text" name="student_ids[]" class="form-control" placeholder="รหัสนักศึกษา"></div>
            <div class="col-md-2">
                <select name="education_levels[]" class="form-select">
                    <option value="ประกาศนียบัตรวิชาชีพ">ปวช.</option>
                    <option value="ประกาศนียบัตรวิชาชีพชั้นสูง">ปวส.</option>
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-danger w-100" onclick="this.closest('.author-block').remove()"><i class="bi bi-trash"></i></button></div>
        </div>
    `;
    container.appendChild(div);
}
</script>

<?php 
include '../../inc/footer.php'; 
ob_end_flush();
?>
</body>
</html>