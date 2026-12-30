<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_seeker();
$uid = (int)$user['id'];

$pr = hs_get_notification_prefs_db($uid, 'job_seeker');
$sp = hs_get_seeker_profile_db($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset_prefs'])) {
        $next = hs_default_notification_prefs('job_seeker');
    } else {
        $cats = [];
        foreach (['job', 'app', 'interview', 'message', 'profile'] as $cat) {
            $cats[$cat] = isset($_POST['cat_' . $cat]);
        }
        $next = [
            'inapp'  => isset($_POST['inapp']),
            'cats'   => $cats,
            'email'  => isset($_POST['email']),
            'sms'    => isset($_POST['sms']),
            'remind' => (string)($_POST['remind'] ?? '30'),
        ];
    }
    hs_save_notification_prefs_db($uid, 'job_seeker', $next);
    hs_flash_set('Settings saved', 'ok');
    hs_redirect('seeker/settings.php');
}

$flash = hs_flash_get();
$page_title  = 'Notification settings | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'seeker';
$active_page = 'profile';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="settings" data-role="seeker">
<div class="app">
<div class="topbar"><a class="iconbtn" href="<?= HS_REL ?>seeker/profile.php" aria-label="Back"><?= hs_ic('back') ?></a><h1>Notification settings</h1></div>
<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>
<form method="post" action="<?= HS_REL ?>seeker/settings.php"><?= hs_csrf_field() ?>
  <div class="sec-t">In-app notifications</div>
  <div class="ecard setlist">
    <label class="setrow"><span class="st"><b>Show in-app notifications</b><small>Bell badge, notification list and home updates</small></span><span class="switch"><input type="checkbox" name="inapp" <?= !empty($pr['inapp']) ? 'checked' : '' ?>><i></i></span></label>
  </div>
  <div class="sec-t">Notify me about</div>
  <div class="ecard setlist">
    <?php foreach ([['job','Job recommendations','New roles that match your skills and preferences'],['app','Application updates','Shortlists and status changes from employers'],['interview','Interview reminders','Before live and upcoming interviews'],['message','Messages from employers','When an employer contacts you'],['profile','Profile views & tips','Who viewed your profile and ways to improve it']] as [$k,$t,$d]): ?>
      <label class="setrow"><span class="st"><b><?= e($t) ?></b><small><?= e($d) ?></small></span><span class="switch"><input type="checkbox" name="cat_<?= $k ?>" <?= !empty($pr['cats'][$k]) ? 'checked' : '' ?>><i></i></span></label>
    <?php endforeach; ?>
  </div>
  <div class="sec-t">Also send me</div>
  <div class="ecard setlist">
    <label class="setrow"><span class="st"><b>Email</b><small>To <?= e($sp['email'] ?: 'your email address') ?></small></span><span class="switch"><input type="checkbox" name="email" <?= !empty($pr['email']) ? 'checked' : '' ?>><i></i></span></label>
    <label class="setrow"><span class="st"><b>SMS</b><small>To <?= e((($sp['country_code'] ?? '+91') ?: '+91') . ' ' . ($sp['mobile'] ?? '')) ?></small></span><span class="switch"><input type="checkbox" name="sms" <?= !empty($pr['sms']) ? 'checked' : '' ?>><i></i></span></label>
  </div>
  <div class="sec-t">Interview reminders</div>
  <div class="ecard"><div class="field"><label for="rem">Remind me before an interview</label><select id="rem" name="remind"><?php foreach ([['0','At the start time'],['15','15 minutes before'],['30','30 minutes before'],['60','1 hour before'],['1440','1 day before']] as [$v,$l]): ?><option value="<?= $v ?>" <?= ($pr['remind'] ?? '30') === $v ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div></div>
  <div class="row" style="margin-top:1.1rem">
    <button type="submit" name="reset_prefs" value="1" class="btn btn-ghost" style="padding:.8rem">Reset defaults</button>
    <button type="submit" class="btn btn-primary" style="padding:.8rem">Save settings</button>
  </div>
</form>
</div>
</body></html>
