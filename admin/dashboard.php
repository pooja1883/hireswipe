<?php
require_once dirname(__DIR__).'/includes/bootstrap.php';
$u=hs_require_auth(); if($u['role']!=='admin')hs_redirect_for_user($u);
$pdo=hs_db();$q=$pdo->prepare('SELECT admin_level FROM admin_users WHERE user_id=?');$q->execute([$u['id']]);if(!$q->fetchColumn()){http_response_code(403);exit('Admin access not authorized.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=(int)($_POST['user_id']??0);$active=($_POST['action']??'')==='activate'?1:0;
 $q=$pdo->prepare("UPDATE users SET is_active=? WHERE id=? AND role IN ('employer','job_seeker')");$q->execute([$active,$id]);hs_flash_set('Account status updated.');hs_redirect('admin/dashboard.php');
}
$counts=[];foreach(['Employers'=>"SELECT COUNT(*) FROM users WHERE role='employer'",'Job seekers'=>"SELECT COUNT(*) FROM users WHERE role='job_seeker'",'Jobs'=>'SELECT COUNT(*) FROM jobs','Applications'=>'SELECT COUNT(*) FROM applications','Interviews'=>'SELECT COUNT(*) FROM interviews'] as $label=>$sql)$counts[$label]=$pdo->query($sql)->fetchColumn();
$rows=$pdo->query("SELECT id,full_name,email,role,is_active FROM users WHERE role IN ('employer','job_seeker') ORDER BY id DESC")->fetchAll();$flash=hs_flash_get();$page_title='Admin | HireSwipe';$extra_css=['assets/css/employer.css'];require dirname(__DIR__).'/includes/head.php';
?><body class="emp"><div class="app"><div class="topbar"><h1>Admin dashboard</h1><form method="post" action="<?= HS_REL ?>auth/logout.php"><?= hs_csrf_field() ?><button class="btn btn-ghost sm">Sign out</button></form></div>
<?php if($flash):?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif;?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px"><?php foreach($counts as $k=>$v):?><div class="ecard"><h2><?= e($v) ?></h2><p><?= e($k) ?></p></div><?php endforeach;?></div>
<h2>User management</h2><?php foreach($rows as $r):?><div class="ecard"><strong><?= e($r['full_name']) ?></strong><p><?= e($r['email']) ?> · <?= e($r['role']) ?> · <?= $r['is_active']?'Active':'Inactive' ?></p><form method="post"><?= hs_csrf_field() ?><input type="hidden" name="user_id" value="<?= $r['id'] ?>"><button name="action" value="<?= $r['is_active']?'deactivate':'activate' ?>" class="btn btn-ghost sm"><?= $r['is_active']?'Deactivate':'Activate' ?></button></form></div><?php endforeach;?></div></body></html>
