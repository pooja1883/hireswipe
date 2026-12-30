<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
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
    if(in_array($iv_act,['schedule','reschedule'],true)){
        $sid=(int)($_POST['seeker_id']??0);$jid=(int)($_POST['job_id']??0);$id=(int)($_POST['iv_id']??0);
        $dt=DateTime::createFromFormat('!Y-m-d\TH:i',(string)($_POST['scheduled_at']??''));
        $mode=(string)($_POST['mode']??'Video call');$round=trim((string)($_POST['round_title']??'Technical Round'));
        $link=trim((string)($_POST['meeting_link']??''));$venue=trim((string)($_POST['venue']??''));
        if(!$dt || $dt->format('Y-m-d\TH:i')!==($_POST['scheduled_at']??'') || $dt->getTimestamp()<time()-60){hs_flash_set('Choose a valid future interview date and time.','err');}
        elseif($iv_act==='reschedule'){
            $q=$pdo->prepare('SELECT seeker_id FROM interviews WHERE id=? AND employer_id=? AND status NOT IN ("Completed","Cancelled")');$q->execute([$id,$uid]);$target=$q->fetchColumn();
            if($target){$pdo->prepare("UPDATE interviews SET scheduled_at=?,status='Rescheduled' WHERE id=? AND employer_id=?")->execute([$dt->format('Y-m-d H:i:s'),$id,$uid]);hs_notify((int)$target,'seeker','interview','Interview rescheduled','New time: '.$dt->format('d M Y H:i').' IST');hs_flash_set('Interview rescheduled.');}
            else hs_flash_set('Interview unavailable.','err');
        }elseif(!isset($cands[$sid])||($jid&&!in_array($jid,array_column($emp_jobs,'id'),true))||!in_array($mode,hs_interview_type_options(),true)||strlen($round)>120||strlen($link)>500||strlen($venue)>255||($link!==''&&!hs_valid_web($link))||($mode==='Video call'&&$link==='')||($mode==='In-person'&&$venue==='')){
            hs_flash_set('Select valid candidate, own job, interview mode and meeting link or venue.','err');
        }else{
            $pdo->prepare("INSERT INTO interviews (employer_id,seeker_id,job_id,round_title,mode,interviewer_name,scheduled_at,meeting_link,venue,duration_mins,status) VALUES (?,?,?,?,?,?,?,?,?,45,'Scheduled')")
                ->execute([$uid,$sid,$jid?:null,$round?:'Technical Round',$mode,$user['full_name'],$dt->format('Y-m-d H:i:s'),$link?:null,$venue?:null]);
            hs_notify($sid,'seeker','interview','Interview scheduled',$round.' on '.$dt->format('d M Y H:i').' IST');hs_flash_set('Interview scheduled.');
        }
    }elseif($iv_act==='update_status'){
        $id=(int)($_POST['iv_id']??0);$status=(string)($_POST['status']??'');
        $q=$pdo->prepare('SELECT seeker_id FROM interviews WHERE id=? AND employer_id=?');$q->execute([$id,$uid]);$sid=$q->fetchColumn();
        if($sid&&in_array($status,hs_interview_status_options(),true)){
          $pdo->prepare('UPDATE interviews SET status=? WHERE id=? AND employer_id=?')->execute([$status,$id,$uid]);hs_notify((int)$sid,'seeker','interview','Interview updated','Status: '.$status);hs_flash_set('Interview status updated.');
        }
    }
    hs_redirect('employer/interviews.php');
}

$stmt = $pdo->prepare('SELECT * FROM interviews WHERE employer_id = :eid ORDER BY id DESC');
$stmt->execute([':eid' => $uid]);
$rows = $stmt->fetchAll();

