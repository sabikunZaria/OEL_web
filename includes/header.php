<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Campus Events';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="<?= (is_logged_in() && $_SESSION['role'] === 'admin') ? 'admin-layout' : '' ?>">
<nav class="navbar">
    <a class="brand" href="<?= BASE_URL ?>/index.php">Campus Events</a>
    <a href="<?= BASE_URL ?>/admin/volunteers.php">Volunteer Requests</a>
    <div class="nav-links">
        <a href="<?= BASE_URL ?>/index.php">Home</a>
        <?php if (is_logged_in()): ?>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/events.php">Manage Events</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/dashboard.php">My Registrations</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/logout.php">Logout (<?= htmlspecialchars($_SESSION['name']) ?>)</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/login.php">Login</a>
            <a href="<?= BASE_URL ?>/register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
    <?php if (!empty($_SESSION['flash'])): ?>
    <p class="<?= $_SESSION['flash']['type'] ?>"><?= htmlspecialchars($_SESSION['flash']['msg']) ?></p>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>