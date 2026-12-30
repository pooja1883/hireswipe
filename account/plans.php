<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$user = hs_require_auth();
if (($user['role'] ?? '') === 'admin') hs_redirect('admin/dashboard.php');
$uid = (int)$user['id'];
$active = hs_active_role($user);
$backUrl = $active === 'employer' ? 'employer/profile.php' : 'seeker/profile.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan = trim((string)($_POST['plan'] ?? ''));
    $durations = ['monthly' => '+1 month', 'quarterly' => '+3 months', 'yearly' => '+1 year'];
    if (!isset($durations[$plan])) {
        hs_flash_set('Please choose a valid plan.', 'err');
    } else {
        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime($durations[$plan]));
        hs_db()->prepare('INSERT INTO subscriptions (user_id, plan, start_date, end_date) VALUES (?, ?, ?, ?)')
            ->execute([$uid, $plan, $start, $end]);
        hs_flash_set('Plan updated to ' . ucfirst($plan) . ' (' . $start . ' to ' . $end . ').', 'ok');
    }
    hs_redirect('account/plans.php');
}

$sub = hs_get_subscription($uid);
$flash = hs_flash_get();
$page_title = 'Update Plan | HireSwipe';
$extra_css = ['assets/css/employer.css'];
$nav_role = $active === 'employer' ? 'employer' : 'seeker';
$active_page = 'profile';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="plans">
<div class="app">
<div class="topbar">
  <a class="iconbtn" href="<?= e($backUrl) ?>" aria-label="Back"><?= hs_ic('back') ?></a>
  <h1>Update Plan</h1>
</div>

<?php if ($sub['expired']): ?>
  <div class="alert err flash-banner"><span>Your free 14 days trial has expired. Please choose a paid plan to continue.</span></div>
<?php else: ?>
  <div class="ecard" style="margin-bottom:1rem">
    <strong>Current Plan: <?= e(ucfirst($sub['plan'])) ?></strong>
    <p style="color:var(--muted);margin-top:.25rem">Active from <?= e($sub['start_date']) ?> to <?= e($sub['end_date']) ?></p>
  </div>
<?php endif; ?>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>

<div class="list grid-2">
  <?php
    $plans = [
      ['monthly', 'Monthly', '1-month full access'],
      ['quarterly', 'Quarterly', '3-month full access'],
      ['yearly', 'Yearly', '12-month full access'],
    ];
  ?>
  <?php foreach ($plans as [$key, $title, $desc]): ?>
    <article class="jcard">
      <h3><?= e($title) ?></h3>
      <p style="color:var(--muted);margin:.4rem 0 1rem"><?= e($desc) ?></p>
      <form method="post" action="<?= HS_REL ?>account/plans.php">
        <?= hs_csrf_field() ?>
        <input type="hidden" name="plan" value="<?= e($key) ?>">
        <button type="submit" class="btn btn-primary btn-block">Get Started</button>
      </form>
    </article>
  <?php endforeach; ?>
</div>

</div>
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
</body></html>