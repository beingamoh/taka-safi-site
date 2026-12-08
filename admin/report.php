<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$admin = require_admin();
$id = (int)($_GET['id'] ?? 0);

$load = function () use ($id) {
    $st = db()->prepare('SELECT r.*, l.location_name, u.name AS resident, u.contact FROM reports r
        JOIN locations l ON l.location_id = r.location_id JOIN users u ON u.user_id = r.user_id WHERE r.report_id = ?');
    $st->execute([$id]);
    return $st->fetch();
};
$r = $load();
if (!$r) { http_response_code(404); render_header('Not found'); echo '<h1>Report not found</h1><p><a href="index.php">Back to the queue</a></p>'; render_footer(); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = (string)($_POST['status'] ?? '');
    $note = trim((string)($_POST['note'] ?? ''));
    if (!in_array($new, STATUSES, true)) $error = 'Choose a valid status.';
    elseif (mb_strlen($note) > 300) $error = 'Keep the action note under 300 characters.';
    elseif ($new === $r['current_status'] && $note === '') $error = 'Change the status or add a note before saving.';
    else {
        $pdo = db(); $now = date('Y-m-d H:i:s');
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE reports SET current_status = ? WHERE report_id = ?')->execute([$new, $id]);
            $pdo->prepare('INSERT INTO report_status_history (report_id, status, action_note, updated_by, updated_at) VALUES (?,?,?,?,?)')
                ->execute([$id, $new, $note !== '' ? $note : null, $admin['user_id'], $now]);
            $pdo->commit();
            $msg = 'Taka Safi: report ' . $r['reference_code'] . ' is now ' . $new . '.' . ($note !== '' ? ' ' . $note : '');
            notify_resident($r['contact'], $r['resident'], $msg, 'Report ' . $r['reference_code'] . ' is now ' . $new);
            flash('ok', 'Update saved. The resident can now see it.');
            redirect('admin/report.php?id=' . $id);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'The update could not be saved. Try again.';
        }
    }
}
$h = db()->prepare('SELECT h.*, u.name AS admin_name FROM report_status_history h LEFT JOIN users u ON u.user_id = h.updated_by
                    WHERE h.report_id = ? ORDER BY h.updated_at DESC, h.history_id DESC');
$h->execute([$id]); $history = $h->fetchAll();

render_header('Report ' . $r['reference_code'], 'admin');
?>
<p><a href="index.php">Back to the queue</a></p>
<h1><?= e($r['reference_code']) ?> <?= status_badge($r['current_status']) ?></h1>
<dl class="facts">
  <div><dt>Area</dt><dd><?= e($r['location_name']) ?></dd></div>
  <div><dt>Problem</dt><dd><?= e($r['category']) ?></dd></div>
  <div><dt>Sent</dt><dd><?= e(fmt_dt($r['submitted_at'])) ?></dd></div>
  <div><dt>Resident</dt><dd><?= e($r['resident']) ?>, <?= e($r['contact']) ?></dd></div>
</dl>
<p class="quote"><?= nl2br(e($r['description'])) ?></p>

<h2>Update this report</h2>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <label for="status">Status</label>
  <select id="status" name="status">
    <?php foreach (STATUSES as $s): ?><option <?= $r['current_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <label for="note">Action note (shown to the resident)</label>
  <textarea id="note" name="note" rows="3" maxlength="300" data-count="note-count"></textarea>
  <p class="hint"><span id="note-count">0</span>/300</p>
  <button class="btn">Save update</button>
</form>

<h2>History</h2>
<ol class="timeline">
<?php foreach ($history as $x): ?>
  <li>
    <div><?= status_badge($x['status']) ?> <time><?= e(fmt_dt($x['updated_at'])) ?></time> <small>by <?= e($x['admin_name'] ?? 'resident') ?></small></div>
    <?php if ($x['action_note']): ?><p><?= e($x['action_note']) ?></p><?php endif; ?>
  </li>
<?php endforeach; ?>
</ol>
<?php render_footer();
