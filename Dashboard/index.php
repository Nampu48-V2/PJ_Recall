    <?php
    require '../DB/db.php';
    include '../Inc/header.php';

    $keyword    = $_GET['keyword']    ?? '';
    $advisor    = $_GET['advisor']    ?? '';
    $department = $_GET['department'] ?? '';
    $year       = $_GET['year']       ?? '';

    $departments = ["เทคโนโลยีสารสนเทศ","การบัญชี","คหกรรมศาสตร์","ช่างยนต์","ช่างไฟฟ้ากำลัง","ช่างโยธา","ช่างอิเล็กทรอนิกส์","ช่างเชื่อมโลหะ","ช่างกลโรงงาน","สามัญสัมพันธ์"];

    $years = $conn->query("SELECT DISTINCT YEAR(created_at) as y FROM projects WHERE created_at IS NOT NULL ORDER BY y DESC")->fetchAll(PDO::FETCH_COLUMN);

// --- SQL Search Logic ---
    $sql_exact = "
        SELECT 
            p.*,
            ptp.advisor_main,
            ptp.advisor_co
        FROM projects p
        LEFT JOIN project_teacher_project ptp
            ON p.project_id = ptp.project_id
        WHERE p.status = 'approved'
    ";
    $params_exact = [];

    if($keyword){
        $sql_exact .= " AND (p.title_th LIKE ? OR p.title_en LIKE ?)";
        $params_exact[] = "%$keyword%";
        $params_exact[] = "%$keyword%";
    }

    if($advisor){
        $sql_exact .= " AND (ptp.advisor_main LIKE ? OR ptp.advisor_co LIKE ?)";
        $params_exact[] = "%$advisor%";
        $params_exact[] = "%$advisor%";
    }

    if($department){
        $sql_exact .= " AND p.department = ?";
        $params_exact[] = $department;
    }

    if($year){
        $sql_exact .= " AND YEAR(p.created_at) = ?";
        $params_exact[] = $year;
    }

    $stmt = $conn->prepare($sql_exact . " ORDER BY p.project_id DESC");
    $stmt->execute($params_exact);
    $projects_exact = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $projects_partial = [];
    if($keyword || $advisor || $department || $year) {
        $sql_partial = "SELECT * FROM projects WHERE status = 'approved' AND 1=0";
        $params_partial = [];
        if($keyword){ $sql_partial .= " OR title_th LIKE ? OR title_en LIKE ?"; $params_partial[] = "%$keyword%"; $params_partial[] = "%$keyword%"; }
        if($advisor){ $sql_partial .= " OR advisor_main LIKE ? OR advisor_co LIKE ?"; $params_partial[] = "%$advisor%"; $params_partial[] = "%$advisor%"; }
        if($department){ $sql_partial .= " OR department = ?"; $params_partial[] = $department; }
        if($year){ $sql_partial .= " OR YEAR(created_at) = ?"; $params_partial[] = $year; }

        $stmt = $conn->prepare($sql_partial . " ORDER BY project_id DESC");
        $stmt->execute($params_partial);
        $res_p = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $projects_partial = array_filter($res_p, function($p) use ($projects_exact){
            foreach($projects_exact as $e) { if($e['project_id'] == $p['project_id']) return false; }
            return true;
        });
    }
    $all_results = array_merge($projects_exact, $projects_partial);
    ?>

    <style>
        .search-card { border: none; border-top: 5px solid var(--s-yellow); border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.05); margin-top: 30px; }
        .project-card { border: none; border-left: 5px solid var(--p-red); border-radius: 12px; transition: 0.3s; background: #fff; }
        .project-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(180,0,0,0.1) !important; }
        .btn-red { background: var(--p-red); color: #fff; border-radius: 50px; border:none; padding: 8px 20px; }
        .btn-red:hover { background: var(--d-red); color: #fff; }
        .btn-yellow { background: var(--s-yellow); color: #000; border-radius: 50px; border:none; padding: 8px 20px; font-weight: 600; }
        .dept-badge { background: #fff3cd; color: #856404; font-weight: 700; font-size: 0.7rem; padding: 5px 12px; border-radius: 50px; border: 1px solid #ffeeba; }
    </style>

    <div class="container py-4">
        <div class="card search-card mb-5">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-4" style="color: var(--p-red);"><i class="bi bi-search me-2"></i> ค้นหาโครงงาน</h4>
                <form method="get" class="row g-3">
                    <div class="col-md-8"><input type="text" name="keyword" class="form-control" placeholder="ระบุชื่อโครงงาน..." value="<?= htmlspecialchars($keyword) ?>"></div>
                    <div class="col-md-4"><input type="text" name="advisor" class="form-control" placeholder="ชื่อครูที่ปรึกษาโครงงาน..." value="<?= htmlspecialchars($advisor) ?>"></div>
                    <div class="col-md-5">
                        <select name="department" class="form-select">
                            <option value="">ทุกแผนกวิชา</option>
                            <?php foreach($departments as $d): ?>
                                <option value="<?= htmlspecialchars($d) ?>" <?= $department == $d ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select name="year" class="form-select">
                            <option value="">ทุกปีการศึกษา</option>
                            <?php foreach($years as $y): ?>
                                <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-red w-100">ค้นหา</button>
                        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <?php if (empty($all_results)): ?>
                <div class="col-12 text-center py-5 text-muted"><h4>ไม่พบข้อมูลโครงงาน</h4></div>
            <?php else: ?>
                <?php foreach($all_results as $p): 
                    $target = $user_logged_in ? 'PJ/view_pj.php?code='.$p['project_code'] : 'login.php';
                ?>
                <div class="col-lg-6 mb-4">
                    <div class="card h-100 project-card shadow-sm">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="mb-2"><span class="dept-badge text-uppercase"><?= htmlspecialchars($p['department']) ?></span></div>
                            <h5 class="fw-bold mb-3"><?= htmlspecialchars($p['title_th'] ?: $p['title_en']) ?></h5>
                            <div class="small text-muted mb-4">
                               <?php
                                    $advisor_main = $p['advisor_main'] ?? '';
                                    $advisor_co   = $p['advisor_co'] ?? '';

                                    $advisor_text = $advisor_main;
                                    if ($advisor_co) {
                                        $advisor_text .= " / $advisor_co";
                                    }
                                    ?>

                                    <div>
                                        <i class="bi bi-person me-2"></i>
                                        ครูที่ปรึกษาโครงงาน: <?= htmlspecialchars($advisor_text ?: '-') ?>
                                    </div>
                                <div><i class="bi bi-calendar3 me-2"></i>ปีการศึกษา: <?= date('Y', strtotime($p['created_at']))+543 ?></div>
                            </div>
                            <a href="<?= $target ?>" class="btn <?= $user_logged_in ? 'btn-red' : 'btn-yellow' ?> mt-auto w-100">
                                <?= $user_logged_in ? 'อ่านรายละเอียด' : 'เข้าสู่ระบบเพื่อดูข้อมูล' ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../Inc/footer.php'; ?>