<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_seeker();
$uid = (int)$user['id'];
$pdo = hs_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_cv'])) {
    $pdo->prepare('UPDATE seeker_profiles SET resume = NULL, resume_size = NULL, resume_date = NULL, updated_at = NOW() WHERE user_id = :uid')
        ->execute([':uid' => $uid]);
    hs_flash_set('CV removed', 'ok');
    hs_redirect('seeker/profile.php');
}

$sp = hs_get_seeker_profile_db($uid);
$ctc = (float)($sp['expected_ctc'] ?? 0);
$skills = array_values(array_filter(array_map('trim', explode(',', (string)($sp['skills'] ?? '')))));
$unread_cnt = hs_db_unread_count($uid, 'seeker');
$flash = hs_flash_get();

$stApp = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE seeker_id = :sid');
$stApp->execute([':sid' => $uid]);
$app_cnt = (int)$stApp->fetchColumn();

$stSav = $pdo->prepare('SELECT COUNT(*) FROM saved_jobs WHERE seeker_id = :sid');
$stSav->execute([':sid' => $uid]);
$sav_cnt = (int)$stSav->fetchColumn();

$stInt = $pdo->prepare('SELECT COUNT(*) FROM interviews WHERE seeker_id = :sid');
$stInt->execute([':sid' => $uid]);
$int_cnt = (int)$stInt->fetchColumn();

$page_title  = 'Profile | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'seeker';
$active_page = 'profile';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="profile">
<div class="app">
<div class="pcover"></div>
<div class="phead">
  <div class="avwrap">
    <div class="pavatar" id="pavatar" style="background-image:url(<?= e(hs_url($sp['photo'] ?: 'assets/img/user.svg')) ?>)"></div>
  </div>
  <h1 id="pname"><?= e($user['full_name']) ?></h1>
  <p id="pcomp"><?= e($sp['qualification'] ?: 'Candidate') ?> · <?= e($sp['city'] ?: 'India') ?></p>
  <div class="pedit"><a class="btn btn-ghost sm" href="<?= HS_REL ?>seeker/edit-profile.php">Edit profile</a></div>
</div>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner" style="margin-top:.8rem"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>

<div class="stats">
  <div class="stat"><b id="s-app"><?= $app_cnt ?></b><span>Applied</span></div>
  <div class="stat"><b id="s-sav"><?= $sav_cnt ?></b><span>Saved</span></div>
  <div class="stat"><b id="s-int"><?= $int_cnt ?></b><span>Interviews</span></div>
</div>

<div class="sec-t">Personal details</div>
<div class="rows" id="ppers">
  <div class="r"><span>Full name</span><b><?= e($user['full_name']) ?></b></div>
  <div class="r"><span>Email</span><b><?= e($sp['email']) ?></b></div>
  <div class="r"><span>Mobile</span><b><?= e(($sp['country_code'] ?: '+91') . ' ' . ($sp['mobile'] ?? '')) ?></b></div>
  <div class="r"><span>Date of birth</span><b><?= e($sp['dob'] ?: '—') ?></b></div>
  <div class="r"><span>Nationality</span><b><?= e($sp['nationality'] ?: 'Indian') ?></b></div>
  <div class="r"><span>Current city</span><b><?= e($sp['city'] ?: '—') ?></b></div>
</div>

<div class="sec-t">Education &amp; experience</div>
<div class="rows" id="pedu">
  <div class="r"><span>Highest qualification</span><b><?= e($sp['qualification'] ?: '—') ?></b></div>
  <div class="r"><span>Experience</span><b><?= e($sp['experience'] ?: '—') ?></b></div>
</div>

<div class="sec-t">Career preferences</div>
<div class="rows" id="pcar">
  <div class="r"><span>Expected CTC</span><b><?= $ctc > 0 ? '₹' . hs_lpa($ctc / 100000) . ' LPA' : 'Not specified' ?></b></div>
  <div class="r"><span>Employment type</span><b><?= e($sp['employment_type'] ?: '—') ?></b></div>
  <div class="r"><span>Target industry</span><b><?= e($sp['industry'] ?: '—') ?></b></div>
  <div class="r col"><span>Skills</span><div class="tags"><?php foreach ($skills as $s): ?><span class="tag"><?= e($s) ?></span><?php endforeach; ?></div></div>
</div>

<div class="sec-t">About me</div>
<div class="rows" id="pbio"><div class="r col"><p><?= e($sp['bio'] ?: 'No summary added.') ?></p></div></div>

<div class="sec-t">Resume / CV</div>
<div class="rows" id="pres">
  <?php if (!empty($sp['resume'])): ?>
    <div class="r"><span class="fileic"><?= hs_ic('file') ?></span><div style="flex:1;min-width:0"><b style="display:block;text-align:left;word-break:break-all"><?= e(basename((string)$sp['resume'])) ?></b><small style="color:var(--muted)"><?= e(($sp['resume_size'] ?: '248 KB') . ' · Uploaded ' . ($sp['resume_date'] ?: 'Recently')) ?></small></div><a class="small-btn" href="<?= HS_REL ?>account/resume-download.php?id=<?= $uid ?>">Download</a></div>
  <?php else: ?>
    <div class="r"><span>No resume uploaded</span></div>
  <?php endif; ?>
</div>
<div class="cvact">
  <a class="btn btn-ghost sm" href="<?= HS_REL ?>seeker/edit-profile.php"><?= !empty($sp['resume']) ? 'Replace CV' : 'Upload CV' ?></a>
  <?php if (!empty($sp['resume'])): ?>
    <form method="post" action="<?= HS_REL ?>seeker/profile.php" style="display:inline"><?= hs_csrf_field() ?><button type="submit" name="remove_cv" value="1" class="btn btn-ghost sm" style="color:var(--err)">Remove</button></form>
  <?php endif; ?>
</div>

<div class="sec-t">Account &amp; Settings</div>
<a class="bell-row" href="<?= HS_REL ?>seeker/edit-profile.php"><span class="ic"><?= hs_ic('user') ?></span><div><b>Edit profile</b><small>Update details, picture, tickets and CV</small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<a class="bell-row" href="<?= HS_REL ?>seeker/notifications.php"><span class="ic"><?= hs_ic('bell') ?></span><div><b>All notifications</b><small><?= $unread_cnt ? $unread_cnt . ' unread' : 'All caught up' ?></small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<a class="bell-row" href="<?= HS_REL ?>seeker/settings.php"><span class="ic"><?= hs_ic('settings') ?></span><div><b>Push notification</b><small>Notification Center preferences</small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<a class="bell-row" href="<?= HS_REL ?>account/plans.php"><span class="ic"><?= hs_ic('wallet') ?></span><div><b>Update plan</b><small>Manage your trial or subscription plan</small></div><span style="color:var(--muted)"><?= hs_ic('chevron') ?></span></a>
<form method="post" action="<?= HS_REL ?>auth/switch-role.php" style="margin-top:.6rem"><?= hs_csrf_field() ?><button type="submit" class="btn btn-ghost btn-block">Switch user (Employer)</button></form>
<form method="post" action="<?= HS_REL ?>auth/logout.php" style="margin-top:.6rem"><?= hs_csrf_field() ?><button type="submit" class="btn btn-ghost logout btn-block">Sign out</button></form>
</div>
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
</body></html>
