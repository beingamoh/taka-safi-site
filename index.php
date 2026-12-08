<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$rows = db()->query('SELECT l.location_name, s.collection_day, s.frequency, s.notes, s.updated_at
    FROM schedules s JOIN locations l ON l.location_id = s.location_id
    WHERE l.active = 1 ORDER BY l.location_name, FIELD(s.collection_day, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday")')->fetchAll();
$byArea = [];
foreach ($rows as $r) {
    $byArea[$r['location_name']][] = ['day' => $r['collection_day'], 'frequency' => $r['frequency'], 'notes' => $r['notes'], 'updated' => date('j M Y', strtotime($r['updated_at']))];
}
$stat = db()->query('SELECT COUNT(*) total, SUM(current_status IN ("Resolved","Closed")) done FROM reports')->fetch();
$total = (int)$stat['total']; $done = (int)$stat['done'];
$areaEmoji = ['London' => '🏙️', 'Kiamunyi' => '🏡', 'Njoro' => '🌾', 'Langa' => '🌳'];
render_header('Home', 'home');
?>
<section class="hero">
  <div class="hero-text">
    <p class="pill">Serving London, Kiamunyi, Njoro and Langa</p>
    <h1>Cleaner streets start with one tap.</h1>
    <p class="lead">See when the collection truck comes to your area. If it did not, tell us in under a minute and follow the fix with your own reference number.</p>
    <div class="actions">
      <a class="btn big" href="<?= e(url('report.php')) ?>">Report uncollected waste</a>
      <a class="btn ghost big" href="<?= e(url('schedules.php')) ?>">See all schedules</a>
    </div>
  </div>

  <div class="next-card" id="week-tool" data-schedules='<?= e(json_encode($byArea)) ?>'>
    <p class="card-title">Pick your area</p>
    <div class="chips" id="area-chips" role="tablist" aria-label="Area">
      <?php $i = 0; foreach (array_keys($byArea) as $name): ?>
        <button type="button" class="chip<?= $i++ === 0 ? ' on' : '' ?>" data-area="<?= e($name) ?>" role="tab"><?= e(($areaEmoji[$name] ?? '📍') . ' ' . $name) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="countdown" aria-live="polite">
      <span class="cd-label">Next collection in</span>
      <span class="cd-big" id="cd-big">...</span>
      <span class="cd-sub" id="cd-sub"></span>
    </div>
    <ol class="week" id="week" aria-label="Collection days this week"></ol>
    <p class="week-note" id="week-note"></p>
  </div>
</section>

<div class="road" aria-hidden="true">
  <div class="truck">
    <svg viewBox="0 0 160 80" width="140" height="70" xmlns="http://www.w3.org/2000/svg">
      <rect x="6" y="14" width="92" height="40" rx="6" fill="#17694a"/>
      <rect x="6" y="14" width="92" height="9" rx="4" fill="#ffc233"/>
      <path d="M98 26h30l16 16v12H98z" fill="#0e5a3f"/>
      <path d="M106 31h18l10 11h-28z" fill="#d6f0e2"/>
      <circle cx="34" cy="58" r="11" fill="#1f2a24"/><circle cx="34" cy="58" r="4" fill="#cfd8d2"/>
      <circle cx="118" cy="58" r="11" fill="#1f2a24"/><circle cx="118" cy="58" r="4" fill="#cfd8d2"/>
      <path d="M28 33h16M28 40h16" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".7"/>
    </svg>
  </div>
</div>

<section class="stats">
  <div class="stat"><strong data-count="<?= $total ?>">0</strong><span>reports sent by residents</span></div>
  <div class="stat"><strong data-count="<?= $done ?>">0</strong><span>reports resolved or closed</span></div>
  <div class="stat"><strong data-count="<?= count($byArea) ?>">0</strong><span>areas with a schedule</span></div>
</section>

<section>
  <h2>Your area</h2>
  <div class="area-grid">
  <?php foreach ($byArea as $name => $list): ?>
    <button type="button" class="area-card" data-area="<?= e($name) ?>">
      <span class="area-emoji" aria-hidden="true"><?= e($areaEmoji[$name] ?? '📍') ?></span>
      <span class="area-name"><?= e($name) ?></span>
      <span class="area-days"><?= e(implode(' and ', array_map(fn($x) => $x['day'], $list))) ?></span>
    </button>
  <?php endforeach; ?>
  </div>
</section>

<section class="steps">
  <h2>How it works</h2>
  <ol class="how">
    <li><span class="how-ic" aria-hidden="true">📱</span><strong>Create an account</strong><span>Use your phone number or email.</span></li>
    <li><span class="how-ic" aria-hidden="true">📝</span><strong>Send a report</strong><span>Choose your area, tap the problem, and add a few details.</span></li>
    <li><span class="how-ic" aria-hidden="true">✅</span><strong>Follow progress</strong><span>Every update shows a time and a note from the administrator.</span></li>
  </ol>
</section>

<section class="band">
  <div>
    <h2>Waste not collected?</h2>
    <p>It takes less than a minute, and you can check progress at any time.</p>
  </div>
  <a class="btn big light" href="<?= e(url('report.php')) ?>">Report it now</a>
</section>
<?php render_footer();
