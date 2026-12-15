<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: students.php');
    exit;
}

$programmes = $pdo->query('SELECT id, code, name FROM programmes ORDER BY name ASC')->fetchAll();
$error = '';
$isAdmin = ($_SESSION['user_role'] ?? 'student') === 'admin';

if ($isAdmin) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
} else {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(['id' => $id, 'uid' => $_SESSION['user_id']]);
}
$student = $stmt->fetch();

if (!$student) {
    header('Location: students.php?msg=' . urlencode('Student record not found or access denied.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            $error = 'Please complete all required fields with valid data.';
        } else {
            try {
                $pdo->beginTransaction();

                if ($isAdmin) {
                    $update = $pdo->prepare(
                        'UPDATE students
                         SET registration_no = :reg_no, full_name = :name, email = :email,
                             phone = :phone, programme_id = :prog_id, year_of_study = :year, status = :status
                         WHERE id = :id'
                    );
                } else {
                    $update = $pdo->prepare(
                        'UPDATE students
                         SET registration_no = :reg_no, full_name = :name, email = :email,
                             phone = :phone, programme_id = :prog_id, year_of_study = :year, status = :status
                         WHERE id = :id AND user_id = :uid'
                    );
                }

                $params = [
                    'reg_no' => $regNo,
                    'name' => $fullName,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'prog_id' => $programmeId,
                    'year' => max(1, min(6, $yearOfStudy)),
                    'status' => $status,
                    'id' => $id,
                ];
                if (!$isAdmin) {
                    $params['uid'] = $_SESSION['user_id'];
                }
                $update->execute($params);

                $updateUser = $pdo->prepare('UPDATE users SET full_name = :name, email = :email WHERE id = :uid');
                $updateUser->execute([
                    'name' => $fullName,
                    'email' => $email,
                    'uid' => $student['user_id'] ?: $_SESSION['user_id'],
                ]);

                $pdo->commit();
                $_SESSION['user_name'] = $fullName;
                header('Location: students.php?msg=' . urlencode('Student record updated successfully.'));
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Update failed (registration number or email may already be in use).';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width: 680px; margin: 0 auto;">
    <h2>Update Student Information</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="edit_student.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= e((string)$student['id']) ?>">

        <div class="grid-2">
            <div class="form-group">
                <label for="registration_no">Registration Number</label>
                <input type="text" id="registration_no" name="registration_no" value="<?= e($student['registration_no']) ?>" required>
            </div>
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?= e($student['full_name']) ?>" required>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= e($student['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?= e((string)$student['phone']) ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="programme_id">Programme</label>
                <select id="programme_id" name="programme_id" required>
                    <?php foreach ($programmes as $prog): ?>
                        <option value="<?= e((string)$prog['id']) ?>" <?= (int)$prog['id'] === (int)$student['programme_id'] ? 'selected' : '' ?>>
                            <?= e($prog['code'] . ' — ' . $prog['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="year_of_study">Year of Study</label>
                <select id="year_of_study" name="year_of_study">
                    <?php for ($y = 1; $y <= 6; $y++): ?>
                        <option value="<?= $y ?>" <?= (int)$student['year_of_study'] === $y ? 'selected' : '' ?>>Year <?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <?php if ($isAdmin): ?>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (['Active', 'Suspended', 'Graduated'] as $st): ?>
                        <option value="<?= $st ?>" <?= $student['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php else: ?>
            <input type="hidden" name="status" value="<?= e($student['status']) ?>">
        <?php endif; ?>

        <button type="submit" class="btn">Save Changes</button>
        <a class="btn btn-secondary" href="students.php">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>