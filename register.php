<?php
require 'includes/db.php';
require 'includes/auth.php';
require 'includes/config.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $adminCode = trim($_POST['admin_code'] ?? '');

    if ($name === '')                              $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($password) < 8)                     $errors[] = 'Password must be at least 8 characters.';
    if ($adminCode !== '' && !hash_equals(ADMIN_CODE, $adminCode)) {
    $errors[] = 'Invalid admin access code.';
}
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'That email is already registered.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = ($adminCode !== '') ? 'admin' : 'student';
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, $hash, $role]);
        header('Location: ' . BASE_URL . '/login.php?registered=1');
        exit;
    }
}
?>
<?php
$pageTitle = 'Register';
require 'includes/header.php';
?>
    <h1>Create an account</h1>

    <?php foreach ($errors as $e): ?>
        <p class="error"><?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>

    <form method="post">
        <label>Name <input type="text" name="name" required
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"></label>
        <label>Email <input type="email" name="email" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></label>
        <label>Password <input type="password" name="password" required minlength="8"></label>
        <label>Admin access code (optional)
        <input type="password" name="admin_code" autocomplete="off"></label>
        <button type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Log in</a></p>
<?php require 'includes/footer.php'; ?>
