<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];

$cands = hs_db_candidates_for_employer($uid);
$inds  = array_merge(['All'], array_values(array_unique(array_merge(hs_industry_options(), array_column($cands, 'industry')))));
$locs  = array_values(array_unique(array_merge(
    array_map(fn($l) => trim(explode(',', $l)[0]), hs_location_options()),
    array_map(fn($c) => trim(explode(',', $c['location'])[0]), $cands)
)));
sort($locs);

$page_title  = 'Search | HireSwipe';
$extra_css   = ['assets/employer.css'];
require __DIR__ . '/includes/head.php';
?>
<body class="emp" data-page="search">
<div class="app">
<div class="searchbar">
  <a class="iconbtn" href="employer-home.php" aria-label="Back"><?= hs_ic('back') ?></a>
  <label class="field-line"><?= hs_ic('search') ?><input id="q" type="search" placeholder="Search name, role, skill, location…" autocomplete="off"></label>
</div>
<div class="filters">
  <div class="row" style="grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem">
    <select id="loc" aria-label="Location">
      <option value="">All locations</option>
      <?php foreach ($locs as $l): ?><option value="<?= e($l) ?>"><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <select id="ind-select" aria-label="Industry">
      <option value="All">All industries</option>
      <?php foreach (array_slice($inds, 1) as $indOpt): ?><option value="<?= e($indOpt) ?>"><?= e($indOpt) ?></option><?php endforeach; ?>
    </select>
    <select id="exp-select" aria-label="Experience">
      <option value="">All experience</option>
      <?php foreach (hs_experience_options() as $expOpt): ?><option value="<?= e($expOpt) ?>"><?= e($expOpt) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="chips" id="chips">
    <?php foreach (array_slice($inds, 0, 8) as $idx => $i): ?>
      <button type="button" class="chip<?= $idx === 0 ? ' on' : '' ?>" data-i="<?= e($i) ?>"><?= e($i) ?></button>
    <?php endforeach; ?>
  </div>
</div>
<p class="count" id="count"><?= count($cands) ?> employees found</p>
<div class="list grid-2" id="results">
  <?php foreach ($cands as $c): ?>
    <article class="cand" data-name="<?= e(strtolower($c['name'])) ?>" data-role="<?= e(strtolower($c['role'])) ?>" data-loc="<?= e($c['location']) ?>" data-ind="<?= e($c['industry']) ?>" data-exp="<?= e($c['exp']) ?>" data-skills="<?= e(strtolower(implode(' ', $c['skills']))) ?>">
      <div class="ph" style="background-image:url(<?= e($c['img']) ?>)"></div>
      <div class="cb">
        <h3><?= e($c['name']) ?></h3>
        <p class="role"><?= e($c['role']) ?></p>
        <ul class="meta">
          <li><?= hs_ic('pin') ?><?= e($c['location']) ?></li>
          <li><?= hs_ic('job') ?><?= e($c['industry']) ?></li>
          <li><?= hs_ic('clock') ?><?= e($c['exp']) ?></li>
          <li><?= hs_ic('wallet') ?><?= e($c['salary']) ?></li>
        </ul>
        <a class="small-btn" href="employer-applicants.php?candidate=<?= (int)$c['id'] ?>">Invite candidate</a><div class="tags"><?php foreach ($c['skills'] as $s): ?><span class="tag sm"><?= e($s) ?></span><?php endforeach; ?></div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
</div>
<script src="assets/employer.js?v=3"></script>
</body></html>
