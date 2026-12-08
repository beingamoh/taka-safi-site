<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$user = require_login();
if ($user['role'] === 'admin') redirect('admin/index.php');

$locs = locations();
$errors = []; $loc = 0; $cat = ''; $desc = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $loc = (int)($_POST['location_id'] ?? 0);
    $cat = (string)($_POST['category'] ?? '');
    $desc = trim((string)($_POST['description'] ?? ''));

    if (!in_array($loc, array_column($locs, 'location_id'), true)) $errors['location_id'] = 'Choose your area.';
    if (!in_array($cat, CATEGORIES, true)) $errors['category'] = 'Choose what kind of problem this is.';
    if (mb_strlen($desc) < 10) $errors['description'] = 'Describe the problem in at least 10 characters (street, landmark, how long).';
    if (mb_strlen($desc) > 1000) $errors['description'] = 'Keep the description under 1000 characters.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $ref = 'TS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $now = date('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO reports (reference_code, user_id, location_id, category, description, submitted_at, current_status) VALUES (?,?,?,?,?,?, "Submitted")')
                ->execute([$ref, $user['user_id'], $loc, $cat, $desc, $now]);
            $rid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO report_status_history (report_id, status, action_note, updated_by, updated_at) VALUES (?, "Submitted", "Report received from resident.", NULL, ?)')
                ->execute([$rid, $now]);
            $pdo->commit();
            $areaName = '';
            foreach ($locs as $l0) if ((int)$l0['location_id'] === $loc) $areaName = $l0['location_name'];
            notify_resident($user['contact'], $user['name'], 'Taka Safi: we received your report ' . $ref . ' for ' . $areaName . '. Follow it under My reports.', 'Report ' . $ref . ' received');
            flash('ok', 'Report saved. Your reference number is ' . $ref . '. Keep it to follow up.');
            redirect('report-view.php?ref=' . urlencode($ref));
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['form'] = 'We could not save your report. Nothing was lost on your side, so please try again.';
        }
    }
}
render_header('Report waste', 'report');
$err = fn($k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
$icons = ['Missed collection' => '🗑️', 'Illegal dumping' => '🚯', 'Overflowing bin or skip' => '📦', 'Waste blocking a drain' => '🌊', 'Burning of waste' => '🔥', 'Other' => '💬'];
$areaEmoji = ['London' => '🏙️', 'Kiamunyi' => '🏡', 'Njoro' => '🌾', 'Langa' => '🌳'];
?>
<div class="report-layout">
<div>
<h1>Report uncollected waste</h1>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<ol class="progress" id="form-progress" aria-label="Form progress">
  <li data-step="1">Area</li><li data-step="2">Problem</li><li data-step="3">Details</li>
</ol>
<form method="post" novalidate class="rform" id="report-form">
  <?= csrf_field() ?>
  <fieldset>
    <legend>1. Where is it?</legend>
    <div class="tiles tiles-4">
      <?php foreach ($locs as $l): ?>
        <label class="tile"><input type="radio" name="location_id" value="<?= (int)$l['location_id'] ?>" data-label="<?= e($l['location_name']) ?>" <?= $loc === (int)$l['location_id'] ? 'checked' : '' ?>>
          <span class="tile-body"><span class="tile-ic" aria-hidden="true"><?= e($areaEmoji[$l['location_name']] ?? '📍') ?></span><?= e($l['location_name']) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?= $err('location_id') ?>
  </fieldset>
  <fieldset>
    <legend>2. What happened?</legend>
    <div class="tiles tiles-3">
      <?php foreach (CATEGORIES as $c): ?>
        <label class="tile"><input type="radio" name="category" value="<?= e($c) ?>" data-label="<?= e($c) ?>" <?= $cat === $c ? 'checked' : '' ?>>
          <span class="tile-body"><span class="tile-ic" aria-hidden="true"><?= e($icons[$c] ?? '•') ?></span><?= e($c) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?= $err('category') ?>
  </fieldset>
  <fieldset>
    <legend>3. Tell us more</legend>
    <textarea id="description" name="description" rows="5" maxlength="1000" data-count="desc-count" placeholder="Example: Bins at the Njoro market road have not been emptied for 8 days." aria-label="Details"><?= e($desc) ?></textarea>
    <div class="meter"><div class="meter-bar" id="desc-meter"></div></div>
    <p class="hint"><span id="desc-count">0</span>/1000. Name the street or a nearby landmark and how many days it has been.</p>
    <?= $err('description') ?>
  </fieldset>
  <button class="btn big" id="send-btn">Send report</button>
</form>
</div>

<aside class="preview" aria-label="Report summary">
  <p class="card-title">Your report</p>
  <dl>
    <dt>Area</dt><dd id="pv-area" class="empty-val">Not chosen yet</dd>
    <dt>Problem</dt><dd id="pv-cat" class="empty-val">Not chosen yet</dd>
    <dt>Details</dt><dd id="pv-desc" class="empty-val">Nothing written yet</dd>
  </dl>
  <p class="hint">After you send it, you get a reference number and can follow every update under My reports.</p>
</aside>
</div>
<?php render_footer();
