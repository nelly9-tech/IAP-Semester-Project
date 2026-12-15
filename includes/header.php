<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = !empty($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Student Information Management Portal</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrapper">
        <a class="brand" href="index.php">Dept. Portal</a>
        <nav class="nav-menu" aria-label="Primary Navigation">
            <a href="index.php">Home</a>
            <a href="index.php#programmes">Programmes</a>
            <a href="index.php#enquiry">Enquiries</a>
            <?php if ($isLoggedIn): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="students.php">Student Records</a>
                <a class="btn-nav" href="logout.php">Logout</a>
            <?php else: ?>
                <a href="register.php">Register</a>
                <a class="btn-nav" href="login.php">Login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">