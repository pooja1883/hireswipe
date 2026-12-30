<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_seeker();
$uid = (int)$user['id'];
$pdo = hs_db();

$all_jobs = hs_db_seeker_jobs($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['apply_action'] ?? '';

    if ($act === 'save' || $act === 'unsave') {
        $jid=(int)($_POST['job_id']??0);
        if($act==='save') $pdo->prepare("INSERT IGNORE INTO saved_jobs (seeker_id,job_id) SELECT ?,id FROM jobs WHERE id=? AND status='active' AND deadline>=CURDATE()")->execute([$uid,$jid]);
        else $pdo->prepare("DELETE FROM saved_jobs WHERE seeker_id=? AND job_id=?")->execute([$uid,$jid]);
        hs_redirect('seeker/saved.php');
    } elseif ($act === 'accept_inv' || $act === 'reject_inv') {
        $inv_id=(int)($_POST['inv_id']??0);
        $q=$pdo->prepare("SELECT * FROM invitations WHERE id=? AND seeker_id=? AND invitation_status='Pending'");
        $q->execute([$inv_id,$uid]); $inv=$q->fetch();
        if($inv) {
            $accepted=$act==='accept_inv';
            if ($accepted && !hs_db_is_job_applied($uid,(int)$inv['job_id']) && !hs_db_apply_job($uid,(int)$inv['job_id'])) {
                hs_flash_set('This role is unavailable or application failed.','err');
            } else {
                $status=$accepted?'Accepted':'Rejected';
                $q=$pdo->prepare("UPDATE invitations SET invitation_status=? WHERE id=? AND seeker_id=? AND invitation_status='Pending'");
                $q->execute([$status,$inv_id,$uid]);
                if($q->rowCount()) {
                    hs_notify((int)$inv['employer_id'],'employer','match','Invitation response',$user['full_name'].' '.$status.' your invitation.');
                    if ($accepted) {
                        $pdo->prepare('UPDATE applications SET employer_interested = 1, seeker_interested = 1 WHERE job_id = ? AND seeker_id = ?')->execute([(int)$inv['job_id'], $uid]);
                        hs_create_interview_if_missing((int)$inv['employer_id'], $uid, (int)$inv['job_id'], 'Invitation Interview');
                    }
                }
                hs_flash_set($accepted ? 'Congratulations! Job accepted!' : 'Application rejected', $accepted ? 'ok' : 'err');
            }
        }
        hs_redirect('seeker/jobs.php?tab=invitation');
    } elseif ($act === 'apply_more') {
        $jid = (int)($_POST['job_id'] ?? 0);
        foreach ($all_jobs as $j) {
            if ((int)$j['id'] === $jid) {
                if (hs_db_apply_job($uid, $jid, 'Applied')) {
                    hs_flash_set('Application submitted for ' . $j['title'] . ' at ' . $j['company'] . '!', 'ok');
                } else {
                    hs_flash_set('You have already applied for ' . $j['title'] . '.', 'err');
                }
                break;
            }
        }
        hs_redirect('seeker/jobs.php?tab=applied');
    }
}

$tab = $_GET['tab'] ?? 'invitation';
if (!in_array($tab, ['invitation', 'applied', 'more'], true)) {
    $tab = 'invitation';
}

$invitations = hs_db_invitations_for_seeker($uid);
$applied     = hs_db_applied_for_seeker($uid);

$q_filter   = trim((string)($_GET['q'] ?? ''));
$loc_filter = trim((string)($_GET['loc'] ?? ''));
$emp_filter = trim((string)($_GET['emp'] ?? ''));
$exp_filter = trim((string)($_GET['exp'] ?? ''));

$locations = array_values(array_unique(array_map(fn($j) => trim(explode(',', $j['location'])[0]), $all_jobs)));
sort($locations);

$more_jobs = array_values(array_filter($all_jobs, function ($j) use ($q_filter, $loc_filter, $emp_filter, $exp_filter) {
    if (!empty($j['is_applied']) || ($j['ja_action'] ?? '') === 'skipped') return false;
    if ($loc_filter !== '' && stripos($j['location'], $loc_filter) === false) return false;
    if ($emp_filter !== '' && strcasecmp($j['employment'], $emp_filter) !== 0) return false;
    if ($exp_filter !== '' && strcasecmp($j['exp'], $exp_filter) !== 0) return false;
    if ($q_filter !== '') {
        $hay = strtolower($j['title'] . ' ' . $j['company'] . ' ' . $j['location'] . ' ' . implode(' ', $j['skills'] ?? []));
        if (strpos($hay, strtolower($q_filter)) === false) return false;
    }
    return true;
}));
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$total_more = count($more_jobs);
$total_pages = max(1, (int)ceil($total_more / $per_page));
$page = min($page, $total_pages);
$more_jobs_page = array_slice($more_jobs, ($page - 1) * $per_page, $per_page);

$flash = hs_flash_get();
$page_title  = 'Apply | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'seeker';
$active_page = 'jobs';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="jobs">
<div class="app">

