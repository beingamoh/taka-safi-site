<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
if ($user['role'] === 'admin') redirect('admin/index.php');

$st = db()->prepare('SELECT r.reference_code, r.category, r.submitted_at, r.current_status, l.location_name
    FROM reports r JOIN locations l ON l.location_id = r.location_id
    WHERE r.user_id = ? ORDER BY r.submitted_at DESC');
$st->execute([$user['user_id']]);
$rows = $st->fetchAll();
render_header('My reports', 'mine');
?>
<h1>My reports</h1>
<?php if (!$rows): ?>
  <p class="empty">You have not sent any reports yet. <a href="<?= e(url('report.php')) ?>">Report uncollected waste</a></p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Reference</th><th>Area</th><th>Problem</th><th>Sent</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= e(url('report-view.php?ref=' . urlencode($r['reference_code']))) ?>"><?= e($r['reference_code']) ?></a></td>
      <td><?= e($r['location_name']) ?></td>
      <td><?= e($r['category']) ?></td>
      <td><?= e(fmt_dt($r['submitted_at'])) ?></td>
      <td><?= status_badge($r['current_status']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php render_footer();
