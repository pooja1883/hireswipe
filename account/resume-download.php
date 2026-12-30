<?php
require_once dirname(__DIR__).'/includes/bootstrap.php';$u=hs_require_auth();$id=(int)($_GET['id']??0);$pdo=hs_db();
$allowed=$u['role']==='job_seeker' && (int)$u['id']===$id;
if($u['role']==='employer'){
 $q=$pdo->prepare('SELECT 1 FROM applications a JOIN jobs j ON j.id=a.job_id WHERE j.employer_id=? AND a.seeker_id=? LIMIT 1');$q->execute([$u['id'],$id]);$allowed=(bool)$q->fetchColumn();
}
if(!$allowed){http_response_code(403);exit('Access denied.');}
$q=$pdo->prepare('SELECT resume FROM seeker_profiles WHERE user_id=?');$q->execute([$id]);$path=(string)$q->fetchColumn();
$base=realpath(dirname(__DIR__).'/uploads/resumes');$file=realpath(dirname(__DIR__).'/'.$path);
if(!$file||!$base||!str_starts_with($file,$base.DIRECTORY_SEPARATOR)||!is_file($file)){http_response_code(404);exit('Resume unavailable.');}
header('Content-Type: application/octet-stream');header('X-Content-Type-Options: nosniff');header('Content-Disposition: attachment; filename="resume.'.pathinfo($file,PATHINFO_EXTENSION).'"');header('Content-Length: '.filesize($file));readfile($file);
