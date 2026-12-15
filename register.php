<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$programmes = $pdo->query('SELECT id, code, name FROM programmes ORDER BY name ASC')->fetchAll();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $fullName       = trim($_POST['full_name'] ?? '');
        $regNo          = strtoupper(trim($_POST['registration_no'] ?? ''));
        $email          = trim($_POST['email'] ?? '');
        $phone          = trim($_POST['phone'] ?? '');
        $programmeId    = (int)($_POST['programme_id'] ?? 0);
        $yearOfStudy    = (int)($_POST['year_of_study'] ?? 1);
        $password       = $_POST['password'] ?? '';
        $confirmPass    = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || $regNo === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid full name, registration number, and email address.';
        }
        if ($programmeId <= 0) {
            $errors[] = 'Please select an academic programme.';
        }
        if ($yearOfStudy < 1 || $yearOfStudy > 6) {
            $errors[] = 'Year of study must be between 1 and 6.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirmPass) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $check->execute(['email' => $email]);
            if ($check->fetch()) {
                $errors[] = 'An account with that email already exists.';
            }

            $checkReg = $pdo->prepare('SELECT id FROM students WHERE registration_no = :reg OR email = :email LIMIT 1');
            $checkReg->execute(['reg' => $regNo, 'email' => $email]);
            if ($checkReg->fetch()) {
                $errors[] = 'That registration number or student email is already registered.';
            }
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $userStmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password_hash, role) VALUES (:name, :email, :hash, :role)'
                );
                $userStmt->execute([
                    'name'  => $fullName,
                    'email' => $email,
                    'hash'  => $hash,
                    'role'  => 'student',
                ]);
                $userId = (int)$pdo->lastInsertId();

                $studentStmt = $pdo->prepare(
                    'INSERT INTO students (user_id, registration_no, full_name, email, phone, programme_id, year_of_study)
                     VALUES (:user_id, :reg_no, :name, :email, :phone, :prog_id, :year)'
                );
                $studentStmt->execute([
                    'user_id' => $userId,
                    'reg_no'  => $regNo,
                    'name'    => $fullName,
                    'email'   => $email,
                    'phone'   => $phone !== '' ? $phone : null,
                    'prog_id' => $programmeId,
                    'year'    => $yearOfStudy,
                ]);

                $pdo->commit();
                $success = 'Registration successful! You can now log in.';
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Registration error: ' . $e->getMessage());
                $errors[] = 'Could not complete registration. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width: 680px; margin: 0 auto;">
    <h2>Student Registration</h2>
    <p>Create your portal account and register your student record.</p>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= e($success) ?> <a href="login.php">Go to Login</a>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="grid-2">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            <div class="form-group">
                <label for="registration_no">Registration Number</label>
                <input type="text" id="registration_no" name="registration_no" placeholder="e.g. SCT221-0001/2024" required>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" placeholder="+254 7XX XXX XXX">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="programme_id">Academic Programme</label>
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
                <select id="year_of_study" name="year_of_study" required>
                    <?php for ($y = 1; $y <= 6; $y++): ?>
                        <option value="<?= $y ?>">Year <?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="password">Password (min 8 chars)</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
        </div>

        <button type="submit" class="btn">Register Student</button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>