<?php
require 'includes/db.php';
require 'includes/auth.php';
require_login();

if ($_SESSION['role'] === 'admin') {
    header('Location: ' . BASE_URL . '/admin/events.php');
    exit;
}

$pageTitle = 'My Registrations';
require 'includes/header.php';

$stmt = $pdo->prepare(
    'SELECT e.id, e.title, e.venue, e.start_time, e.end_time,
            r.registered_at, r.type, r.status
     FROM registrations r
     JOIN events e ON e.id = r.event_id
     WHERE r.user_id = ?
     ORDER BY e.start_time ASC'
);

$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll();
?>

<h1>My Registrations</h1>

<?php if (!$rows): ?>
    <p>You have not registered for any events yet.
       <a href="<?= BASE_URL ?>/index.php">Browse upcoming events</a>.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Event</th><th>Role</th><th>When</th><th>Venue</th><th>Registered on</th><th></th></tr>        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td>
                    <?php if ($r['type'] === 'attendee'): ?>
                        <span class="badge">Attendee</span>
                    <?php elseif ($r['status'] === 'pending'): ?>
                        <span class="badge badge-pending">Volunteer: pending</span>
                    <?php elseif ($r['status'] === 'approved'): ?>
                        <span class="badge">Volunteer: approved</span>
                    <?php else: ?>
                        <span class="badge badge-rejected">Volunteer: not selected</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?= date('d M Y, g:i A', strtotime($r['start_time'])) ?>
                    &ndash; <?= date('g:i A', strtotime($r['end_time'])) ?>
                </td>
                <td><?= htmlspecialchars($r['venue']) ?></td>
                <td><?= date('d M Y', strtotime($r['registered_at'])) ?></td>
                <td>
                    <form method="post" action="<?= BASE_URL ?>/event_cancel.php"
                          class="confirm-form" data-confirm="Cancel your registration?">
                        <input type="hidden" name="event_id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-danger" type="submit">
                            <?= $r['type'] === 'volunteer' ? 'Withdraw' : 'Cancel' ?>
                        </button>                    
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>