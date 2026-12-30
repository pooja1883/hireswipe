<?php
require_once dirname(__DIR__).'/includes/bootstrap.php';$u=hs_require_employer();
$q=hs_db()->prepare('SELECT j.title,j.status,u.full_name,a.status AS application_status,a.created_at FROM jobs j LEFT JOIN applications a ON a.job_id=j.id LEFT JOIN users u ON u.id=a.seeker_id WHERE j.employer_id=? ORDER BY j.id,a.id');$q->execute([$u['id']]);
header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="recruitment-report.csv"');
$out=fopen('php://output','w');fputcsv($out,['Job','Job status','Applicant','Application status','Applied at']);
foreach($q as $r)fputcsv($out,array_map(fn($v)=>preg_match('/^[=+\-@\t\r]/',(string)$v)?"'".$v:$v,array_values($r)));fclose($out);
