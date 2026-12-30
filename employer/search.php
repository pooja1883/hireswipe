<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];
$pdo = hs_db();

$emp_jobs = hs_db_employer_jobs($uid);
$active_jobs = array_values(array_filter($emp_jobs, fn($j) => ($j['status'] ?? '') === 'active'));
$cands = hs_db_candidates_for_employer($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['search_action'] ?? '';
    if ($act === 'invite') {
        $sid = (int)($_POST['seeker_id'] ?? 0);
        $jid = (int)($_POST['job_id'] ?? 0);
        $validJob = null;
        foreach ($active_jobs as $aj) { if ((int)$aj['id'] === $jid) { $validJob = $aj; break; } }
        if (!$validJob || !in_array($sid, array_column($cands, 'id'), true)) {
            hs_flash_set('Choose an active job and a valid candidate.', 'err');
        } else {
            $q = $pdo->prepare("INSERT IGNORE INTO invitations (employer_id, seeker_id, job_id, invitation_message) VALUES (?, ?, ?, ?)");
            $q->execute([$uid, $sid, $jid, 'You are invited to apply for ' . $validJob['title']]);
            if ($q->rowCount()) {
                hs_notify($sid, 'seeker', 'job', 'Job invitation', $validJob['company'] . ' invited you to apply for ' . $validJob['title']);
                hs_flash_set('Invitation sent!', 'ok');
            } else {
                hs_flash_set('This candidate was already invited to this job.', 'err');
            }
        }
        hs_redirect('employer/search.php?tab=people');
    } elseif ($act === 'show_interest') {
        $aid = (int)($_POST['application_id'] ?? 0);
        $q = $pdo->prepare("SELECT a.seeker_id, a.job_id FROM applications a JOIN jobs j ON j.id = a.job_id WHERE a.id = ? AND j.employer_id = ? LIMIT 1");
        $q->execute([$aid, $uid]);
        $row = $q->fetch();
        if ($row) {
            $pdo->prepare("UPDATE applications SET employer_interested = 1, status = 'Shortlisted' WHERE id = ?")->execute([$aid]);
            hs_create_interview_if_missing($uid, (int)$row['seeker_id'], (int)$row['job_id'], 'Match Interview');
            hs_flash_set('Interest recorded and interview scheduled!', 'ok');
        }
        hs_redirect('employer/search.php?tab=applied');
    }
}

$tab = $_GET['tab'] ?? 'people';
if (!in_array($tab, ['people', 'job', 'invited', 'applied'], true)) $tab = 'people';

$q_filter = trim((string)($_GET['q'] ?? ''));
$filtered_cands = array_values(array_filter($cands, function ($c) use ($q_filter) {
    if ($q_filter === '') return true;
    $hay = strtolower($c['name'] . ' ' . $c['role'] . ' ' . $c['location'] . ' ' . $c['industry'] . ' ' . implode(' ', $c['skills']));
    return strpos($hay, strtolower($q_filter)) !== false;
}));
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$total_pages = max(1, (int)ceil(count($filtered_cands) / $per_page));
$page = min($page, $total_pages);
$cands_page = array_slice($filtered_cands, ($page - 1) * $per_page, $per_page);

$stInv = $pdo->prepare("SELECT i.*, u.full_name, j.title AS job_title FROM invitations i JOIN users u ON u.id = i.seeker_id LEFT JOIN jobs j ON j.id = i.job_id WHERE i.employer_id = ? ORDER BY i.id DESC");
$stInv->execute([$uid]);
$invited_rows = $stInv->fetchAll();

$stApp = $pdo->prepare("SELECT a.*, u.full_name, j.title AS job_title FROM applications a JOIN jobs j ON j.id = a.job_id JOIN users u ON u.id = a.seeker_id WHERE j.employer_id = ? AND j.is_deleted = 0 ORDER BY a.id DESC");
$stApp->execute([$uid]);
$applied_rows = $stApp->fetchAll();

$flash = hs_flash_get();
$page_title  = 'Search | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'employer';
$active_page = 'home';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="search">
<div class="app">
<div class="topbar">
  <a class="iconbtn" href="<?= HS_REL ?>employer/home.php" aria-label="Back"><?= hs_ic('back') ?></a>
  <h1 style="flex:1">Search</h1>
</div>

<div class="itabs four" role="tablist" style="margin-bottom:.85rem">
  <a href="<?= HS_REL ?>employer/search.php?tab=people" class="itab<?= $tab === 'people' ? ' on' : '' ?>" style="text-decoration:none">People<em><?= count($filtered_cands) ?></em></a>
  <a href="<?= HS_REL ?>employer/search.php?tab=job" class="itab<?= $tab === 'job' ? ' on' : '' ?>" style="text-decoration:none">Job<em><?= count($emp_jobs) ?></em></a>
  <a href="<?= HS_REL ?>employer/search.php?tab=invited" class="itab<?= $tab === 'invited' ? ' on' : '' ?>" style="text-decoration:none">Invited<em><?= count($invited_rows) ?></em></a>
  <a href="<?= HS_REL ?>employer/search.php?tab=applied" class="itab<?= $tab === 'applied' ? ' on' : '' ?>" style="text-decoration:none">Applied<em><?= count($applied_rows) ?></em></a>
</div>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>

