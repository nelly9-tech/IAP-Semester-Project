<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$programmes = $pdo->query('SELECT * FROM programmes ORDER BY code ASC')->fetchAll();
$enquirySuccess = '';
$enquiryError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'enquiry') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $enquiryError = 'Invalid security token. Please refresh and try again.';
    } else {
        $senderName  = trim($_POST['sender_name'] ?? '');
        $senderEmail = trim($_POST['sender_email'] ?? '');
        $subject     = trim($_POST['subject'] ?? '');
        $message     = trim($_POST['message'] ?? '');

        if ($senderName === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
            $enquiryError = 'Please complete all enquiry fields with a valid email address.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO enquiries (sender_name, sender_email, subject, message) VALUES (:name, :email, :subject, :message)'
            );
            $stmt->execute([
                'name'    => $senderName,
                'email'   => $senderEmail,
                'subject' => $subject,
                'message' => $message,
            ]);
            $enquirySuccess = 'Your enquiry has been submitted to the department.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Department of Computing &amp; Informatics</h1>
    <p>
        Welcome to the University Student Information Management Portal. Explore our academic programmes,
        register as a student, manage academic records, and submit department enquiries.
    </p>
    <a class="btn" href="register.php">Student Registration</a>
    <a class="btn btn-secondary" href="login.php">Portal Login</a>
</section>

<section id="programmes" class="card">
    <h2>Academic Programmes</h2>
    <p>Undergraduate degree programmes offered by the department:</p>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Programme Name</th>
                    <th>Department</th>
                    <th>Duration (Years)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($programmes as $prog): ?>
                    <tr>
                        <td><?= e($prog['code']) ?></td>
                        <td><?= e($prog['name']) ?></td>
                        <td><?= e($prog['department']) ?></td>
                        <td><?= e((string)$prog['duration_years']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="enquiry" class="card">
    <h2>Submit a Student Enquiry</h2>
    <?php if ($enquirySuccess !== ''): ?>
        <div class="alert alert-success"><?= e($enquirySuccess) ?></div>
    <?php endif; ?>
    <?php if ($enquiryError !== ''): ?>
        <div class="alert alert-error"><?= e($enquiryError) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php#enquiry">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="form_type" value="enquiry">

        <div class="grid-2">
            <div class="form-group">
                <label for="sender_name">Full Name</label>
                <input type="text" id="sender_name" name="sender_name" required>
            </div>
            <div class="form-group">
                <label for="sender_email">Email Address</label>
                <input type="email" id="sender_email" name="sender_email" required>
            </div>
        </div>

        <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" id="subject" name="subject" required>
        </div>

        <div class="form-group">
            <label for="message">Enquiry Message</label>
            <textarea id="message" name="message" rows="4" required></textarea>
        </div>

        <button type="submit" class="btn">Send Enquiry</button>
    </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>