<?php
require '../includes/db.php';
require '../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Invalid request.');
}

$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
$stmt->execute([$id]);

flash($stmt->rowCount() ? 'success' : 'error',
      $stmt->rowCount() ? 'Event deleted.' : 'Event not found.');

header('Location: ' . BASE_URL . '/admin/events.php');
exit;