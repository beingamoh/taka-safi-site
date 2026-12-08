<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
$ref = (string)($_GET['ref'] ?? '');

// A resident can only open their own report. Anything else gets the same "denied" answer.
$st = db()->prepare('SELECT r.*, l.location_name FROM reports r JOIN locations l ON l.location_id = r.location_id
                     WHERE r.reference_code = ? AND r.user_id = ?');
$st->execute([$ref, $user['user_id']]);
$r = $st->fetch();
if (!$r) {
    if ($user['role'] === 'admin') {
        $a = db()->prepare('SELECT report_id FROM reports WHERE reference_code = ?'); $a->execute([$ref]);
        if ($row = $a->fetch()) redirect('admin/report.php?id=' . (int)$row['report_id']);
    }
    http_response_code(403);
    render_header('Access denied');
    echo '<h1>Access denied</h1><p class="empty">This report does not exist or does not belong to your account. <a href="' . e(url('my-reports.php')) . '">Go to My reports</a></p>';
    render_footer();
    exit;
}
$h = db()->prepare('SELECT h.*, u.name AS admin_name FROM report_status_history h LEFT JOIN users u ON u.user_id = h.updated_by
                    WHERE h.report_id = ? ORDER BY h.updated_at DESC, h.history_id DESC');
$h->execute([$r['report_id']]);
$history = $h->fetchAll();

render_header('Report ' . $r['reference_code'], 'mine');
?>
<p><a href="<?= e(url('my-reports.php')) ?>">Back to My reports</a></p>
<h1>Report <button type="button" class="ref-copy" data-copy="<?= e($r['reference_code']) ?>" title="Copy reference number"><?= e($r['reference_code']) ?> <span aria-hidden="true">📋</span></button></h1>
<?php $idx = array_search($r['current_status'], STATUSES, true); ?>
<ol class="stepper" aria-label="Report progress">
<?php foreach (STATUSES as $i => $stn): ?>
  <li class="<?= $i < $idx ? 'done' : ($i === $idx ? 'now' : '') ?>"><span class="dot"><?= $i < $idx ? '✓' : $i + 1 ?></span><span class="lbl"><?= e($stn) ?></span></li>
<?php endforeach; ?>
</ol>
<dl class="facts">
  <div><dt>Area</dt><dd><?= e($r['location_name']) ?></dd></div>
  <div><dt>Problem</dt><dd><?= e($r['category']) ?></dd></div>
  <div><dt>Sent</dt><dd><?= e(fmt_dt($r['submitted_at'])) ?></dd></div>
</dl>
<h2>What you reported</h2>
<p class="quote"><?= nl2br(e($r['description'])) ?></p>

<h2>Progress</h2>
<ol class="timeline">
<?php foreach ($history as $x): ?>
  <li>
    <div><?= status_badge($x['status']) ?> <time><?= e(fmt_dt($x['updated_at'])) ?></time></div>
    <?php if ($x['action_note']): ?><p><?= e($x['action_note']) ?></p><?php endif; ?>
  </li>
<?php endforeach; ?>
</ol>
<?php render_footer();
