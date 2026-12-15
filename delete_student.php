<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: students.php?msg=' . urlencode('Invalid delete request.'));
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: students.php');
    exit;
}

$isAdmin = ($_SESSION['user_role'] ?? 'student') === 'admin';

if ($isAdmin) {
    $stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
    $stmt->execute(['id' => $id]);
} else {
    $stmt = $pdo->prepare('SELECT id, user_id FROM students WHERE id = :id AND user_id = :uid LIMIT 1');
    $stmt->execute(['id' => $id, 'uid' => $_SESSION['user_id']]);
    $student = $stmt->fetch();

    if (!$student) {
        header('Location: students.php?msg=' . urlencode('Access denied.'));
        exit;
    }

    $pdo->beginTransaction();
    $deleteStudent = $pdo->prepare('DELETE FROM students WHERE id = :id AND user_id = :uid');
    $deleteStudent->execute(['id' => $id, 'uid' => $_SESSION['user_id']]);

    $deleteUser = $pdo->prepare('DELETE FROM users WHERE id = :uid');
    $deleteUser->execute(['uid' => $_SESSION['user_id']]);
    $pdo->commit();

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: register.php?msg=' . urlencode('Your student information and account were deleted.'));
    exit;
}

header('Location: students.php?msg=' . urlencode('Student record deleted.')); 
exit;