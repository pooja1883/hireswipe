<?php
function hs_csrf_field(): string {
    $_SESSION['hs_csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars($_SESSION['hs_csrf'], ENT_QUOTES, 'UTF-8') . '">';
}
function hs_check_csrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' &&
        (!is_string($_POST['csrf'] ?? null) || empty($_SESSION['hs_csrf']) || !hash_equals($_SESSION['hs_csrf'], $_POST['csrf']))) {
        http_response_code(403); exit('Your form session expired. Go back, reload the page and try again.');
    }
}
function hs_rate_limit(string $key, int $limit, int $seconds): void {
    $now = time();
    $bucket = array_filter($_SESSION['hs_limits'][$key] ?? [], fn($t) => $t > $now - $seconds);
    if (count($bucket) >= $limit) { http_response_code(429); exit('Too many requests. Please try again later.'); }
    $bucket[] = $now; $_SESSION['hs_limits'][$key] = $bucket;
}
function hs_notify(int $uid, string $audience, string $type, string $title, string $description): void {
    $prefs = hs_get_notification_prefs_db($uid, $audience === 'employer' ? 'employer' : 'job_seeker');
    if (!$prefs['inapp'] || (isset($prefs['cats'][$type]) && !$prefs['cats'][$type])) return;
    hs_db()->prepare('INSERT INTO notifications (user_id,audience,notif_type,title,description) VALUES (?,?,?,?,?)')
        ->execute([$uid,$audience,$type,$title,$description]);
}
function hs_reset_deliver(string $email, string $token): void {
    $link = rtrim(HS_RESET_BASE_URL,'/') . '/auth/reset-password.php?token=' . rawurlencode($token);
    if (HS_DEMO_MODE) {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hireswipe-local-mail';
        if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new RuntimeException('Local mailbox unavailable');
        $file = $dir . DIRECTORY_SEPARATOR . hash('sha256',strtolower($email)) . '.txt';
        if (file_put_contents($file, "To: $email\nReset link: $link\nExpires in 30 minutes.\n", LOCK_EX) === false) throw new RuntimeException('Local mailbox unavailable');
        @chmod($file,0600);
    } elseif (!mail($email,'HireSwipe password reset',"Use this one-time link within 30 minutes:\n$link")) {
        throw new RuntimeException('Reset email delivery failed');
    }
}
function hs_generate_meeting_link(int $jobId, int $employerId, int $seekerId): string {
    return 'https://meet.jit.si/HireSwipe-' . $jobId . '-' . $employerId . '-' . $seekerId . '-' . bin2hex(random_bytes(4));
}
function hs_upload(string $field,string $kind,int $uid): ?array {
    $f=$_FILES[$field]??null;
    if(!$f || $f['error']===UPLOAD_ERR_NO_FILE) return null;
    if($f['error']!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Upload failed. Check the file size and try again.');
    $image=!in_array($kind,['resumes','tickets'],true); $max=$image?1*1024*1024:5*1024*1024;
    if($f['size']>$max || $f['size']<1) throw new RuntimeException($image?'Image must be at most 1 MB.':'PDF must be at most 5 MB.');
    $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION)); $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $allowed=$image?['png'=>['image/png'],'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg']]:['pdf'=>['application/pdf']];
    if(!isset($allowed[$ext]) || !in_array($mime,$allowed[$ext],true) || ($image&&!getimagesize($f['tmp_name']))) throw new RuntimeException($image?'Upload a valid JPG or PNG image.':'Upload a valid PDF file.');
    $root=dirname(__DIR__);$dir=$root.'/uploads/'.$kind;
    if(!is_dir($dir)&&!mkdir($dir,0750,true))throw new RuntimeException('Could not create upload folder.');
    $name=$uid.'_'.bin2hex(random_bytes(12)).'.'.$ext;
    if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Could not save upload.');
    $kb = $f['size'] / 1024;
    $sizeLabel = $kb >= 1024 ? round($kb / 1024, 2) . ' MB' : round($kb) . ' KB';
    return ['path'=>'uploads/'.$kind.'/'.$name,'orig_name'=>basename((string)$f['name']),'size'=>$sizeLabel,'date'=>date('d M Y')];
}
