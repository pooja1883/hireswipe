<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = hs_require_seeker();
$uid = (int)$user['id'];
$pdo = hs_db();

$stmt = $pdo->prepare(
    'SELECT i.*, j.title AS role_title, j.company AS company_name
     FROM interviews i
     LEFT JOIN jobs j ON j.id = i.job_id
     WHERE i.seeker_id = :sid
     ORDER BY i.id ASC'
);
$stmt->execute([':sid' => $uid]);
$rows = $stmt->fetchAll();

$now = time();
$items = [];
foreach ($rows as $iv) {
    $start = strtotime($iv['scheduled_at']);
    $end   = $start + ((int)$iv['duration_mins'] * 60);
    $items[] = [
        'start'   => $start,
        'end'     => $end,
        'role'    => (string)($iv['role_title'] ?: 'Interview Role'),
        'company' => (string)($iv['company_name'] ?: 'HireSwipe Partner'),
        'round'   => (string)$iv['round_title'],
        'mode'    => (string)$iv['mode'],
        'who'     => (string)$iv['interviewer_name'],
        'status'  => (string)$iv['status'], 'link'=>$iv['meeting_link'], 'venue'=>$iv['venue'],
    ];
}

$groups = [
    'live'   => array_values(array_filter($items, fn($i) => !in_array($i['status'],['Cancelled','Completed'],true) && ($i['status']==='Live'||($i['start'] <= $now && $now < $i['end'])))),
    'past'   => array_values(array_filter($items, fn($i) => in_array($i['status'],['Cancelled','Completed'],true) || ($i['status']!=='Live' && $i['end'] <= $now))),
    'future' => array_values(array_filter($items, fn($i) => $i['start'] > $now && !in_array($i['status'],['Cancelled','Completed','Live'],true))),
];
$tab = $_GET['tab'] ?? (!empty($groups['live']) ? 'live' : 'future');
if (!isset($groups[$tab])) $tab = 'future';
$names = ['live' => 'Live', 'past' => 'Past', 'future' => 'Future'];

$page_title  = 'Interviews | HireSwipe';
$extra_css   = ['assets/employer.css'];
$nav_role    = 'seeker';
$active_page = 'interviews';
require __DIR__ . '/includes/head.php';
?>
<body class="emp" data-page="interviews">
<div class="app">
<div class="topbar"><h1>Interviews</h1></div>
<div class="itabs" id="itabs">
  <?php foreach (['live', 'past', 'future'] as $k): ?>
    <a href="seeker-interviews.php?tab=<?= $k ?>" class="itab<?= $k === $tab ? ' on' : '' ?>" style="text-decoration:none">
      <?= $names[$k] ?><em><?= count($groups[$k]) ?></em>
    </a>
  <?php endforeach; ?>
</div>
<div id="ilist">
  <?php if (empty($groups[$tab])): ?>
    <div class="empty"><div class="em-ic"><?= hs_ic('video') ?></div><h2>No <?= strtolower($names[$tab]) ?> interviews</h2><p>They will show up here.</p></div>
  <?php else: ?>
    <?php foreach ($groups[$tab] as $i): ?>
      <div style="margin-bottom:.75rem">
        <div class="icard">
          <?= hs_company_logo($i['company'], 52) ?>
          <div class="ibody">
            <h3><?= e($i['role']) ?></h3>
            <p><?= e($i['company']) ?> · <?= e($i['round']) ?></p>
            <div class="itime"><?= hs_ic('clock') ?><?= date('d M Y, g:i A', $i['start']) ?> – <?= date('g:i A', $i['end']) ?> · <?= e($i['mode']) ?></div>
            <p style="margin-top:.2rem">With <?= e($i['who']) ?></p>
            <?php if ($tab === 'live'): ?><div class="bar"><i style="width:45%"></i></div><?php endif; ?>
          </div>
          <div class="cta"><?php if($i['venue']):?><p><?= e($i['venue']) ?></p><?php endif;?>
            <?php if ($tab === 'live'): ?>
              <span class="livechip">LIVE</span>
              <?php if(hs_valid_web((string)$i['link'])):?><a class="btn btn-ok sm" href="<?= e($i['link']) ?>" target="_blank" rel="noopener noreferrer">Join</a><?php else:?><span class="status">No meeting link</span><?php endif;?>
            <?php elseif ($tab === 'future'): ?>
              <span class="status"><?= date('d M', $i['start']) ?></span>
            <?php else: ?>
              <span class="status <?= ($i['status'] ?? '') === 'Not selected' ? 'cx' : 'done' ?>"><?= e($i['status'] ?: 'Completed') ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/includes/bnav.php'; ?>
<script src="assets/seeker.js?v=2"></script>
</body></html>
