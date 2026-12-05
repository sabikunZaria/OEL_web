<?php
require 'includes/db.php';
require 'includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SESSION['role'] !== 'student') {
    http_response_code(405);
    die('Invalid request.');
}

$eventId = (int)($_POST['event_id'] ?? 0);

// user_id comes from the session, never from the form,
// so a student can only cancel their own registration
$stmt = $pdo->prepare('DELETE FROM registrations WHERE user_id = ? AND event_id = ?');
$stmt->execute([$_SESSION['user_id'], $eventId]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Your registration has been cancelled.');
} else {
    flash('error', 'No such registration found.');
}

header('Location: ' . BASE_URL . '/dashboard.php');
exit;