<div class="topbar">
  <div style="flex:1">
    <h1>Apply</h1><a class="small-btn" href="<?= HS_REL ?>seeker/saved.php">Saved jobs</a>
    <p style="color:var(--muted);font-size:.82rem">Manage invitations, track applications, and discover more jobs</p>
  </div>
</div>

<div class="itabs" role="tablist" aria-label="Apply sections">
  <a href="<?= HS_REL ?>seeker/jobs.php?tab=invitation" class="itab<?= $tab === 'invitation' ? ' on' : '' ?>" style="text-decoration:none">
    Invitation<em><?= count($invitations) ?></em>
  </a>
  <a href="<?= HS_REL ?>seeker/jobs.php?tab=applied" class="itab<?= $tab === 'applied' ? ' on' : '' ?>" style="text-decoration:none">
    Applied<em><?= count($applied) ?></em>
  </a>
  <a href="<?= HS_REL ?>seeker/jobs.php?tab=more" class="itab<?= $tab === 'more' ? ' on' : '' ?>" style="text-decoration:none">
    More Jobs<em><?= count($more_jobs) ?></em>
  </a>
</div>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>

<?php if ($tab === 'invitation'): ?>
  <div class="jobs-grid">
    <?php if (empty($invitations)): ?>
      <div class="empty"><div class="em-ic"><?= hs_ic('mail') ?></div><h2>No invitations yet</h2><p>Employer invitations will appear here.</p></div>
    <?php else: ?>
      <?php foreach ($invitations as $inv): ?>
        <?php $st = $inv['status'] ?? 'Pending'; ?>
        <article class="jcard">
          <div>
            <div class="jtop">
              <?= hs_company_logo($inv['company'], 44) ?>
              <div style="flex:1">
                <h3><?= e($inv['title']) ?></h3>
                <p><?= e($inv['company']) ?></p>
              </div>
              <span class="status-pill <?= $st === 'Accepted' ? 'accepted' : ($st === 'Rejected' ? 'rejected' : '') ?>"><?= e($st) ?></span>
            </div>

            <div class="jgrid" style="margin-top:.85rem">
              <div class="kv"><span>Location</span><b><?= e($inv['location']) ?></b></div>
              <div class="kv"><span>Salary</span><b>₹<?= hs_lpa($inv['min']) ?>–<?= hs_lpa($inv['max']) ?> LPA</b></div>
              <div class="kv full"><span>Invitation date</span><b><?= e($inv['invited_at']) ?></b></div>
            </div>

            <?php if (!empty($inv['message'])): ?>
              <div class="inv-msg"><?= e($inv['message']) ?></div>
            <?php endif; ?>
          </div>

          <div class="jfoot">
            <span><?= e($inv['employment'] ?? 'Full Time') ?></span>
            <?php if ($st === 'Pending'): ?>
              <div class="card-actions">
                <form method="post" action="<?= HS_REL ?>seeker/jobs.php?tab=invitation" style="display:inline"><?= hs_csrf_field() ?>
                  <input type="hidden" name="apply_action" value="reject_inv">
                  <input type="hidden" name="inv_id" value="<?= (int)$inv['id'] ?>">
                  <button type="submit" class="btn btn-ghost sm" style="color:var(--err)">Reject</button>
                </form>
                <form method="post" action="<?= HS_REL ?>seeker/jobs.php?tab=invitation" style="display:inline"><?= hs_csrf_field() ?>
                  <input type="hidden" name="apply_action" value="accept_inv">
                  <input type="hidden" name="inv_id" value="<?= (int)$inv['id'] ?>">
                  <button type="submit" class="btn btn-primary sm">Accept</button>
                </form>
              </div>
            <?php else: ?>
              <span style="font-weight:700;color:var(--ink)"><?= e($st) ?></span>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

<?php elseif ($tab === 'applied'): ?>
  <div class="jobs-grid">
    <?php if (empty($applied)): ?>
      <div class="empty"><div class="em-ic"><?= hs_ic('job') ?></div><h2>No applications yet</h2><p>Apply to jobs from Home or More Jobs to track them here.</p><a href="<?= HS_REL ?>seeker/jobs.php?tab=more" class="btn btn-primary sm">Browse More Jobs</a></div>
    <?php else: ?>
      <?php foreach ($applied as $app): ?>
        <?php
          $st = $app['status'] ?? 'Applied';
          $pill_cls = $st === 'Shortlisted' ? 'shortlisted' : ($st === 'Under Review' ? 'review' : ($st === 'Rejected' ? 'rejected' : ''));
        ?>
        <article class="jcard">
          <div>
            <div class="jtop">
              <?= hs_company_logo($app['company'], 44) ?>
              <div style="flex:1">
                <h3><?= e($app['title']) ?></h3>
                <p><?= e($app['company']) ?></p>
              </div>
              <span class="status-pill <?= $pill_cls ?>"><?= e($st) ?></span>
            </div>

            <div class="jgrid" style="margin-top:.85rem">
              <div class="kv"><span>Application date</span><b><?= e($app['applied_at']) ?></b></div>
              <div class="kv"><span>Employment type</span><b><?= e($app['employment']) ?></b></div>
              <div class="kv full"><span>Location</span><b><?= e($app['location']) ?></b></div>
            </div>
          </div>

          <div class="jfoot">
            <span>Status: <b><?= e($st) ?></b></span>
            <span>₹<?= hs_lpa($app['min'] ?? 6) ?>–<?= hs_lpa($app['max'] ?? 10) ?> LPA</span>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

