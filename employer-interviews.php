<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];
$pdo = hs_db();

$cands_list = hs_db_candidates_for_employer($uid);
$cands = [];
foreach ($cands_list as $c) {
    $cands[$c['id']] = $c;
}
$emp_jobs = hs_db_employer_jobs($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $iv_act = $_POST['iv_action'] ?? '';
    if ($iv_act === 'schedule') {
        $seeker_id   = (int)($_POST['seeker_id'] ?? 0);
        $job_id      = (int)($_POST['job_id'] ?? 0);
        $round_title = trim((string)($_POST['round_title'] ?? 'Technical Round'));
        $mode        = trim((string)($_POST['mode'] ?? 'Video call'));
        $status      = trim((string)($_POST['status'] ?? 'Scheduled'));
        $when_mins   = (int)($_POST['offset_mins'] ?? 120);

        if ($seeker_id <= 0 || !isset($cands[$seeker_id])) {
            hs_flash_set('Please select a valid candidate.', 'err');
        } elseif (!in_array($mode, hs_interview_type_options(), true)) {
            hs_flash_set('Please select a valid interview type.', 'err');
        } elseif (!in_array($status, hs_interview_status_options(), true)) {
            hs_flash_set('Please select a valid interview status.', 'err');
        } else {
            $pdo->prepare(
                'INSERT INTO interviews (employer_id, seeker_id, job_id, round_title, mode, interviewer_name, offset_mins, duration_mins, status)
                 VALUES (:eid, :sid, :jid, :rt, :mode, :iname, :off, 45, :st)'
            )->execute([
                ':eid'   => $uid,
                ':sid'   => $seeker_id,
                ':jid'   => $job_id > 0 ? $job_id : null,
                ':rt'    => $round_title ?: 'Technical Round',
                ':mode'  => $mode,
                ':iname' => (string)$user['full_name'],
                ':off'   => $when_mins,
                ':st'    => $status,
            ]);
            hs_flash_set('Interview scheduled successfully.', 'ok');
        }
        hs_redirect('employer-interviews.php');
    } elseif ($iv_act === 'update_status') {
        $iv_id  = (int)($_POST['iv_id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? ''));
        if ($iv_id > 0 && in_array($status, hs_interview_status_options(), true)) {
            $pdo->prepare('UPDATE interviews SET status = :st, updated_at = NOW() WHERE id = :id AND employer_id = :eid')
                ->execute([':st' => $status, ':id' => $iv_id, ':eid' => $uid]);
            hs_flash_set('Interview status updated to ' . $status . '.', 'ok');
        }
        hs_redirect('employer-interviews.php?tab=' . urlencode((string)($_GET['tab'] ?? 'future')));
    }
}

$stmt = $pdo->prepare('SELECT * FROM interviews WHERE employer_id = :eid ORDER BY id DESC');
$stmt->execute([':eid' => $uid]);
$rows = $stmt->fetchAll();

$now = time();
$items = [];
foreach ($rows as $iv) {
    $start = $now + ((int)$iv['offset_mins'] * 60);
    $end   = $start + ((int)$iv['duration_mins'] * 60);
    $items[] = [
        'id'     => (int)$iv['id'],
        'start'  => $start,
        'end'    => $end,
        'round'  => (string)$iv['round_title'],
        'mode'   => (string)$iv['mode'],
        'status' => (string)$iv['status'],
        'c'      => $cands[(int)$iv['seeker_id']] ?? ['name' => 'Candidate', 'role' => 'Applicant', 'img' => 'assets/img/user.svg'],
    ];
}

$groups = [
    'live'   => array_values(array_filter($items, fn($i) => ($i['status'] === 'Live') || ($i['start'] <= $now && $now < $i['end'] && $i['status'] !== 'Completed' && $i['status'] !== 'Cancelled'))),
    'past'   => array_values(array_filter($items, fn($i) => $i['status'] === 'Completed' || $i['status'] === 'Cancelled' || ($i['end'] <= $now && $i['status'] !== 'Live'))),
    'future' => array_values(array_filter($items, fn($i) => $i['start'] > $now && !in_array($i['status'], ['Live', 'Completed', 'Cancelled'], true))),
];
$tab = $_GET['tab'] ?? (!empty($groups['live']) ? 'live' : 'future');
if (!isset($groups[$tab])) $tab = 'future';
$names = ['live' => 'Live', 'past' => 'Past', 'future' => 'Future'];
$flash = hs_flash_get();

$page_title  = 'Interviews | HireSwipe';
$extra_css   = ['assets/employer.css'];
$nav_role    = 'employer';
$active_page = 'interviews';
require __DIR__ . '/includes/head.php';
?>
<body class="emp" data-page="interviews">
<div class="app">
<div class="topbar">
  <h1>Interviews</h1>
  <button type="button" class="btn btn-primary sm" onclick="document.getElementById('schedule-box').classList.toggle('hidden')"><?= hs_ic('plus') ?>Schedule</button>
</div>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>

<div class="post-form-card hidden" id="schedule-box">
  <div class="post-form-head"><h2>Schedule Interview</h2><span>Select details</span></div>
  <form method="post" action="employer-interviews.php" class="form">
    <input type="hidden" name="iv_action" value="schedule">
    <div class="row">
      <div class="field">
        <label>Candidate <span class="req">*</span></label>
        <select name="seeker_id" required>
          <option value="">Select Candidate</option>
          <?php foreach ($cands_list as $cand): ?>
            <option value="<?= (int)$cand['id'] ?>"><?= e($cand['name']) ?> (<?= e($cand['role']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Role / Position</label>
        <select name="job_id">
          <option value="0">General / Open Role</option>
          <?php foreach ($emp_jobs as $ej): ?>
            <option value="<?= (int)$ej['id'] ?>"><?= e($ej['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="row">
      <div class="field">
        <label>Interview Type <span class="req">*</span></label>
        <select name="mode" required>
          <?php foreach (hs_interview_type_options() as $itOpt): ?>
            <option value="<?= e($itOpt) ?>"><?= e($itOpt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Interview Status <span class="req">*</span></label>
        <select name="status" required>
          <?php foreach (hs_interview_status_options() as $isOpt): ?>
            <option value="<?= e($isOpt) ?>"><?= e($isOpt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="row">
      <div class="field">
        <label>Round Title</label>
        <input type="text" name="round_title" value="Technical Round" placeholder="e.g. Technical Round">
      </div>
      <div class="field">
        <label>Schedule Slot</label>
        <select name="offset_mins">
          <option value="-10">Live Now</option>
          <option value="120" selected>In 2 Hours</option>
          <option value="1440">Tomorrow</option>
          <option value="2880">In 2 Days</option>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Save Interview</button>
  </form>
</div>

<div class="itabs" id="itabs">
  <?php foreach (['live', 'past', 'future'] as $k): ?>
    <a href="employer-interviews.php?tab=<?= $k ?>" class="itab<?= $k === $tab ? ' on' : '' ?>" style="text-decoration:none">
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
          <div class="av" style="background-image:url(<?= e($i['c']['img']) ?>)"></div>
          <div class="ibody">
            <h3><?= e($i['c']['name']) ?></h3>
            <p><?= e($i['c']['role']) ?> · <?= e($i['round']) ?></p>
            <div class="itime"><?= hs_ic('clock') ?><?= date('g:i A', $i['start']) ?> – <?= date('g:i A', $i['end']) ?> · <?= e($i['mode']) ?></div>
            <?php if ($tab === 'live'): ?>
              <div class="bar"><i style="width:45%"></i></div>
            <?php endif; ?>
          </div>
          <div class="cta">
            <?php if ($tab === 'live'): ?>
              <span class="livechip">LIVE</span>
              <button type="button" class="btn btn-ok sm" data-join="<?= e($i['c']['name']) ?>">Join</button>
            <?php endif; ?>
            <form method="post" action="employer-interviews.php?tab=<?= e($tab) ?>">
              <input type="hidden" name="iv_action" value="update_status">
              <input type="hidden" name="iv_id" value="<?= (int)$i['id'] ?>">
              <select name="status" aria-label="Interview status" onchange="this.form.submit()" style="padding:.3rem 1.85rem .3rem .65rem;font-size:.76rem">
                <?php foreach (hs_select_options_with_saved(hs_interview_status_options(), $i['status']) as $stOpt): ?>
                  <option value="<?= e($stOpt) ?>" <?= $i['status'] === $stOpt ? 'selected' : '' ?>><?= e($stOpt) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/includes/bnav.php'; ?>
<script src="assets/employer.js?v=3"></script>
</body></html>
