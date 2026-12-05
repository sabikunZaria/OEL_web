<?php
require '../includes/db.php';
require '../includes/auth.php';
require_admin();

$pageTitle = 'Manage Events';
require '../includes/header.php';

$events = $pdo->query(
    'SELECT e.*, COUNT(r.id) AS taken
     FROM events e
     LEFT JOIN registrations r ON r.event_id = e.id
     GROUP BY e.id
     ORDER BY e.start_time DESC'
)->fetchAll();
?>

<h1>Manage Events</h1>
<p><a class="btn" href="<?= BASE_URL ?>/admin/event_form.php">+ Add new event</a></p>

<?php if (!$events): ?>
    <p>No events yet.</p>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr><th>Title</th><th>When</th><th>Venue</th><th>Registered</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($events as $e): ?>
        <tr>
            <td><?= htmlspecialchars($e['title']) ?></td>
            <td>
                <?= date('d M Y, g:i A', strtotime($e['start_time'])) ?>
                &ndash; <?= date('g:i A', strtotime($e['end_time'])) ?>
            </td>
            <td><?= htmlspecialchars($e['venue']) ?></td>
            <td><?= (int)$e['taken'] ?> / <?= (int)$e['capacity'] ?></td>
            <td class="actions">
                <a class="btn" href="<?= BASE_URL ?>/admin/event_form.php?id=<?= (int)$e['id'] ?>">Edit</a>
                <form method="post" action="<?= BASE_URL ?>/admin/event_delete.php"
                      class="confirm-form"
                      data-confirm="Delete this event? All its registrations will be removed.">
                    <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require '../includes/footer.php'; ?>