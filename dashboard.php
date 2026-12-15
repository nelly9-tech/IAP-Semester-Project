<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$totalStudents   = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$totalProgrammes = (int)$pdo->query('SELECT COUNT(*) FROM programmes')->fetchColumn();
$totalEnquiries  = (int)$pdo->query('SELECT COUNT(*) FROM enquiries')->fetchColumn();

$profileStmt = $pdo->prepare(
    'SELECT s.*, p.code AS programme_code, p.name AS programme_name
     FROM students s
     JOIN programmes p ON s.programme_id = p.id
     WHERE s.user_id = :uid
     LIMIT 1'
);
$profileStmt->execute(['uid' => $_SESSION['user_id']]);
$myProfile = $profileStmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<h2>Welcome, <?= e($_SESSION['user_name'] ?? 'Student') ?></h2>
<p style="margin-bottom: 1.25rem;">Department Student Information Overview</p>

<div class="stats-grid">
    <div class="stat-box">
        <div>Total Students</div>
        <div class="stat-number"><?= $totalStudents ?></div>
    </div>
    <div class="stat-box">
        <div>Academic Programmes</div>
        <div class="stat-number"><?= $totalProgrammes ?></div>
    </div>
    <div class="stat-box">
        <div>Submitted Enquiries</div>
        <div class="stat-number"><?= $totalEnquiries ?></div>
    </div>
</div>

<div class="card">
    <h3>My Academic Profile</h3>
    <?php if ($myProfile): ?>
        <p><strong>Registration No:</strong> <?= e($myProfile['registration_no']) ?></p>
        <p><strong>Programme:</strong> <?= e($myProfile['programme_code'] . ' — ' . $myProfile['programme_name']) ?></p>
        <p><strong>Year of Study:</strong> Year <?= e((string)$myProfile['year_of_study']) ?></p>
        <p><strong>Status:</strong> <?= e($myProfile['status']) ?></p>
        <div style="margin-top: 1rem;">
            <a class="btn btn-sm" href="edit_student.php?id=<?= e((string)$myProfile['id']) ?>">Edit My Record</a>
            <a class="btn btn-sm btn-secondary" href="students.php">View My Student Record</a>
            <form method="POST" action="delete_student.php" style="display:inline;" onsubmit="return confirm('Delete your student information and account permanently?');">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= e((string)$myProfile['id']) ?>">
                <button type="submit" class="btn btn-sm btn-danger">Delete My Account</button>
            </form>
        </div>
    <?php else: ?>
        <p>No linked student record found for your user account.</p>
        <a class="btn btn-sm" href="students.php">Manage Student Records</a>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>