<?php else: ?>
  <form method="get" action="<?= HS_REL ?>seeker/jobs.php" class="filter-bar">
    <input type="hidden" name="tab" value="more">
    <input type="search" name="q" value="<?= e($q_filter) ?>" placeholder="Search title, company, skills…">
    <select name="loc" aria-label="Location filter">
      <option value="">All locations</option>
      <?php foreach ($locations as $l): ?>
        <option value="<?= e($l) ?>" <?= $loc_filter === $l ? 'selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="emp" aria-label="Employment type filter">
      <option value="">All types</option>
      <?php foreach (hs_employment_types() as $et): ?>
        <option value="<?= e($et) ?>" <?= $emp_filter === $et ? 'selected' : '' ?>><?= e($et) ?></option>
      <?php endforeach; ?>
    </select>
    <div style="display:flex;gap:.45rem">
      <select name="exp" aria-label="Experience filter" style="flex:1">
        <option value="">All experience</option>
        <?php foreach (hs_experience_options() as $ex): ?>
          <option value="<?= e($ex) ?>" <?= $exp_filter === $ex ? 'selected' : '' ?>><?= e($ex) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary sm">Filter</button>
    </div>
  </form>

  <div class="jobs-grid">
    <?php if (empty($more_jobs_page)): ?>
      <div class="empty"><div class="em-ic"><?= hs_ic('search') ?></div><h2>No data found</h2><p>Try clearing your search or filters.</p><a href="<?= HS_REL ?>seeker/jobs.php?tab=more" class="btn btn-ghost sm">Reset filters</a></div>
    <?php else: ?>
      <?php foreach ($more_jobs_page as $j): ?>
        <?php $is_ap = (bool)$j['is_applied']; ?>
        <article class="jcard">
          <div>
            <div class="jtop">
              <?= hs_company_logo($j['company'], 44) ?>
              <div style="flex:1">
                <h3><?= e($j['title']) ?></h3>
                <p><?= e($j['company']) ?></p>
              </div>
            </div>

            <div class="badges">
              <span class="badge b1"><?= e($j['employment']) ?></span>
              <span class="badge"><?= e($j['exp']) ?></span>
              <span class="badge b2"><?= e($j['workplace'] ?? 'Hybrid') ?></span>
            </div>

            <div class="jgrid">
              <div class="kv"><span>Salary</span><b>₹<?= hs_lpa($j['min']) ?>–<?= hs_lpa($j['max']) ?> LPA</b></div>
              <div class="kv"><span>Location</span><b><?= e($j['location']) ?></b></div>
            </div>

            <?php if (!empty($j['description'])): ?>
              <p class="jdesc"><?= e($j['description']) ?></p>
            <?php endif; ?>

            <?php if (!empty($j['skills'])): ?>
              <div class="tags">
                <?php foreach ($j['skills'] as $sk): ?><span class="tag sm"><?= e($sk) ?></span><?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="jfoot">
            <span>Posted <?= e($j['posted'] ?? 'Recently') ?></span>
            <?php if ($is_ap): ?>
              <span class="status-pill shortlisted">Applied ✓</span>
            <?php else: ?>
              <form method="post" action="<?= HS_REL ?>seeker/jobs.php?tab=more" style="display:inline"><?= hs_csrf_field() ?>
                <input type="hidden" name="apply_action" value="apply_more">
                <input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
                <button type="submit" class="btn btn-primary sm">Apply</button><button type="submit" class="btn btn-ghost sm" name="apply_action" value="save">Save job</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php if ($total_pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:.5rem;margin-top:1rem">
      <?php if ($page > 1): ?><a class="btn btn-ghost sm" href="<?= HS_REL ?>seeker/jobs.php?tab=more&page=<?= $page - 1 ?>&q=<?= urlencode($q_filter) ?>&loc=<?= urlencode($loc_filter) ?>&emp=<?= urlencode($emp_filter) ?>&exp=<?= urlencode($exp_filter) ?>">Previous</a><?php endif; ?>
      <span style="align-self:center;font-size:.85rem;color:var(--muted)">Page <?= $page ?> of <?= $total_pages ?></span>
      <?php if ($page < $total_pages): ?><a class="btn btn-ghost sm" href="<?= HS_REL ?>seeker/jobs.php?tab=more&page=<?= $page + 1 ?>&q=<?= urlencode($q_filter) ?>&loc=<?= urlencode($loc_filter) ?>&emp=<?= urlencode($emp_filter) ?>&exp=<?= urlencode($exp_filter) ?>">Next</a><?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

</div>
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
<script>
(() => {
  const qInp = document.querySelector('form.filter-bar input[name="q"]');
  if (!qInp) return;
  let t = null;
  qInp.addEventListener('input', () => {
    clearTimeout(t);
    t = setTimeout(() => qInp.form.submit(), 450);
  });
})();
</script>
</body></html>
