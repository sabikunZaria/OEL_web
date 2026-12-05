<?php
require 'includes/db.php';
require 'includes/auth.php';
require_login();

// Only students may register, and only through a form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SESSION['role'] !== 'student') {
    http_response_code(405);
    die('Invalid request.');
}

$userId  = $_SESSION['user_id'];
$eventId = (int)($_POST['event_id'] ?? 0);
$confirm = isset($_POST['confirm']);
// Only two valid values; anything else is treated as a normal attendee registration
$type = (($_POST['type'] ?? '') === 'volunteer') ? 'volunteer' : 'attendee';

function back(string $type, string $msg): void {
    flash($type, $msg);
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// 1. Does the event exist and is it still upcoming?
$stmt = $pdo->prepare('SELECT * FROM events WHERE id = ? AND end_time > NOW()');
$stmt->execute([$eventId]);
$event = $stmt->fetch();
if (!$event) back('error', 'That event is not available.');
if ($type === 'volunteer' && (int)$event['volunteer_slots'] <= 0) {
    back('error', 'This event is not recruiting volunteers.');
}
// 2. Already registered?
$stmt = $pdo->prepare('SELECT 1 FROM registrations WHERE user_id = ? AND event_id = ?');
$stmt->execute([$userId, $eventId]);
if ($stmt->fetch()) back('error', 'You are already registered for this event.');

// 3. Schedule clash check:
//    two events overlap when new.start < existing.end AND new.end > existing.start
$stmt = $pdo->prepare(
    "SELECT e.title, e.start_time, e.end_time
     FROM registrations r
     JOIN events e ON e.id = r.event_id
     WHERE r.user_id = ? AND r.status <> 'rejected'
       AND e.start_time < ? AND e.end_time > ?"
);
$stmt->execute([$userId, $event['end_time'], $event['start_time']]);
$clashes = $stmt->fetchAll();

// If there is a clash and the student has not confirmed, show a warning page
if ($clashes && !$confirm) {
    $pageTitle = 'Schedule Clash';
    require 'includes/header.php';
    ?>
    <h1>Schedule clash detected</h1>
    <p><strong><?= htmlspecialchars($event['title']) ?></strong> overlaps with:</p>
    <ul>
        <?php foreach ($clashes as $c): ?>
            <li>
                <?= htmlspecialchars($c['title']) ?>
                (<?= date('d M, g:i A', strtotime($c['start_time'])) ?>
                &ndash; <?= date('g:i A', strtotime($c['end_time'])) ?>)
            </li>
        <?php endforeach; ?>
    </ul>
    <form method="post">
        <input type="hidden" name="event_id" value="<?= (int)$eventId ?>">
        <input type="hidden" name="confirm" value="1">
        <button class="btn" type="submit">Register anyway</button>
        <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
        <a class="btn" href="<?= BASE_URL ?>/index.php">Cancel</a>
    </form>
    <?php
    require 'includes/footer.php';
    exit;
}

// 4. Insert inside a transaction, re-checking capacity while the event row is locked
try {
    $pdo->beginTransaction();

    // Lock the event row so two simultaneous requests can't both take the last place
    $stmt = $pdo->prepare('SELECT capacity, volunteer_slots FROM events WHERE id = ? FOR UPDATE');
    $stmt->execute([$eventId]);
    $limits = $stmt->fetch();

    if ($type === 'attendee') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND type = 'attendee'");
        $stmt->execute([$eventId]);
        if ((int)$stmt->fetchColumn() >= (int)$limits['capacity']) {
            $pdo->rollBack();
            back('error', 'Sorry, this event is now full.');
        }
        $status = 'approved';       // attendees are confirmed immediately
    } else {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM registrations
             WHERE event_id = ? AND type = 'volunteer' AND status = 'approved'"
        );
        $stmt->execute([$eventId]);
        if ((int)$stmt->fetchColumn() >= (int)$limits['volunteer_slots']) {
            $pdo->rollBack();
            back('error', 'All volunteer spots for this event are filled.');
        }
        $status = 'pending';        // volunteers wait for admin approval
    }

    $stmt = $pdo->prepare(
        'INSERT INTO registrations (user_id, event_id, type, status) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $eventId, $type, $status]);
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    back('error', 'Could not complete registration. Please try again.');
}

if ($type === 'volunteer') {
    back('success', 'Your volunteer application for ' . $event['title'] . ' was sent. An admin will review it.');
}
back('success', 'You are registered for ' . $event['title'] . '.');