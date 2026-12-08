<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$locs = locations();
$sel = (int)($_GET['area'] ?? 0);
$sql = 'SELECT l.location_name, s.collection_day, s.frequency, s.notes, s.updated_at
        FROM schedules s JOIN locations l ON l.location_id = s.location_id WHERE l.active = 1';
$params = [];
if ($sel) { $sql .= ' AND l.location_id = ?'; $params[] = $sel; }
$sql .= ' ORDER BY l.location_name, FIELD(s.collection_day, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")';
$st = db()->prepare($sql); $st->execute($params); $rows = $st->fetchAll();

render_header('Collection schedules', 'schedules');
?>
<h1>Collection schedules</h1>
<form method="get" class="inline-form">
  <label for="area">Area</label>
  <select name="area" id="area" onchange="this.form.submit()">
    <option value="0">All four areas</option>
    <?php foreach ($locs as $l): ?>
      <option value="<?= (int)$l['location_id'] ?>" <?= $sel === (int)$l['location_id'] ? 'selected' : '' ?>><?= e($l['location_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <noscript><button class="btn small">Show</button></noscript>
</form>

<?php if (!$rows): ?>
  <p class="empty">No schedule is available for this area yet. Check again later or contact the service provider.</p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Area</th><th>Collection day</th><th>Frequency</th><th>Notes</th><th>Last updated</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['location_name']) ?></td>
      <td><?= e($r['collection_day']) ?></td>
      <td><?= e($r['frequency']) ?></td>
      <td><?= e($r['notes'] ?? '') ?></td>
      <td><?= e(date('j M Y', strtotime($r['updated_at']))) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php render_footer();
