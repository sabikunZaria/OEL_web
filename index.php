<?php
require 'includes/db.php';
$pageTitle = 'Upcoming Events';
require 'includes/header.php';

// Upcoming events with how many seats are taken
$sql = "SELECT e.*,
               COALESCE(SUM(r.type = 'attendee'), 0) AS taken,
               COALESCE(SUM(r.type = 'volunteer' AND r.status = 'approved'), 0) AS vol_taken
        FROM events e
        LEFT JOIN registrations r ON r.event_id = e.id
        WHERE e.end_time > NOW()
        GROUP BY e.id
        ORDER BY e.start_time ASC";
$events = $pdo->query($sql)->fetchAll();

// This student's registrations, keyed by event id
$mine = [];
if (is_logged_in()) {
    $stmt = $pdo->prepare('SELECT event_id, type, status FROM registrations WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    foreach ($stmt->fetchAll() as $row) {
        $mine[$row['event_id']] = $row;
    }
}

// Which events has the current student already registered for?
$myEvents = [];
if (is_logged_in()) {
    $stmt = $pdo->prepare('SELECT event_id FROM registrations WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $myEvents = array_column($stmt->fetchAll(), 'event_id');
}
?>

<h1>Upcoming Events</h1>

<?php if (!$events): ?>
    <p>No upcoming events right now. Check back soon!</p>
<?php endif; ?>

<div class="event-grid">
<?php foreach ($events as $e):
    $left    = $e['capacity'] - $e['taken'];
    $volLeft = $e['volunteer_slots'] - $e['vol_taken'];
    $my      = $mine[$e['id']] ?? null;
?>
    <article class="event-card">
        <h2><?= htmlspecialchars($e['title']) ?></h2>
        <p class="meta">
            <?= date('D, d M Y, g:i A', strtotime($e['start_time'])) ?>
            &ndash; <?= date('g:i A', strtotime($e['end_time'])) ?><br>
            <?= htmlspecialchars($e['venue']) ?>
        </p>
        <p><?= nl2br(htmlspecialchars($e['description'])) ?></p>
                <p class="seats"><?= $left > 0 ? "$left seats left" : 'Event full' ?></p>

        <?php if ($e['volunteer_slots'] > 0): ?>
            <p class="vol-note">
                Volunteers needed: <?= max($volLeft, 0) ?> of <?= (int)$e['volunteer_slots'] ?> spots open
            </p>
        <?php endif; ?>

        <?php if (!is_logged_in()): ?>
            <a class="btn" href="<?= BASE_URL ?>/login.php">Log in to register</a>

        <?php elseif ($_SESSION['role'] === 'student'): ?>
            <?php if ($my && $my['type'] === 'attendee'): ?>
                <span class="badge">Registered</span>

            <?php elseif ($my && $my['type'] === 'volunteer'): ?>
                <?php if ($my['status'] === 'pending'): ?>
                    <span class="badge badge-pending">Volunteer: awaiting approval</span>
                <?php elseif ($my['status'] === 'approved'): ?>
                    <span class="badge">Volunteer: approved</span>
                <?php else: ?>
                    <span class="badge badge-rejected">Volunteer: not selected</span>
                <?php endif; ?>

            <?php else: ?>
                <?php if ($left > 0): ?>
                    <form method="post" action="<?= BASE_URL ?>/event_register.php">
                        <input type="hidden" name="event_id" value="<?= (int)$e['id'] ?>">
                        <input type="hidden" name="type" value="attendee">
                        <button class="btn" type="submit">Register</button>
                    </form>
                <?php endif; ?>
                <?php if ($e['volunteer_slots'] > 0 && $volLeft > 0): ?>
                    <form method="post" action="<?= BASE_URL ?>/event_register.php">
                        <input type="hidden" name="event_id" value="<?= (int)$e['id'] ?>">
                        <input type="hidden" name="type" value="volunteer">
                        <button class="btn btn-outline" type="submit">Apply to volunteer</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</div>

<?php require 'includes/footer.php'; ?>