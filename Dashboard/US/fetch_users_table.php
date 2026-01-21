<?php
require_once '../../DB/db.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$users) {
    echo "<div class='text-center py-4 text-muted'>ยังไม่มีข้อมูลในระบบ</div>";
    exit;
}
?>

<div class="table-responsive">
    <table class="table table-hover border align-middle">
        <thead class="table-light">
            <tr>
                <th>ชื่อ-นามสกุล</th>
                <th>รหัส/เลขบัตร</th>
                <th>แผนกวิชา</th>
                <th>สถานะ</th>
                <th>วันที่ลงทะเบียน</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                <td><?= htmlspecialchars($u['student_id'] ?: $u['id_card']) ?></td>
                <td><?= htmlspecialchars($u['department']) ?></td>
                <td>
                    <span class="badge rounded-pill <?= $u['role'] == 'admin' ? 'bg-danger' : ($u['role'] == 'teacher' ? 'bg-warning text-dark' : 'bg-primary') ?>">
                        <?= strtoupper($u['role']) ?>
                    </span>
                </td>
                <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>