<?php if ($tab === 'people'): ?>
  <form method="get" action="<?= HS_REL ?>employer/search.php" class="searchbar" style="margin-bottom:.85rem">
    <input type="hidden" name="tab" value="people">
    <label class="field-line" style="flex:1"><?= hs_ic('search') ?><input name="q" type="search" value="<?= e($q_filter) ?>" placeholder="Search candidate by name…" autocomplete="off"></label>
    <button type="submit" class="btn btn-primary sm">Search</button>
  </form>

  <?php if (empty($cands_page)): ?>
    <div class="empty"><div class="em-ic"><?= hs_ic('search') ?></div><h2>No data found</h2></div>
  <?php else: ?>
    <div class="list grid-2">
      <?php foreach ($cands_page as $c): ?>
        <article class="cand">
          <div class="ph" style="background-image:url(<?= e(hs_url($c['img'])) ?>)"></div>
          <div class="cb">
            <h3><?= e($c['name']) ?></h3>
            <p class="role"><?= e($c['role']) ?></p>
            <ul class="meta">
              <li><?= hs_ic('pin') ?><?= e($c['location']) ?></li>
              <li><?= hs_ic('job') ?><?= e($c['industry']) ?></li>
              <li><?= hs_ic('clock') ?><?= e($c['exp'] . (is_numeric($c['exp']) ? ' yrs' : '')) ?></li>
            </ul>
            <?php if (!empty($active_jobs)): ?>
              <form method="post" action="<?= HS_REL ?>employer/search.php?tab=people" style="display:flex;gap:.4rem;margin-top:.5rem;flex-wrap:wrap">
                <?= hs_csrf_field() ?>
                <input type="hidden" name="search_action" value="invite">
                <input type="hidden" name="seeker_id" value="<?= (int)$c['id'] ?>">
                <select name="job_id" style="flex:1;min-width:130px;padding:.35rem;border-radius:8px;border:1px solid var(--line)">
                  <?php foreach ($active_jobs as $aj): ?>
                    <option value="<?= (int)$aj['id'] ?>"><?= e($aj['title']) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary sm">Invite</button>
              </form>
            <?php else: ?>
              <small style="color:var(--muted)">Post an active job to invite</small>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if ($total_pages > 1): ?>
      <div style="display:flex;justify-content:center;gap:.5rem;margin-top:1rem">
        <?php if ($page > 1): ?><a class="btn btn-ghost sm" href="<?= HS_REL ?>employer/search.php?tab=people&page=<?= $page - 1 ?>&q=<?= urlencode($q_filter) ?>">Previous</a><?php endif; ?>
        <span style="align-self:center;font-size:.85rem;color:var(--muted)">Page <?= $page ?> of <?= $total_pages ?></span>
        <?php if ($page < $total_pages): ?><a class="btn btn-ghost sm" href="<?= HS_REL ?>employer/search.php?tab=people&page=<?= $page + 1 ?>&q=<?= urlencode($q_filter) ?>">Next</a><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

<?php elseif ($tab === 'job'): ?>
  <?php if (empty($emp_jobs)): ?>
    <div class="empty"><h2>No data found</h2><a href="<?= HS_REL ?>employer/create-job.php" class="btn btn-primary sm">Post a Job</a></div>
  <?php else: ?>
    <div class="list grid-2">
      <?php foreach ($emp_jobs as $j): ?>
        <article class="jcard">
          <h3><?= e($j['title']) ?></h3>
          <p><?= e($j['location']) ?> · <?= e($j['employment']) ?></p>
          <div style="display:flex;gap:.5rem;margin-top:.75rem">
            <a class="btn btn-ghost sm" href="<?= HS_REL ?>employer/create-job.php?edit=<?= (int)$j['id'] ?>">Edit</a>
            <form method="post" action="<?= HS_REL ?>employer/jobs.php" onsubmit="return confirm('Are you sure you want to delete this job?');"><?= hs_csrf_field() ?><input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>"><button class="btn btn-ghost sm" style="color:var(--err)" name="job_action" value="delete">Delete</button></form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php elseif ($tab === 'invited'): ?>
  <?php if (empty($invited_rows)): ?>
    <div class="empty"><h2>No data found</h2></div>
  <?php else: ?>
    <div class="rows">
      <?php foreach ($invited_rows as $inv): ?>
        <div class="r"><span><b><?= e($inv['full_name']) ?></b><br><small><?= e($inv['job_title'] ?: 'Job') ?></small></span><span class="status-pill"><?= e($inv['invitation_status']) ?></span></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else: ?>
  <?php if (empty($applied_rows)): ?>
    <div class="empty"><h2>No data found</h2></div>
  <?php else: ?>
    <div class="rows">
      <?php foreach ($applied_rows as $ap): ?>
        <div class="r">
          <span><b><?= e($ap['full_name']) ?></b><br><small><?= e($ap['job_title']) ?> · <?= e($ap['status']) ?></small></span>
          <?php if ((int)($ap['employer_interested'] ?? 0) === 1): ?>
            <span class="status-pill accepted">Interested ✓</span>
          <?php elseif (in_array((string)$ap['status'], ['Applied', 'Under Review'], true)): ?>
            <form method="post" action="<?= HS_REL ?>employer/search.php?tab=applied"><?= hs_csrf_field() ?><input type="hidden" name="search_action" value="show_interest"><input type="hidden" name="application_id" value="<?= (int)$ap['id'] ?>"><button type="submit" class="btn btn-primary sm">Show Interest</button></form>
          <?php else: ?>
            <span class="status-pill"><?= e($ap['status']) ?></span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

</div>
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
</body></html>