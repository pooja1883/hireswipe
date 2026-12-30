<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];
$pdo = hs_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_all'])) {
        $pdo->prepare("UPDATE notifications SET is_read = 1, is_fresh = 0, updated_at = NOW() WHERE user_id = :uid AND audience = 'employer'")
            ->execute([':uid' => $uid]);
    } elseif (isset($_POST['mark_one'])) {
        $nid = (int)$_POST['mark_one'];
        if ($nid > 0) {
            $pdo->prepare("UPDATE notifications SET is_read = 1, is_fresh = 0, updated_at = NOW() WHERE id = :nid AND user_id = :uid")
                ->execute([':nid' => $nid, ':uid' => $uid]);
        }
    }
    hs_redirect('employer/notifications.php');
}

$all = hs_db_notifications($uid, 'employer');
$unread_list = array_values(array_filter($all, fn($n) => (int)$n['is_read'] === 0));
$tab = ($_GET['tab'] ?? 'all') === 'unread' ? 'unread' : 'all';
$shown = $tab === 'unread' ? $unread_list : $all;

$page_title  = 'Notifications | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'employer';
$active_page = 'profile';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="notifications">
<div class="app">
<div class="topbar">
  <a class="iconbtn" href="<?= HS_REL ?>employer/home.php" aria-label="Back"><?= hs_ic('back') ?></a>
  <h1>Notifications</h1>
  <a class="iconbtn" href="<?= HS_REL ?>employer/settings.php" aria-label="Notification settings"><?= hs_ic('settings') ?></a>
</div>
<div style="display:flex;align-items:center;gap:.8rem;margin-bottom:.9rem">
  <div class="itabs two" id="ntabs" style="flex:1;margin:0">
    <a href="<?= HS_REL ?>employer/notifications.php?tab=all" class="itab<?= $tab === 'all' ? ' on' : '' ?>" style="text-decoration:none">All<em><?= count($all) ?></em></a>
    <a href="<?= HS_REL ?>employer/notifications.php?tab=unread" class="itab<?= $tab === 'unread' ? ' on' : '' ?>" style="text-decoration:none">Unread<em><?= count($unread_list) ?></em></a>
  </div>
  <form method="post" action="<?= HS_REL ?>employer/notifications.php"><?= hs_csrf_field() ?>
    <button type="submit" name="mark_all" value="1" class="small-btn" id="readall">Mark all read</button>
  </form>
</div>
<div class="nlist" id="nlist">
  <?php if (empty($shown)): ?>
    <div class="empty"><div class="em-ic"><?= hs_ic('bell') ?></div><h2>You are all caught up</h2><p>No notifications in this view.</p></div>
  <?php else: ?>
    <?php foreach ($shown as $n): ?>
      <div class="nitem<?= (int)$n['is_read'] === 0 ? ' fresh' : '' ?>">
        <div class="nimg" style="background-image:url(<?= e(hs_url($n['img'])) ?>)"></div>
        <div class="nbody">
          <h3><?= e($n['title']) ?></h3>
          <p><?= e($n['desc']) ?></p>
        </div>
        <span class="ntime"><?= e($n['time']) ?></span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
</div>
</body></html>
