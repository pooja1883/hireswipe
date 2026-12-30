<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];
$pdo = hs_db();

$ep = hs_get_employer_profile_db($uid);
$sal = (float)($ep['salary'] ?? 0);
$unread_cnt = hs_db_unread_count($uid, 'employer');
$flash = hs_flash_get();

$stAcc = $pdo->prepare("SELECT COUNT(*) FROM candidate_actions WHERE employer_id = :eid AND action = 'accepted'");
$stAcc->execute([':eid' => $uid]);
$acc_cnt = (int)$stAcc->fetchColumn();

$stJobs = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = :eid");
$stJobs->execute([':eid' => $uid]);
$jobs_cnt = (int)$stJobs->fetchColumn();

$stInt = $pdo->prepare("SELECT COUNT(*) FROM interviews WHERE employer_id = :eid");
$stInt->execute([':eid' => $uid]);
$int_cnt = (int)$stInt->fetchColumn();

$page_title  = 'Profile | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'employer';
$active_page = 'profile';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="profile">
<div class="app">
<div class="pcover"></div>
<div class="phead">
  <div class="avwrap">
    <div class="pavatar" id="pavatar" style="background-image:url(<?= e(hs_url($ep['logo'] ?: 'assets/img/company.svg')) ?>)"></div>
  </div>
  <h1 id="pname"><?= e($ep['company_name'] ?: $user['full_name']) ?></h1>
  <p id="pcomp"><?= e($ep['industry'] ?: 'Industry') ?> · <?= e($ep['location'] ?: 'Location') ?></p>
  <div class="pedit"><a class="btn btn-ghost sm" href="<?= HS_REL ?>employer/edit-profile.php">Edit profile</a></div>
</div>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner" style="margin-top:.8rem"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>

<div class="stats">
  <div class="stat"><b id="s-acc"><?= $acc_cnt ?></b><span>Accepted</span></div>
  <div class="stat"><b id="s-jobs"><?= $jobs_cnt ?></b><span>Open jobs</span></div>
  <div class="stat"><b id="s-int"><?= $int_cnt ?></b><span>Interviews</span></div>
</div>

<div class="sec-t">Company details</div>
<div class="rows" id="pcompany">
  <div class="r"><span>Company name</span><b><?= e($ep['company_name'] ?: '—') ?></b></div>
  <div class="r"><span>Industry</span><b><?= e($ep['industry'] ?: '—') ?></b></div>
  <div class="r"><span>Headquarters</span><b><?= e($ep['location'] ?: '—') ?></b></div>
  <div class="r"><span>Website</span><b><?= e($ep['website'] ?: '—') ?></b></div>
  <div class="r col"><span>About</span><p><?= e($ep['about'] ?: 'No description added.') ?></p></div>
</div>

<div class="sec-t">Hiring role</div>
<div class="rows" id="prole">
  <div class="r"><span>Position</span><b><?= e($ep['position_title'] ?: '—') ?></b></div>
  <div class="r"><span>Employment type</span><b><?= e($ep['employment_type'] ?: '—') ?></b></div>
  <div class="r"><span>Salary</span><b><?= $sal > 0 ? '₹' . hs_lpa($sal / 100000) . ' LPA' : 'Not disclosed' ?></b></div>
  <div class="r col"><span>Job details</span><p><?= e($ep['job_details'] ?: 'No details added.') ?></p></div>
</div>

<div class="sec-t">Account</div>
<div class="rows" id="pacct">
  <div class="r"><span>Contact person</span><b><?= e($user['full_name']) ?></b></div>
  <div class="r"><span>Email</span><b><?= e($ep['email']) ?></b></div>
  <div class="r"><span>Mobile</span><b><?= e(($ep['country_code'] ?: '+91') . ' ' . ($ep['mobile'] ?? '')) ?></b></div>
</div>

<div class="sec-t">Account &amp; Settings</div>
<a class="bell-row" href="<?= HS_REL ?>employer/edit-profile.php"><span class="ic"><?= hs_ic('user') ?></span><div><b>Edit profile</b><small>Update company details and logo</small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<a class="bell-row" href="<?= HS_REL ?>employer/notifications.php"><span class="ic"><?= hs_ic('bell') ?></span><div><b>All notifications</b><small><?= $unread_cnt ? $unread_cnt . ' unread' : 'All caught up' ?></small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<a class="bell-row" href="<?= HS_REL ?>employer/settings.php"><span class="ic"><?= hs_ic('settings') ?></span><div><b>Push notification</b><small>Notification Center preferences</small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<a class="bell-row" href="<?= HS_REL ?>account/plans.php"><span class="ic"><?= hs_ic('wallet') ?></span><div><b>Update plan</b><small>Manage your trial or subscription plan</small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<form method="post" action="<?= HS_REL ?>auth/switch-role.php" style="margin-top:.6rem"><?= hs_csrf_field() ?><button type="submit" class="btn btn-ghost btn-block">Switch user (Job Seeker)</button></form>
<form method="post" action="<?= HS_REL ?>auth/logout.php" style="margin-top:.6rem"><?= hs_csrf_field() ?><button type="submit" class="btn btn-ghost logout btn-block">Sign out</button></form>
</div>
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
</body></html>
