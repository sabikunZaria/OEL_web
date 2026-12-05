<?php
require '../includes/db.php';
require '../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Invalid request.');
}

$id     = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

function back_to_list(string $type, string $msg): void {
    flash($type, $msg);
    header('Location: ' . BASE_URL . '/admin/volunteers.php');
    exit;
}

if (!in_array($action, ['approve', 'reject'], true)) {
    back_to_list('error', 'Unknown action.');
}
$newStatus = '';
try {
    $pdo->beginTransaction();

    // Lock the application and its event while we decide
    $stmt = $pdo->prepare(
        "SELECT r.event_id, r.status, e.volunteer_slots
         FROM registrations r
         JOIN events e ON e.id = r.event_id
         WHERE r.id = ? AND r.type = 'volunteer'
         FOR UPDATE"
    );
    $stmt->execute([$id]);
    $app = $stmt->fetch();

    if (!$app) {
        $pdo->rollBack();
        back_to_list('error', 'Application not found.');
    }
    if ($app['status'] !== 'pending') {
        $pdo->rollBack();
        back_to_list('error', 'This application has already been reviewed.');
    }

    if ($action === 'approve') {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM registrations
             WHERE event_id = ? AND type = 'volunteer' AND status = 'approved'"
        );
        $stmt->execute([$app['event_id']]);
        if ((int)$stmt->fetchColumn() >= (int)$app['volunteer_slots']) {
            $pdo->rollBack();
            back_to_list('error', 'All volunteer slots for this event are already filled.');
        }
        $newStatus = 'approved';
    } else {
        $newStatus = 'rejected';
    }

    $stmt = $pdo->prepare('UPDATE registrations SET status = ? WHERE id = ?');
    $stmt->execute([$newStatus, $id]);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    back_to_list('error', 'Could not update the application.');
}

back_to_list('success', 'Application ' . $newStatus . '.');