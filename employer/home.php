<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];
$pdo = hs_db();

$all_cands = hs_db_candidates_for_employer($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['swipe_action'] ?? '';
    $cid = (int)($_POST['cand_id'] ?? 0);
    if (in_array($act,['accept','reject'],true) && !in_array($cid,array_column($all_cands,'id'),true)) { hs_flash_set('Invalid candidate.','err'); hs_redirect('employer/home.php'); }
    if ($act === 'accept' && $cid > 0) {
        $pdo->prepare(
            "INSERT INTO candidate_actions (employer_id, seeker_id, action) VALUES (:eid, :sid, 'accepted')
             ON DUPLICATE KEY UPDATE action = 'accepted', updated_at = NOW()"
        )->execute([':eid' => $uid, ':sid' => $cid]);

        // I1: Check if candidate already showed interest in any of this employer's active jobs -> auto-create interview
        $stMatch = $pdo->prepare(
            "SELECT a.job_id FROM applications a
             JOIN jobs j ON j.id = a.job_id
             WHERE j.employer_id = :eid AND j.is_deleted = 0 AND a.seeker_id = :sid AND a.seeker_interested = 1
             ORDER BY a.id DESC LIMIT 1"
        );
        $stMatch->execute([':eid' => $uid, ':sid' => $cid]);
        $matchedJid = (int)$stMatch->fetchColumn();
        if ($matchedJid > 0) {
            $pdo->prepare('UPDATE applications SET employer_interested = 1 WHERE job_id = :jid AND seeker_id = :sid')
                ->execute([':jid' => $matchedJid, ':sid' => $cid]);
            hs_create_interview_if_missing($uid, $cid, $matchedJid, 'Match Interview');
            hs_flash_set('Mutual match! Interview scheduled with video link.', 'ok');
        }
        hs_redirect('employer/home.php');
    } elseif ($act === 'reject' && $cid > 0) {
        $pdo->prepare(
            "INSERT INTO candidate_actions (employer_id, seeker_id, action) VALUES (:eid, :sid, 'rejected')
             ON DUPLICATE KEY UPDATE action = 'rejected', updated_at = NOW()"
        )->execute([':eid' => $uid, ':sid' => $cid]);
        hs_redirect('employer/home.php');
    }
}

$queue = array_values(array_filter($all_cands, fn($c) => empty($c['emp_action'])));
$unread_cnt = hs_db_unread_count($uid, 'employer');

$page_title  = 'Home | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'employer';
$active_page = 'home';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="home">
<div class="app">
<div class="searchbar">
  <a class="sb-main" href="<?= HS_REL ?>employer/search.php"><span data-ic="search"><?= hs_ic('search') ?></span>Search by location, industry…</a>
  <a class="bell" href="<?= HS_REL ?>employer/notifications.php" aria-label="Notifications">
    <?= hs_ic('bell') ?>
    <?php if ($unread_cnt > 0): ?><span class="dot"><?= $unread_cnt ?></span><?php endif; ?>
  </a>
</div>

<?php if (!empty($queue)): ?>
  <p id="hint"><?= count($queue) ?> candidate<?= count($queue) === 1 ? '' : 's' ?> left · swipe right to accept, left to reject</p>
  <div class="deck" id="deck" data-php-swipe="1">
    <?php
      $stack = array_reverse(array_slice($queue, 0, 3));
      $top_cand = end($stack);
    ?>
    <?php foreach ($stack as $idx => $c): ?>
      <?php $depth = count($stack) - 1 - $idx; ?>
      <div class="swipe-card" style="background-image:url(<?= e(hs_url($c['img'])) ?>);transform:translateY(<?= $depth * 12 ?>px) scale(<?= 1 - $depth * 0.05 ?>);<?= $depth > 0 ? 'pointer-events:none;' : '' ?>">
        <div class="stamp yes">ACCEPT</div>
        <div class="stamp no">REJECT</div>
        <div class="sc-info">
          <h2><?= e($c['name']) ?>, <?= (int)$c['age'] ?></h2>
          <p><?= e($c['role']) ?></p>
          <span class="sc-loc"><?= hs_ic('pin') ?><?= e($c['location']) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <table class="mini" id="mini">
    <thead><tr><th>Name</th><th>Experience</th><th>Industry</th><th>Expected salary</th></tr></thead>
    <tbody>
      <tr>
        <td><?= e($top_cand['name']) ?></td>
        <td><?= e($top_cand['exp']) ?></td>
        <td><?= e($top_cand['industry']) ?></td>
        <td><?= e($top_cand['salary']) ?></td>
      </tr>
    </tbody>
  </table>

  <form method="post" action="<?= HS_REL ?>employer/home.php" id="form-reject" class="hidden"><?= hs_csrf_field() ?>
    <input type="hidden" name="swipe_action" value="reject">
    <input type="hidden" name="cand_id" value="<?= (int)$top_cand['id'] ?>">
  </form>
  <form method="post" action="<?= HS_REL ?>employer/home.php" id="form-accept" class="hidden"><?= hs_csrf_field() ?>
    <input type="hidden" name="swipe_action" value="accept">
    <input type="hidden" name="cand_id" value="<?= (int)$top_cand['id'] ?>">
  </form>

  <div class="swipe-actions">
    <button type="submit" form="form-reject" class="round no" id="btn-no" aria-label="Reject"><?= hs_ic('x') ?></button>
    <button type="submit" form="form-accept" class="round yes" id="btn-yes" aria-label="Accept"><?= hs_ic('check') ?></button>
  </div>
<?php else: ?>
  <div class="empty" id="empty">
    <div class="em-ic"><?= hs_ic('deck') ?></div>
    <h2>No data found</h2>
    <p>You've reviewed every candidate for now.</p>
  </div>
<?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
<script src="<?= HS_REL ?>assets/js/employer.js?v=2"></script>
</body></html>
