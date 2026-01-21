<?php
ob_start();
require_once '../../DB/db.php';
include '../../inc/header.php'; 

/* ===== ดึงรายชื่อครูทั้งหมด (teacher + admin) ===== */
$stmtTeacher = $conn->prepare("
    SELECT user_id, full_name
    FROM users
    WHERE role IN ('teacher','admin')
    ORDER BY full_name
");
$stmtTeacher->execute();
$teacherList = $stmtTeacher->fetchAll(PDO::FETCH_ASSOC);

// --- ตรวจสอบการล็อกอิน ---
if (!isset($_SESSION['user'])) {
    header("Location: ../../login.php");
    exit;
}

// ดึงข้อมูลผู้ใช้ปัจจุบัน
$user_id = $_SESSION['user']['user_id'];
$role    = $_SESSION['user']['role'];
$fullname = $_SESSION['user']['full_name'] ?? '';


if (session_status() === PHP_SESSION_NONE) session_start();

$project_id = intval($_GET['id'] ?? 0);

// --- 1. ดึงข้อมูลโครงงาน ---
$stmt = $conn->prepare("
    SELECT 
        p.*,
        ptp.advisor_main,
        ptp.advisor_co,
        ptp.advisor_main_id,
        ptp.advisor_co_id
    FROM projects p
    LEFT JOIN project_teacher_project ptp
        ON p.project_id = ptp.project_id
    WHERE p.project_id = ?
");
$stmt->execute([$project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$project) {
    die("<div class='container mt-5 text-center'><h4>ไม่พบข้อมูลโครงงาน</h4></div>");
}

// ===== ดึงข้อมูลครูที่ปรึกษาจาก project_teacher_project =====
$stmtAdv = $conn->prepare("
    SELECT advisor_main_id, advisor_co_id
    FROM project_teacher_project
    WHERE project_id = ?
");
$stmtAdv->execute([$project_id]);
$advisorRow = $stmtAdv->fetch(PDO::FETCH_ASSOC);

$advisor_main_id = $advisorRow['advisor_main_id'] ?? null;

// --- 2. ตรวจสิทธิ์ ---
$student_id = $_SESSION['user']['user_id'];
$role    = $_SESSION['user']['role'];

// ===== ตรวจสิทธิ์การแก้ไข =====
$is_admin   = ($role === 'admin');
$is_student = ($role === 'student' && $project['creator_id'] == $user_id);
$is_teacher_advisor = (
    $role === 'teacher' &&
    $project['advisor_main_id'] == $user_id
);


if (!$is_admin && !$is_student && !$is_teacher_advisor) {
    die("<div class='container mt-5 text-center'>
            <div class='alert alert-danger'>
                คุณไม่มีสิทธิ์แก้ไขโครงงานนี้
            </div>
         </div>");
}


/*
ล็อกโครงงานที่ approved:
- student ห้ามแก้
- admin ยังแก้ได้
*/
if ($project['status'] === 'approved' && $role === 'student') {
    die("<div class='container mt-5 text-center'>
            <div class='alert alert-warning'>
                โครงงานนี้ได้รับการอนุมัติแล้ว ไม่สามารถแก้ไขได้
            </div>
         </div>");
}




// --- 2. ดึงข้อมูลสมาชิก ---
$stmtUsers = $conn->prepare("SELECT * FROM project_users WHERE project_id = ?");
$stmtUsers->execute([$project_id]);
$authors_data = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

// --- 3. ดึงข้อมูลไฟล์เดิม ---
$stmtFiles = $conn->prepare("SELECT * FROM project_files WHERE project_id = ?");
$stmtFiles->execute([$project_id]);
$files = $stmtFiles->fetchAll(PDO::FETCH_ASSOC);

/* ===== ตัวแปรเริ่มต้น ===== */
$levelList = [
    'ประกาศนียบัตรวิชาชีพ',
    'ประกาศนียบัตรวิชาชีพชั้นสูง'
];
$departList = ["เทคโนโลยีสารสนเทศ", "การบัญชี", "คหกรรมศาสตร์", "ช่างยนต์", "ช่างไฟฟ้ากำลัง", "ช่างโยธา", "ช่างอิเล็กทรอนิกส์", "ช่างเชื่อมโลหะ", "ช่างกลโรงงาน", "สามัญสัมพันธ์"];
$typeList = ["สิ่งประดิษฐ์", "ซอฟต์แวร์/แอปพลิเคชัน", "งานวิจัย", "สื่อการเรียนการสอน", "เชิงธุรกิจ/บริการ"];

function shortEdu($edu) {
    return match ($edu) {
        'ประกาศนียบัตรวิชาชีพ' => 'ปวช.',
        'ประกาศนียบัตรวิชาชีพชั้นสูง' => 'ปวส.',
        default => $edu
    };
}


// --- 4. ประมวลผลการบันทึก ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // ===== ล็อกครูที่ปรึกษาหลัก (ห้ามเปลี่ยนเอง) =====
        if ($role === 'teacher') {
            $_POST['advisor_main'] = $project['advisor_main'];
        }   

        // ปรับลำดับตัวแปรให้ตรงกับ SQL UPDATE
        $sql = "UPDATE projects SET 
            title_th=?, title_en=?, academic_year=?, project_type=?, education_level=?, 
            department=?, abstract=?, objective=?, scope=?, tools=?, 
            working_principle=?, highlight=?, benefit=?, duration=?, github_link=? 
            WHERE project_id=?";

        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            trim($_POST['title_th']), 
            trim($_POST['title_en']), 
            trim($_POST['academic_year']), 
            $_POST['project_type'], 
            $_POST['education_level'],
            $_POST['department'], 
            trim($_POST['abstract']), 
            trim($_POST['objective']),
            trim($_POST['scope']), 
            trim($_POST['tools']), // คอลัมน์ที่เพิ่งเพิ่ม
            trim($_POST['working_principle']), 
            trim($_POST['highlight']), 
            trim($_POST['benefit']),
            trim($_POST['duration']), 
            trim($_POST['github_link']), 
            $project_id
        ]);

// ===== sync ครูที่ปรึกษา (admin + ครูที่ปรึกษาหลัก) =====
if (
    $role === 'admin' ||
    ($role === 'teacher' && $project['advisor_main_id'] == $user_id)
) {


    // ===== ครูที่ปรึกษาหลัก =====
    $stmtMain = $conn->prepare("
        SELECT user_id FROM users
        WHERE full_name = ? AND role IN ('teacher','admin')
    ");
    $stmtMain->execute([trim($_POST['advisor_main'])]);
    $mainId = $stmtMain->fetchColumn();

    // ===== ครูที่ปรึกษาร่วม =====
    $coId   = null;
    $coName = null;

    if (!empty($_POST['advisor_co'])) {
        $stmtCo = $conn->prepare("
            SELECT user_id FROM users
            WHERE full_name = ? AND role IN ('teacher','admin')
        ");
        $stmtCo->execute([trim($_POST['advisor_co'])]);
        $coId   = $stmtCo->fetchColumn();
        $coName = trim($_POST['advisor_co']);
    }

    // ถ้าเป็นครู → บังคับใช้ครูหลักเดิม
    if ($role === 'teacher') {
        $mainId = $project['advisor_main_id'];
        $_POST['advisor_main'] = $project['advisor_main'];
    }

        // ===== upsert ครูที่ปรึกษา (admin เท่านั้น) =====
        $stmtUpsert = $conn->prepare("
            INSERT INTO project_teacher_project
                (project_id, advisor_main_id, advisor_main, advisor_co_id, advisor_co)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                advisor_main_id = VALUES(advisor_main_id),
                advisor_main    = VALUES(advisor_main),
                advisor_co_id   = VALUES(advisor_co_id),
                advisor_co      = VALUES(advisor_co)
        ");

        $stmtUpsert->execute([
            $project_id,
            $mainId,
            trim($_POST['advisor_main']),
            $coId ?: null,
            $coName ?: null
        ]);


}


        // อัปเดตผู้จัดทำ (ลบของเก่าลงใหม่เพื่อให้ข้อมูลเป็นปัจจุบัน)
        $conn->prepare("DELETE FROM project_users WHERE project_id = ?")->execute([$project_id]);
        $sql_user = "INSERT INTO project_users (project_id, user_name, student_id, education_level) VALUES (?, ?, ?, ?)";
        $stmtUserInsert = $conn->prepare($sql_user);
        
        if (isset($_POST['authors'])) {
            foreach ($_POST['authors'] as $i => $name) {
                if(!empty(trim($name))) {
                    $stmtUserInsert->execute([
                        $project_id, 
                        trim($name), 
                        trim($_POST['student_ids'][$i] ?? ''), 
                        $_POST['education_levels'][$i] ?? ''
                    ]);
                }
            }
        }

        // จัดการไฟล์ใหม่ (ถ้ามีการอัปโหลด)
        if (!empty($_FILES['project_files']['name'][0])) {
            $uploadDir = "../../uploads/projects/";
            if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            foreach ($_FILES['project_files']['tmp_name'] as $key => $tmpName) {
                if ($_FILES['project_files']['error'][$key] == 0) {
                    $fileName = $_FILES['project_files']['name'][$key];
                    $ext = pathinfo($fileName, PATHINFO_EXTENSION);
                    $newFileName = uniqid('pj_') . "_" . time() . "." . $ext;
                    if (move_uploaded_file($tmpName, $uploadDir . $newFileName)) {
                        $stmtFile = $conn->prepare("INSERT INTO project_files (project_id, file_name, file_path) VALUES (?, ?, ?)");
                        $stmtFile->execute([$project_id, $fileName, $newFileName]);
                    }
                }
            }
        }

        $conn->commit();
        echo "<script>window.location.href='edit_pj.php?id=$project_id&success=1';</script>";
        exit;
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
    <title>แก้ไขโครงงาน - Project Recall</title>
    <style>
        .project-form { max-width: 950px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .form-label { font-weight: 600; color: #333; margin-top: 10px; }
        .author-block { background: #f9f9f9; padding: 15px; border-radius: 10px; margin-bottom: 10px; border-left: 5px solid #dc3545; position: relative; }
        .required { color: red; }
        hr { margin: 25px 0; opacity: 0.1; }
        .btn-save { background-color: #dc3545; border: none; padding: 10px 30px; }
        .btn-save:hover { background-color: #bb2d3b; }
    </style>
</head>
<body>

<div class="container">
    <div class="project-form">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0 text-dark fw-bold"><i class="bi bi-pencil-square text-danger"></i> แก้ไขข้อมูลโครงงาน</h2>
            <a href="javascript:void(0)" onclick="history.back()" 
            class="btn btn-outline-secondary btn-sm shadow-sm">
                <i class="bi bi-arrow-left"></i> กลับ
            </a>
        </div>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4">บันทึกการเปลี่ยนแปลงสำเร็จแล้ว</div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm mb-4"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">ชื่อโครงงาน (ภาษาไทย) <span class="required">*</span></label>
                    <input type="text" name="title_th" class="form-control" value="<?= htmlspecialchars($project['title_th']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">ชื่อโครงงาน (English)</label>
                    <input type="text" name="title_en" class="form-control" value="<?= htmlspecialchars($project['title_en'] ?? '') ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">ปีการศึกษา <span class="required">*</span></label>
                    <input type="text" name="academic_year" class="form-control" value="<?= htmlspecialchars($project['academic_year'] ?? '') ?>" placeholder="เช่น 2567" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">ประเภทโครงงาน</label>
                    <select name="project_type" class="form-select">
                        <?php foreach($typeList as $t): ?>
                            <option value="<?=$t?>" <?= ($project['project_type'] == $t)?'selected':'' ?>><?=$t?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">ระดับการศึกษา <span class="required">*</span></label>
                        <select name="education_level" class="form-select">
                            <option value="ประกาศนียบัตรวิชาชีพ"
                                <?= $project['education_level']=='ประกาศนียบัตรวิชาชีพ'?'selected':'' ?>>
                                ปวช.
                            </option>
                            <option value="ประกาศนียบัตรวิชาชีพชั้นสูง"
                                <?= $project['education_level']=='ประกาศนียบัตรวิชาชีพชั้นสูง'?'selected':'' ?>>
                                ปวส.
                            </option>
                        </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">แผนกวิชา <span class="required">*</span></label>
                    <select name="department" class="form-select" required>
                        <?php foreach($departList as $d): ?>
                            <option value="<?=$d?>" <?= ($project['department'] == $d)?'selected':'' ?>><?=$d?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <hr>
            <h5 class="mb-3 fw-bold text-danger">ข้อมูลผู้จัดทำ</h5>
            <div id="authors-container">
                <?php foreach($authors_data as $index => $auth): ?>
                <div class="author-block">
                    <div class="row g-2">
                        <div class="col-md-5">
                            <label class="small">ชื่อ-นามสกุล</label>
                            <input type="text" name="authors[]" class="form-control"
                            value="<?= htmlspecialchars($auth['user_name']) ?>"
                            <?= ($role === 'student' && $index === 0) ? 'readonly' : '' ?>
                            required>
                        </div>
                        <div class="col-md-4">
                            <label class="small">รหัสนักศึกษา</label>
                            <input type="text" name="student_ids[]" class="form-control"
                            value="<?= htmlspecialchars($auth['student_id'] ?? '') ?>"
                            <?= ($role === 'student' && $index === 0) ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-2">
                            <label class="small">ระดับ</label>
                            <select name="education_levels[]" class="form-select">
                                <?php foreach($levelList as $lv): ?>
                                <option value="<?=$lv?>" <?= ($auth['education_level'] == $lv)?'selected':'' ?>>
                                    <?= shortEdu($lv) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <?php if($index > 0): ?>
                            <button type="button" class="btn btn-danger w-100" onclick="this.closest('.author-block').remove()"><i class="bi bi-trash"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-sm btn-outline-dark mb-3" onclick="addAuthor()">+ เพิ่มสมาชิก</button>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">ครูที่ปรึกษาโครงงาน <span class="required">*</span></label>

                    <?php if ($role === 'admin'): ?>
                        <!-- admin เปลี่ยนได้ -->
                        <select name="advisor_main" class="form-select" required>
                            <option value="">-- เลือกครูที่ปรึกษา --</option>
                            <?php foreach ($teacherList as $t): ?>
                                <option value="<?= htmlspecialchars($t['full_name']) ?>"
                                    <?= ($project['advisor_main'] === $t['full_name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <!-- teacher / student แก้ไม่ได้ -->
                        <input type="hidden" name="advisor_main"
                            value="<?= htmlspecialchars($project['advisor_main']) ?>">

                        <div class="form-control bg-light">
                            <?= htmlspecialchars($project['advisor_main']) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">ครูที่ปรึกษาโครงงานร่วม</label>
                    <select name="advisor_co" class="form-select">
                        <option value="">-- ไม่มี / ไม่เลือก --</option>
                        <?php foreach ($teacherList as $t): ?>
                            <option value="<?= htmlspecialchars($t['full_name']) ?>"
                                <?= ($project['advisor_co'] === $t['full_name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <hr>
            <div class="mb-3">
                <label class="form-label">บทคัดย่อ (Abstract)</label>
                <textarea name="abstract" class="form-control" rows="5"><?= htmlspecialchars($project['abstract'] ?? '') ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">วัตถุประสงค์</label>
                    <textarea name="objective" class="form-control" rows="3"><?= htmlspecialchars($project['objective'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">ขอบเขตของโครงงาน</label>
                    <textarea name="scope" class="form-control" rows="3"><?= htmlspecialchars($project['scope'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">วัสดุ อุปกรณ์ / เครื่องมือ (Tools)</label>
                    <textarea name="tools" class="form-control" rows="3"><?= htmlspecialchars($project['tools'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">จุดเด่นของโครงงาน (Highlight)</label>
                    <textarea name="highlight" class="form-control" rows="3"><?= htmlspecialchars($project['highlight'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">วิธีดำเนินการ/หลักการทำงาน</label>
                    <textarea name="working_principle" class="form-control" rows="3"><?= htmlspecialchars($project['working_principle'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">ประโยชน์ที่ได้รับ</label>
                    <textarea name="benefit" class="form-control" rows="3"><?= htmlspecialchars($project['benefit'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">ระยะเวลาดำเนินงาน</label>
                <input type="text" name="duration" class="form-control" value="<?= htmlspecialchars($project['duration'] ?? '') ?>" placeholder="เช่น 20 ต.ค. 68 – 30 ม.ค. 69">
            </div>

            <hr>
            <div class="mb-4">
                <label class="form-label"><i class="bi bi-github"></i> ลิงก์ GitHub / แหล่งอ้างอิง</label>
                <input type="url" name="github_link" class="form-control" value="<?= htmlspecialchars($project['github_link'] ?? '') ?>">
            </div>

            <div class="card bg-light border-0 rounded-3 mb-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">จัดการไฟล์ประกอบโครงงาน</h6>
                    
                    <?php if(!empty($files)): ?>
                    <div class="table-responsive bg-white rounded-2 border mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">ชื่อไฟล์</th>
                                    <th class="text-center" style="width: 100px;">ลบ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($files as $f): ?>
                                <tr>
                                    <td class="ps-3 small"><?= htmlspecialchars($f['file_name']) ?></td>
                                    <td class="text-center">
                                        <a href="delete_file.php?file_id=<?= $f['file_id'] ?>&project_id=<?= $project_id ?>" 
                                           class="btn btn-link text-danger p-0" onclick="return confirm('ลบไฟล์นี้ใช่ไหม?')">
                                            <i class="bi bi-x-circle-fill"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <label class="small fw-bold">อัปโหลดไฟล์เพิ่ม (เลือกได้หลายไฟล์)</label>
                    <input type="file" name="project_files[]" class="form-control form-control-sm" multiple>
                </div>
            </div>

            <div class="text-end pt-3">
                <a href="javascript:void(0)" onclick="history.back()" 
                    class="btn btn-light border px-4 me-2">
                    ยกเลิก
                    </a>
                <button type="submit" class="btn btn-save text-white fw-bold">
                    <i class="bi bi-check-lg"></i> บันทึกการแก้ไข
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
            <div class="col-md-1"><button type="button" class="btn btn-danger w-100" onclick="this.closest('.author-block').remove()"><i class="bi bi-trash"></i></button></div>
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