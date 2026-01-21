<?php
// home.php
require_once __DIR__ . '/includes/bootstrap.php';

$user = $_SESSION['user'] ?? null;
if (!$user) {
    redirect('login.php');
}

// --------------------------------------------------------
// เก็บ / โหลด ฟิลเตอร์จาก SESSION
// --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // เมื่อกดปุ่ม "บันทึก"
    if (isset($_POST['save_filter'])) {
        $_SESSION['filter_search']  = $_POST['searchText'] ?? '';
        $_SESSION['filter_year']    = $_POST['filterYear'] ?? '';
        $_SESSION['filter_dept']    = $_POST['filterDept'] ?? '';
        $_SESSION['filter_teacher'] = $_POST['filterTeacher'] ?? '';
    }

    // เมื่อกด "ล้างค่า"
    if (isset($_POST['clear_filter'])) {
        unset($_SESSION['filter_search']);
        unset($_SESSION['filter_year']);
        unset($_SESSION['filter_dept']);
        unset($_SESSION['filter_teacher']);
    }

    redirect('home.php');
}

// โหลดค่าจาก SESSION ใส่ตัวแปร
$searchText  = $_SESSION['filter_search']  ?? '';
$filterYear  = $_SESSION['filter_year']    ?? '';
$filterDept  = $_SESSION['filter_dept']    ?? '';
$filterTeach = $_SESSION['filter_teacher'] ?? '';
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Project Recall - หน้าแรก</title>
  <link rel="stylesheet" href="<?= e(url('css/home.css')) ?>">
  <style>
/* Sidebar */
.sidebar {
  position: fixed;
  top: 0;
  left: -310px;
  width: 260px;
  height: 100%;
  background: #1e1e1e;
  color: #fff;
  padding: 20px;
  box-shadow: 2px 0 6px rgba(0,0,0,0.3);
  transition: left 0.3s ease;
  z-index: 1000;
}
.sidebar.open { left: 0; }

.sidebar-header h3 { margin: 0; }

.sidebar-menu { list-style: none; margin-top: 20px; padding: 0; }
.sidebar-menu li { margin: 16px 0; }
.sidebar-menu a { text-decoration: none; color: #fff; font-size: 18px; }

.menu-btn { font-size: 24px; cursor: pointer; margin-right: 10px; }

/* overlay */
.overlay {
  position: fixed;
  top: 0; left: 0; right:0; bottom:0;
  background: rgba(0,0,0,0.3);
  display: none;
  z-index: 999;
}
.overlay.show { display:block; }
  </style>
</head>
<body>
<div class="wrap">

<header class="hero">
  <h3 class="hero-left">Project</h3>
  <img src="<?= e(url(config('images.logo_path'))) ?>" alt="Project Recall logo">
  <h3 class="hero-right">Recall</h3>
</header>

<div class="topbar">
  <div class="left"><span id="menuBtn" class="menu-btn">☰</span></div>
  <div class="right"><?= e($user['fullname']) ?> (<?= e($user['role']) ?>)</div>
</div>

<main class="panel">
  <div class="card">
    <h1>ค้นหาโครงงานที่เก็บไว้</h1>

    <?php if ($flash = getFlash()): ?>
      <div class="alert alert-<?= e($flash['type']) ?>">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <form method="post">

      <!-- ช่องค้นหา -->
      <div class="search-row">
        <div class="search-input">
          <input type="text" id="searchText" name="searchText"
                 value="<?= e($searchText) ?>"
                 placeholder="ชื่อโครงงานที่ต้องการ">
          <button class="btn-search">🔍</button>
        </div>
      </div>

      <!-- ฟิลเตอร์ -->
      <div class="filter-row">

        <div class="filter-box">
          <label>ปี พ.ศ.</label>
          <select id="filterYear" name="filterYear">
            <option value="">--เลือก--</option>
            <option value="2561" <?= $filterYear=="2561"?"selected":"" ?>>2561</option>
            <option value="2562" <?= $filterYear=="2562"?"selected":"" ?>>2562</option>
            <option value="2563" <?= $filterYear=="2563"?"selected":"" ?>>2563</option>
            <option value="2564" <?= $filterYear=="2564"?"selected":"" ?>>2564</option>
          </select>
        </div>

        <div class="filter-box">
          <label>แผนก</label>
          <select id="filterDept" name="filterDept">
            <option value="">--เลือก--</option>
            <option value="IT" <?= $filterDept=="IT"?"selected":"" ?>>IT</option>
            <option value="HR" <?= $filterDept=="HR"?"selected":"" ?>>HR</option>
          </select>
        </div>

        <div class="filter-box">
          <label>ครู/อาจารย์ที่ปรึกษา</label>
          <select id="filterTeacher" name="filterTeacher">
            <option value="">--เลือก--</option>
            <option value="ครูสมชาย" <?= $filterTeach=="ครูสมชาย"?"selected":"" ?>>ครูสมชาย</option>
            <option value="ครูสมหญิง" <?= $filterTeach=="ครูสมหญิง"?"selected":"" ?>>ครูสมหญิง</option>
          </select>
        </div>

      </div>

      <!-- ปุ่ม -->
      <div class="actions-row">
        <button class="btn-save" name="save_filter" value="1">บันทึก</button>
        <button class="btn-clear" name="clear_filter" value="1">ล้างค่า</button>
      </div>

    </form>

  </div>
</main>

</div>

<!-- Sidebar -->
<div id="sidebar" class="sidebar">
  <div class="sidebar-header">
    <h3><?= e($user['fullname']) ?></h3>
    <p><?= e($user['role']) ?></p>
  </div>

  <ul class="sidebar-menu">
    <li><a href="<?= e(url('home.php')) ?>">หน้าแรก</a></li>
    <li><a href="#">โครงงานของฉัน</a></li>
    <li><a href="<?= e(url('logout.php')) ?>">ออกจากระบบ</a></li>
  </ul>
</div>

<div id="overlay" class="overlay"></div>

<script>
const sidebar = document.getElementById("sidebar");
const overlay = document.getElementById("overlay");
const menuBtn = document.getElementById("menuBtn");

menuBtn.addEventListener("click", () => {
    sidebar.classList.add("open");
    overlay.classList.add("show");
});

overlay.addEventListener("click", () => {
    sidebar.classList.remove("open");
    overlay.classList.remove("show");
});
</script>

</body>
</html>
