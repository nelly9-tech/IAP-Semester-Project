<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$isAdmin = ($_SESSION['user_role'] ?? 'student') === 'admin';
$programmes = $pdo->query('SELECT id, code, name FROM programmes ORDER BY name ASC')->fetchAll();
$search = trim($_GET['q'] ?? '');
$message = '';
$error = '';

if (!empty($_GET['msg'])) {
    $message = (string)$_GET['msg'];
}

// Administrators may add records directly. Registered students create their record during registration.
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_student') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $regNo       = strtoupper(trim($_POST['registration_no'] ?? ''));
        $fullName    = trim($_POST['full_name'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $programmeId = (int)($_POST['programme_id'] ?? 0);
        $yearOfStudy = (int)($_POST['year_of_study'] ?? 1);
        $status      = $_POST['status'] ?? 'Active';

        if (!in_array($status, ['Active', 'Suspended', 'Graduated'], true)) {
            $status = 'Active';
        }

        if ($regNo === '' || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $programmeId <= 0) {
            $error = 'Please fill in Registration No, Full Name, a valid Email, and Programme.';
        } else {
            try {
                $insert = $pdo->prepare(
                    'INSERT INTO students (registration_no, full_name, email, phone, programme_id, year_of_study, status)
                     VALUES (:reg_no, :name, :email, :phone, :prog_id, :year, :status)'
                );
                $insert->execute([
                    'reg_no'  => $regNo,
                    'name'    => $fullName,
                    'email'   => $email,
                    'phone'   => $phone !== '' ? $phone : null,
                    'prog_id' => $programmeId,
                    'year'    => max(1, min(6, $yearOfStudy)),
                    'status'  => $status,
                ]);
                $message = 'Student record added successfully.';
            } catch (PDOException $e) {
                $error = 'Unable to save student record (duplicate registration number or email).';
            }
        }
    }
}

// Search: administrators search all records; students search only their own linked record.
if ($search !== '') {
    $like = '%' . $search . '%';
    if ($isAdmin) {
        $stmt = $pdo->prepare(
            'SELECT s.*, p.code AS programme_code, p.name AS programme_name
             FROM students s JOIN programmes p ON s.programme_id = p.id
             WHERE s.registration_no LIKE :q1 OR s.full_name LIKE :q2 OR s.email LIKE :q3
                OR p.code LIKE :q4 OR p.name LIKE :q5
             ORDER BY s.id DESC'
        );
        $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT s.*, p.code AS programme_code, p.name AS programme_name
             FROM students s JOIN programmes p ON s.programme_id = p.id
             WHERE s.user_id = :uid
               AND (s.registration_no LIKE :q1 OR s.full_name LIKE :q2 OR s.email LIKE :q3
                    OR p.code LIKE :q4 OR p.name LIKE :q5)
             ORDER BY s.id DESC'
        );
        $stmt->execute(['uid' => $_SESSION['user_id'], 'q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like]);
    }
    $students = $stmt->fetchAll();
} elseif ($isAdmin) {
    $students = $pdo->query(
        'SELECT s.*, p.code AS programme_code, p.name AS programme_name
         FROM students s JOIN programmes p ON s.programme_id = p.id
         ORDER BY s.id DESC'
    )->fetchAll();
} else {
    $stmt = $pdo->prepare(
        'SELECT s.*, p.code AS programme_code, p.name AS programme_name
         FROM students s JOIN programmes p ON s.programme_id = p.id
         WHERE s.user_id = :uid ORDER BY s.id DESC'
    );
    $stmt->execute(['uid' => $_SESSION['user_id']]);
    $students = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<h2><?= $isAdmin ? 'Manage Student Records' : 'My Student Record' ?></h2>

<?php if ($message !== ''): ?>
    <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Search Student Records</h3>
    <form class="search-bar" method="GET" action="students.php">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search by reg no, name, email, or programme...">
        <button type="submit" class="btn">Search</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-secondary" href="students.php">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Reg. No</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Programme</th>
                    <th>Year</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="7">No student records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($students as $st): ?>
                        <tr>
                            <td><?= e($st['registration_no']) ?></td>
                            <td><?= e($st['full_name']) ?></td>
                            <td><?= e($st['email']) ?></td>
                            <td><?= e($st['programme_code']) ?></td>
                            <td>Year <?= e((string)$st['year_of_study']) ?></td>
                            <td><?= e($st['status']) ?></td>
                            <td>
                                <a class="btn btn-sm" href="edit_student.php?id=<?= e((string)$st['id']) ?>">Edit</a>
                                <form method="POST" action="delete_student.php" style="display:inline;"
                                      onsubmit="return confirm('Are you sure you want to delete this student record?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= e((string)$st['id']) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdmin): ?>
<div class="card">
    <h3>Add New Student Record</h3>
    <form method="POST" action="students.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create_student">

        <div class="grid-2">
            <div class="form-group">
                <label for="registration_no">Registration Number</label>
                <input type="text" id="registration_no" name="registration_no" required>
            </div>
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="programme_id">Programme</label>
                <select id="programme_id" name="programme_id" required>
                    <option value="">-- Select Programme --</option>
                    <?php foreach ($programmes as $prog): ?>
                        <option value="<?= e((string)$prog['id']) ?>">
                            <?= e($prog['code'] . ' — ' . $prog['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="year_of_study">Year of Study</label>
                <select id="year_of_study" name="year_of_study">
                    <?php for ($y = 1; $y <= 6; $y++): ?>
                        <option value="<?= $y ?>">Year <?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="status">Enrollment Status</label>
            <select id="status" name="status">
                <option value="Active">Active</option>
                <option value="Suspended">Suspended</option>
                <option value="Graduated">Graduated</option>
            </select>
        </div>

        <button type="submit" class="btn">Add Student</button>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>