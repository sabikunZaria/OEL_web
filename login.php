<?php
require 'includes/db.php';
require 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];

        $dest = $user['role'] === 'admin' ? '/admin/events.php' : '/dashboard.php';
        header('Location: ' . BASE_URL . $dest);
        exit;
    }
    $error = 'Invalid email or password.';
}
?>
<?php
$pageTitle = 'Login';
require 'includes/header.php';
?>
<body>
    <h1>Log in</h1>

    <?php if (isset($_GET['registered'])): ?>
        <p class="success">Account created. Please log in.</p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <label>Email <input type="email" name="email" required></label>
        <label>Password <input type="password" name="password" required></label>
        <button type="submit">Log in</button>
    </form>
    <p>No account? <a href="register.php">Register</a></p>
</body>
<?php require 'includes/footer.php'; ?>
</html>