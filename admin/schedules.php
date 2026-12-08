<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$pdo = db();
$locs = locations();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'save';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM schedules WHERE schedule_id = ?')->execute([(int)($_POST['schedule_id'] ?? 0)]);
        flash('ok', 'Schedule removed.');
        redirect('admin/schedules.php');
    }
    $sid = (int)($_POST['schedule_id'] ?? 0);
    $loc = (int)($_POST['location_id'] ?? 0);
    $day = (string)($_POST['collection_day'] ?? '');
    $freq = trim((string)($_POST['frequency'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));
    if (!in_array($loc, array_column($locs, 'location_id'), true)) $errors[] = 'Choose an area.';
    if (!in_array($day, DAYS, true)) $errors[] = 'Choose a collection day.';
    if ($freq === '' || mb_strlen($freq) > 40) $errors[] = 'Enter how often waste is collected, for example Weekly.';
    if (mb_strlen($notes) > 255) $errors[] = 'Keep notes under 255 characters.';
    if (!$errors) {
        $now = date('Y-m-d H:i:s');
        if ($sid) {
            $pdo->prepare('UPDATE schedules SET location_id=?, collection_day=?, frequency=?, notes=?, updated_by=?, updated_at=? WHERE schedule_id=?')
                ->execute([$loc, $day, $freq, $notes ?: null, $admin['user_id'], $now, $sid]);
        } else {
            $pdo->prepare('INSERT INTO schedules (location_id, collection_day, frequency, notes, updated_by, updated_at) VALUES (?,?,?,?,?,?)')
                ->execute([$loc, $day, $freq, $notes ?: null, $admin['user_id'], $now]);
        }
        flash('ok', 'Schedule saved.');
        redirect('admin/schedules.php');
    }
}

$edit = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM schedules WHERE schedule_id = ?'); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT s.*, l.location_name FROM schedules s JOIN locations l ON l.location_id = s.location_id
    ORDER BY l.location_name, FIELD(s.collection_day, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")')->fetchAll();

render_header('Manage schedules', 'admin-schedules');
?>
<h1>Manage schedules</h1>
<?php foreach ($errors as $m): ?><div class="flash err" role="alert"><?= e($m) ?></div><?php endforeach; ?>

<form method="post" class="form wide">
  <?= csrf_field() ?>
  <input type="hidden" name="schedule_id" value="<?= (int)($edit['schedule_id'] ?? 0) ?>">
  <h2><?= $edit ? 'Edit schedule' : 'Add a schedule' ?></h2>
  <div class="grid2">
    <div><label for="location_id">Area</label>
      <select id="location_id" name="location_id">
        <?php foreach ($locs as $l): ?><option value="<?= (int)$l['location_id'] ?>" <?= ($edit['location_id'] ?? 0) == $l['location_id'] ? 'selected' : '' ?>><?= e($l['location_name']) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="collection_day">Collection day</label>
      <select id="collection_day" name="collection_day">
        <?php foreach (DAYS as $d): ?><option <?= ($edit['collection_day'] ?? '') === $d ? 'selected' : '' ?>><?= $d ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="frequency">Frequency</label>
      <input id="frequency" name="frequency" value="<?= e($edit['frequency'] ?? 'Weekly') ?>" maxlength="40"></div>
    <div><label for="notes">Notes</label>
      <input id="notes" name="notes" value="<?= e($edit['notes'] ?? '') ?>" maxlength="255"></div>
  </div>
  <button class="btn"><?= $edit ? 'Save changes' : 'Add schedule' ?></button>
  <?php if ($edit): ?><a href="schedules.php">Cancel</a><?php endif; ?>
</form>

<h2>Current schedules</h2>
<div class="table-wrap">
<table>
  <thead><tr><th>Area</th><th>Day</th><th>Frequency</th><th>Notes</th><th>Updated</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['location_name']) ?></td><td><?= e($r['collection_day']) ?></td><td><?= e($r['frequency']) ?></td>
      <td><?= e($r['notes'] ?? '') ?></td><td><?= e(date('j M Y', strtotime($r['updated_at']))) ?></td>
      <td class="row-actions">
        <a href="schedules.php?edit=<?= (int)$r['schedule_id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Remove this schedule?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="schedule_id" value="<?= (int)$r['schedule_id'] ?>">
          <button class="link-btn">Remove</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php render_footer();
