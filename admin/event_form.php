<?php
require '../includes/db.php';
require '../includes/auth.php';
require_admin();

$event = ['title' => '', 'description' => '', 'venue' => '',
          'start_time' => '', 'end_time' => '', 'capacity' => '',
          'volunteer_slots' => 0];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$event = ['title' => '', 'description' => '', 'venue' => '',
          'start_time' => '', 'end_time' => '', 'capacity' => ''];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([$id]);
    $event = $stmt->fetch();
    if (!$event) {
        http_response_code(404);
        die('Event not found.');
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $venue    = trim($_POST['venue'] ?? '');
    $start    = $_POST['start_time'] ?? '';
    $end      = $_POST['end_time'] ?? '';
    $capacity = (int)($_POST['capacity'] ?? 0);
    $volunteerSlots = (int)($_POST['volunteer_slots'] ?? 0);

    $s = DateTime::createFromFormat('Y-m-d\TH:i', $start);
    $e = DateTime::createFromFormat('Y-m-d\TH:i', $end);

    if ($title === '')  $errors[] = 'Title is required.';
    if ($venue === '')  $errors[] = 'Venue is required.';
    if (!$s || !$e)     $errors[] = 'Enter valid start and end times.';
    elseif ($e <= $s)   $errors[] = 'End time must be after start time.';
    if ($capacity < 1)  $errors[] = 'Capacity must be at least 1.';

    // When editing, capacity cannot drop below the seats already taken
   if ($volunteerSlots < 0) $errors[] = 'Volunteer slots cannot be negative.';

if ($id) {
    // Seats taken by attendees only
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM registrations WHERE event_id = ? AND type = 'attendee'"
    );
    $stmt->execute([$id]);
    $taken = (int)$stmt->fetchColumn();
    if ($capacity >= 1 && $capacity < $taken) {
        $errors[] = "Capacity cannot be below the $taken attendees already registered.";
    }

    // Approved volunteers only
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM registrations
         WHERE event_id = ? AND type = 'volunteer' AND status = 'approved'"
    );
    $stmt->execute([$id]);
    $approvedVols = (int)$stmt->fetchColumn();
    if ($volunteerSlots < $approvedVols) {
        $errors[] = "Volunteer slots cannot be below the $approvedVols volunteers already approved.";
    }
}

    if (!$errors) {
        $startSql = $s->format('Y-m-d H:i:s');
        $endSql   = $e->format('Y-m-d H:i:s');

        if ($id) {
            $stmt = $pdo->prepare(
    'UPDATE events SET title=?, description=?, venue=?, start_time=?, end_time=?, capacity=?, volunteer_slots=?
     WHERE id=?'
);
    $stmt->execute([$title, $desc, $venue, $startSql, $endSql, $capacity, $volunteerSlots, $id]);
            flash('success', 'Event updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO events (title, description, venue, start_time, end_time, capacity, volunteer_slots, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$title, $desc, $venue, $startSql, $endSql, $capacity, $volunteerSlots, $_SESSION['user_id']]);
            flash('success', 'Event created.');
        }
        header('Location: ' . BASE_URL . '/admin/events.php');
        exit;
    }

    // Validation failed: keep what the admin typed
 $event = ['title' => $title, 'description' => $desc, 'venue' => $venue,
          'start_time' => $start, 'end_time' => $end, 'capacity' => $capacity,
          'volunteer_slots' => $volunteerSlots];
          }
$pageTitle = $id ? 'Edit Event' : 'Add Event';
require '../includes/header.php';

function dt_value($v) {
    return $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
}
?>

<h1><?= $id ? 'Edit event' : 'Add new event' ?></h1>

<?php foreach ($errors as $err): ?>
    <p class="error"><?= htmlspecialchars($err) ?></p>
<?php endforeach; ?>

<form method="post">
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <label>Title
        <input type="text" name="title" required maxlength="150"
               value="<?= htmlspecialchars($event['title']) ?>"></label>
    <label>Description
        <textarea name="description" rows="4"><?= htmlspecialchars($event['description']) ?></textarea></label>
    <label>Venue
        <input type="text" name="venue" required maxlength="100"
               value="<?= htmlspecialchars($event['venue']) ?>"></label>
    <label>Starts
        <input type="datetime-local" name="start_time" required
               value="<?= htmlspecialchars(dt_value($event['start_time'])) ?>"></label>
    <label>Ends
        <input type="datetime-local" name="end_time" required
               value="<?= htmlspecialchars(dt_value($event['end_time'])) ?>"></label>
    <label>Capacity
        <input type="number" name="capacity" required min="1"
               value="<?= htmlspecialchars((string)$event['capacity']) ?>"></label>
        <label>Volunteer slots needed (0 = no volunteers)
    <input type="number" name="volunteer_slots" min="0"
           value="<?= (int)$event['volunteer_slots'] ?>"></label>
    <button class="btn" type="submit"><?= $id ? 'Save changes' : 'Create event' ?></button>
    <a class="btn" href="<?= BASE_URL ?>/admin/events.php">Cancel</a>
</form>

<?php require '../includes/footer.php'; ?>