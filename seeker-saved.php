<?php
require_once __DIR__.'/includes/bootstrap.php';$u=hs_require_seeker();$pdo=hs_db();
$q=$pdo->prepare('SELECT j.* FROM saved_jobs s JOIN jobs j ON j.id=s.job_id WHERE s.seeker_id=? ORDER BY s.created_at DESC');$q->execute([$u['id']]);$rows=$q->fetchAll();
$page_title='Saved Jobs | HireSwipe';$extra_css=['assets/employer.css'];$nav_role='seeker';$active_page='jobs';require __DIR__.'/includes/head.php';
?><body class="emp"><div class="app"><div class="topbar"><a href="seeker-jobs.php?tab=more" class="iconbtn"><?= hs_ic('back') ?></a><h1>Saved jobs</h1></div>
<?php if(!$rows):?><p>No saved jobs yet. <a href="seeker-jobs.php?tab=more">Browse jobs</a></p><?php endif;?>
<?php foreach($rows as $j):?><div class="ecard"><h2><?= e($j['title']) ?></h2><p><?= e($j['company']) ?> · <?= e($j['location']) ?></p><p><?= e($j['status']) ?> · Deadline <?= e($j['deadline']) ?></p><form method="post" action="seeker-jobs.php"><?= hs_csrf_field() ?><input type="hidden" name="job_id" value="<?= $j['id'] ?>"><button class="btn btn-ghost sm" name="apply_action" value="unsave">Remove</button><?php if($j['status']==='active'&&$j['deadline']>=date('Y-m-d')):?><button name="apply_action" value="apply_more" class="btn btn-primary sm">Apply</button><?php endif;?></form></div><?php endforeach;?></div><?php require __DIR__.'/includes/bnav.php';?></body></html>