$now = time();
$items = [];
foreach ($rows as $iv) {
    $start = strtotime($iv['scheduled_at']);
    $end   = $start + ((int)$iv['duration_mins'] * 60);
    $items[] = [
        'id'     => (int)$iv['id'],
        'start'  => $start,
        'end'    => $end,
        'round'  => (string)$iv['round_title'],
        'mode'   => (string)$iv['mode'],
        'status' => (string)$iv['status'], 'link'=>$iv['meeting_link'], 'venue'=>$iv['venue'],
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
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'employer';
$active_page = 'interviews';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="interviews">
<div class="app">
<div class="topbar">
  <h1>Schedule</h1>
  <button type="button" class="btn btn-primary sm" onclick="document.getElementById('schedule-box').classList.toggle('hidden')"><?= hs_ic('plus') ?>Schedule</button>
</div>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>

<div class="post-form-card hidden" id="schedule-box">
  <div class="post-form-head"><h2>Schedule Interview</h2><span>Select details</span></div>
  <form method="post" action="<?= HS_REL ?>employer/interviews.php" class="form"><?= hs_csrf_field() ?>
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
      
    </div>
    <div class="row">
      <div class="field">
        <label>Round Title</label>
        <input type="text" name="round_title" value="Technical Round" placeholder="e.g. Technical Round">
      </div>
      <div class="field">
        <label>Interview date &amp; time (IST)</label><input type="datetime-local" name="scheduled_at" required>
      </div>
    </div>
    <div class="field"><label>Meeting URL (video call)</label><input type="url" name="meeting_link" placeholder="https://..."></div><div class="field"><label>Venue / phone details</label><input name="venue" maxlength="255"></div><button type="submit" class="btn btn-primary btn-block">Save Interview</button>
  </form>
</div>

<div class="itabs" id="itabs">
  <?php foreach (['live', 'past', 'future'] as $k): ?>
    <a href="<?= HS_REL ?>employer/interviews.php?tab=<?= $k ?>" class="itab<?= $k === $tab ? ' on' : '' ?>" style="text-decoration:none">
      <?= $names[$k] ?><em><?= count($groups[$k]) ?></em>
    </a>
  <?php endforeach; ?>
</div>
<div id="ilist">
  <?php if (empty($groups[$tab])): ?>
    <div class="empty"><div class="em-ic"><?= hs_ic('video') ?></div><h2>No data found</h2><p>Scheduled interviews will show up here.</p></div>
  <?php else: ?>
    <?php foreach ($groups[$tab] as $i): ?>
      <div style="margin-bottom:.75rem">
        <div class="icard">
          <div class="av" style="background-image:url(<?= e(hs_url($i['c']['img'])) ?>)"></div>
          <div class="ibody">
            <h3><?= e($i['c']['name']) ?></h3>
            <p><?= e($i['c']['role']) ?> · <?= e($i['round']) ?></p>
            <div class="itime"><?= hs_ic('clock') ?><?= date('d M Y, g:i A', $i['start']) ?> – <?= date('g:i A', $i['end']) ?> · <?= e($i['mode']) ?></div>
            <?php if ($tab === 'live'): ?>
              <div class="bar"><i style="width:45%"></i></div>
            <?php endif; ?>
          </div>
          <div class="cta"><?php if($i['venue']):?><p><?= e($i['venue']) ?></p><?php endif;?><?php if($tab==='future'):?><?php if(hs_valid_web((string)$i['link'])): ?><a class="btn btn-primary sm" href="<?= e($i['link']) ?>" target="_blank" rel="noopener noreferrer">Join / Open</a><?php endif; ?><form method="post"><?= hs_csrf_field() ?><input type="hidden" name="iv_action" value="reschedule"><input type="hidden" name="iv_id" value="<?= $i['id'] ?>"><input type="datetime-local" name="scheduled_at" required><button class="small-btn">Reschedule</button></form><?php endif;?>
            <?php if ($tab === 'live'): ?>
              <span class="livechip">LIVE</span>
              <?php if(hs_valid_web((string)$i['link'])): ?><a class="btn btn-ok sm" href="<?= e($i['link']) ?>" target="_blank" rel="noopener noreferrer">Join</a><?php else:?><span class="status">No meeting link</span><?php endif;?>
            <?php endif; ?>
            <form method="post" action="<?= HS_REL ?>employer/interviews.php?tab=<?= e($tab) ?>"><?= hs_csrf_field() ?>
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
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
<script src="<?= HS_REL ?>assets/js/employer.js?v=3"></script>
</body></html>
