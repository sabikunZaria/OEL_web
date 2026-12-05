<?php
require '../includes/db.php';
require '../includes/auth.php';
require_admin();

$pageTitle = 'Volunteer Requests';
require '../includes/header.php';

$rows = $pdo->query(
    "SELECT r.id, r.status, r.registered_at,
            u.name, u.email,
            e.title, e.start_time, e.volunteer_slots,
            (SELECT COUNT(*) FROM registrations x
             WHERE x.event_id = e.id AND x.type = 'volunteer' AND x.status = 'approved') AS vol_taken
     FROM registrations r
     JOIN users u  ON u.id = r.user_id
     JOIN events e ON e.id = r.event_id
     WHERE r.type = 'volunteer'
     ORDER BY FIELD(r.status, 'pending', 'approved', 'rejected'), e.start_time ASC"
)->fetchAll();
?>

<h1>Volunteer Requests</h1>

<?php if (!$rows): ?>
    <p>No volunteer applications yet.</p>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead>
        <tr><th>Applicant</th><th>Event</th><th>Slots filled</th><th>Applied</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['name']) ?><br>
                <small><?= htmlspecialchars($r['email']) ?></small></td>
            <td><?= htmlspecialchars($r['title']) ?><br>
                <small><?= date('d M Y, g:i A', strtotime($r['start_time'])) ?></small></td>
            <td><?= (int)$r['vol_taken'] ?> / <?= (int)$r['volunteer_slots'] ?></td>
            <td><?= date('d M Y', strtotime($r['registered_at'])) ?></td>
            <td>
                <?php if ($r['status'] === 'pending'): ?>
                    <span class="badge badge-pending">Pending</span>
                <?php elseif ($r['status'] === 'approved'): ?>
                    <span class="badge">Approved</span>
                <?php else: ?>
                    <span class="badge badge-rejected">Rejected</span>
                <?php endif; ?>
            </td>
            <td class="actions">
                <?php if ($r['status'] === 'pending'): ?>
                    <form method="post" action="<?= BASE_URL ?>/admin/volunteer_action.php">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button class="btn" type="submit">Approve</button>
                    </form>
                    <form method="post" action="<?= BASE_URL ?>/admin/volunteer_action.php"
                          class="confirm-form" data-confirm="Reject this application?">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <button class="btn btn-danger" type="submit">Reject</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require '../includes/footer.php'; ?>