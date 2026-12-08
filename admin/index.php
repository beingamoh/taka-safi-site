<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require_admin();

$area = (int)($_GET['area'] ?? 0);
$status = (string)($_GET['status'] ?? '');
$from = (string)($_GET['from'] ?? '');
$to = (string)($_GET['to'] ?? '');

$where = []; $p = [];
if ($area) { $where[] = 'r.location_id = ?'; $p[] = $area; }
if (in_array($status, STATUSES, true)) { $where[] = 'r.current_status = ?'; $p[] = $status; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 'r.submitted_at >= ?'; $p[] = $from . ' 00:00:00'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $where[] = 'r.submitted_at <= ?'; $p[] = $to . ' 23:59:59'; }

$sql = 'SELECT r.report_id, r.reference_code, r.category, r.submitted_at, r.current_status, l.location_name, u.name
        FROM reports r JOIN locations l ON l.location_id = r.location_id JOIN users u ON u.user_id = r.user_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY r.submitted_at DESC LIMIT 200';
$st = db()->prepare($sql); $st->execute($p); $rows = $st->fetchAll();

$counts = db()->query('SELECT current_status, COUNT(*) c FROM reports GROUP BY current_status')->fetchAll(PDO::FETCH_KEY_PAIR);
$byArea = db()->query('SELECT l.location_name, COUNT(r.report_id) total, SUM(r.current_status NOT IN ("Resolved","Closed")) open_n
    FROM locations l LEFT JOIN reports r ON r.location_id = l.location_id WHERE l.active = 1 GROUP BY l.location_id ORDER BY l.location_name')->fetchAll();
$maxArea = max(1, ...array_map(fn($a) => (int)$a['total'], $byArea));
$sumAll = array_sum(array_map('intval', $counts));
render_header('Report queue', 'admin');
?>
<h1>Report queue</h1>
<ul class="counts">
  <li class="count-all"><a href="index.php"><strong><?= $sumAll ?></strong> All reports</a></li>
  <?php foreach (STATUSES as $s): ?>
    <li class="<?= e(status_class($s)) ?>"><a href="?status=<?= urlencode($s) ?>"><strong><?= (int)($counts[$s] ?? 0) ?></strong> <?= e($s) ?></a></li>
  <?php endforeach; ?>
</ul>
<section class="panel">
  <h2>Reports by area</h2>
  <?php foreach ($byArea as $a): ?>
    <div class="bar-row">
      <span class="bar-name"><?= e($a['location_name']) ?></span>
      <span class="bar-track"><span class="bar-fill" style="--w:<?= round(((int)$a['total'] / $maxArea) * 100) ?>%"></span></span>
      <span class="bar-val"><?= (int)$a['total'] ?> total, <?= (int)$a['open_n'] ?> open</span>
    </div>
  <?php endforeach; ?>
</section>

<form method="get" class="filters">
  <div><label for="area">Area</label>
    <select name="area" id="area"><option value="0">All areas</option>
      <?php foreach (locations() as $l): ?><option value="<?= (int)$l['location_id'] ?>" <?= $area === (int)$l['location_id'] ? 'selected' : '' ?>><?= e($l['location_name']) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="status">Status</label>
    <select name="status" id="status"><option value="">All statuses</option>
      <?php foreach (STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="from">From</label><input type="date" name="from" id="from" value="<?= e($from) ?>"></div>
  <div><label for="to">To</label><input type="date" name="to" id="to" value="<?= e($to) ?>"></div>
  <div class="f-actions"><button class="btn small">Apply filters</button> <a href="index.php">Clear</a></div>
</form>

<?php if (!$rows): ?>
  <p class="empty">No reports match these filters.</p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Reference</th><th>Area</th><th>Problem</th><th>Resident</th><th>Sent</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="report.php?id=<?= (int)$r['report_id'] ?>"><?= e($r['reference_code']) ?></a></td>
      <td><?= e($r['location_name']) ?></td>
      <td><?= e($r['category']) ?></td>
      <td><?= e($r['name']) ?></td>
      <td><?= e(fmt_dt($r['submitted_at'])) ?></td>
      <td><?= status_badge($r['current_status']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php render_footer();
