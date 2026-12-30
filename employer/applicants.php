<?php
require_once dirname(__DIR__).'/includes/bootstrap.php';
$user=hs_require_employer(); $uid=(int)$user['id']; $pdo=hs_db();
$jobs=hs_db_employer_jobs($uid);
$jid=(int)($_GET['job_id']??$_POST['job_id']??($jobs[0]['id']??0));
$job=null; foreach($jobs as $j) if($j['id']===$jid) $job=$j;
$candidates=hs_db_candidates_for_employer($uid); $selected=(int)($_GET['candidate']??0);
$statuses=['Applied','Under Review','Shortlisted','Interview Scheduled','Accepted','Rejected'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if(!$job){hs_flash_set('Select one of your own jobs.','err');}
    elseif($act==='status'){
        $aid=(int)($_POST['application_id']??0); $status=(string)($_POST['status']??'');
        $q=$pdo->prepare('SELECT seeker_id FROM applications WHERE id=? AND job_id=?');$q->execute([$aid,$jid]);$sid=$q->fetchColumn();
        if($sid && in_array($status,$statuses,true)){
            $pdo->prepare('UPDATE applications SET status=? WHERE id=? AND job_id=?')->execute([$status,$aid,$jid]);
            hs_notify((int)$sid,'seeker','app','Application updated',$job['title'].': '.$status); hs_flash_set('Application updated.');
        } else hs_flash_set('Invalid application or status.','err');
    }elseif($act==='invite'){
        $sid=(int)($_POST['seeker_id']??0);$message=trim((string)($_POST['message']??''));
        if($job['status']!=='active'||!in_array($sid,array_column($candidates,'id'),true)||strlen($message)>2000) hs_flash_set('Choose an active role and valid candidate.','err');
        else {
            $q=$pdo->prepare("INSERT IGNORE INTO invitations (employer_id,seeker_id,job_id,invitation_message) VALUES (?,?,?,?)");$q->execute([$uid,$sid,$jid,$message]);
            if($q->rowCount()){hs_notify($sid,'seeker','job','Job invitation',$job['company'].' invited you to apply for '.$job['title']);hs_flash_set('Invitation sent.');}
            else hs_flash_set('This candidate already has an invitation for this job.','err');
        }
    }
    hs_redirect('employer/applicants.php?job_id='.$jid);
}
$rows=[];$invs=[];if($job){
$q=$pdo->prepare('SELECT a.id,a.seeker_id,a.status,u.full_name,u.email,p.skills,p.resume FROM applications a JOIN users u ON u.id=a.seeker_id LEFT JOIN seeker_profiles p ON p.user_id=u.id WHERE a.job_id=? ORDER BY a.created_at DESC');$q->execute([$jid]);$rows=$q->fetchAll();
$q=$pdo->prepare('SELECT i.*,u.full_name FROM invitations i JOIN users u ON u.id=i.seeker_id WHERE i.job_id=? AND i.employer_id=?');$q->execute([$jid,$uid]);$invs=$q->fetchAll();}
$flash=hs_flash_get();$page_title='Applicants | HireSwipe';$extra_css=['assets/css/employer.css'];$nav_role='employer';$active_page='jobs';require dirname(__DIR__).'/includes/head.php';
?>
<body class="emp"><div class="app"><div class="topbar"><a href="<?= HS_REL ?>employer/jobs.php" class="iconbtn"><?= hs_ic('back') ?></a><h1>Applicants</h1><a href="<?= HS_REL ?>employer/report.php" class="small-btn">Export CSV</a></div>
<?php if($flash):?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif;?>
<form method="get" class="form"><div class="field"><label>Job posting</label><select name="job_id" onchange="this.form.submit()"><?php foreach($jobs as $j):?><option value="<?= $j['id'] ?>" <?= $j['id']===$jid?'selected':'' ?>><?= e($j['title']) ?></option><?php endforeach;?></select></div></form>
<?php if(!$job):?><p>No job selected. <a href="<?= HS_REL ?>employer/create-job.php">Create a job</a>.</p><?php else:?>
<div class="ecard"><h2><?= count($rows) ?> application<?= count($rows) === 1 ? '' : 's' ?></h2><?php if(!$rows):?><p>No applications yet.</p><?php endif;?>
<?php foreach($rows as $a):?><div class="field" style="padding:12px;border-bottom:1px solid #ddd"><strong><?= e($a['full_name']) ?></strong> · <span><?= e($a['email']) ?></span><p><?= e($a['skills']) ?></p>
<?php if($a['resume']):?><a href="<?= HS_REL ?>account/resume-download.php?id=<?= (int)$a['seeker_id'] ?>">Download resume</a><?php endif;?>
<form method="post"><?= hs_csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="job_id" value="<?= $jid ?>"><input type="hidden" name="application_id" value="<?= $a['id'] ?>"><select name="status"><?php foreach($statuses as $st):?><option <?= $st===$a['status']?'selected':'' ?>><?= e($st) ?></option><?php endforeach;?></select><button class="btn btn-primary sm">Update status</button></form></div><?php endforeach;?></div>
<div class="ecard"><h2>Invite candidate</h2><form method="post" class="form"><?= hs_csrf_field() ?><input type="hidden" name="action" value="invite"><input type="hidden" name="job_id" value="<?= $jid ?>"><div class="field"><label>Candidate</label><select name="seeker_id" required><option value="">Choose candidate</option><?php foreach($candidates as $c):?><option value="<?= $c['id'] ?>" <?= $selected===$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach;?></select></div><div class="field"><label>Message</label><textarea name="message" maxlength="2000" rows="3"></textarea></div><button class="btn btn-primary">Send invitation</button></form><h3>Sent invitations</h3><?php foreach($invs as $i):?><p><?= e($i['full_name']) ?> · <?= e($i['invitation_status']) ?></p><?php endforeach;?></div>
<?php endif;?></div><?php require dirname(__DIR__).'/includes/bnav.php';?></body></html>
