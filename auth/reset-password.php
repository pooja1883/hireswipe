<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
header('Referrer-Policy: no-referrer');
$token=(string)($_POST['token'] ?? $_GET['token'] ?? '');
$err=''; $valid=false;
if (preg_match('/^[a-f0-9]{64}$/D',$token)) {
    $pdo=hs_db(); $hash=hash('sha256',$token);
    $q=$pdo->prepare('SELECT user_id FROM password_resets WHERE token_hash=? AND expires_at>NOW() AND used_at IS NULL');
    $q->execute([$hash]); $valid=(bool)$q->fetchColumn();
    if ($_SERVER['REQUEST_METHOD']==='POST' && $valid) {
        $p=(string)($_POST['password']??'');
        if(strlen($p)<8 || strlen($p)>72 || $p!==($_POST['confirm_password']??null)) $err='Use 8–72 characters and matching passwords.';
        else {
            try {
                $pdo->beginTransaction();
                $q=$pdo->prepare('SELECT user_id FROM password_resets WHERE token_hash=? AND expires_at>NOW() AND used_at IS NULL FOR UPDATE');
                $q->execute([$hash]); $id=$q->fetchColumn();
                if (!$id) throw new RuntimeException('Reset link expired.');
                $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($p,PASSWORD_DEFAULT),$id]);
                $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=?')->execute([$id]);
                $pdo->commit(); hs_flash_set('Password updated. Sign in again.'); hs_redirect('index.php');
            } catch(Throwable $ex) { if($pdo->inTransaction()) $pdo->rollBack(); $err='Reset link is invalid or expired.'; }
        }
    }
}
$page_title='New Password | HireSwipe'; require dirname(__DIR__).'/includes/head.php';
?>
<body><main><div class="center"><div class="card"><h1>Set a new password</h1>
<?php if (!$valid): ?><div class="alert err">Invalid or expired reset link.</div><a href="<?= HS_REL ?>auth/forgot-password.php">Request a new link</a>
<?php else: ?><?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
<form method="post" action="<?= HS_REL ?>auth/reset-password.php"><?= hs_csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><div class="field"><label>New password</label><input type="password" name="password" minlength="8" maxlength="72" required></div><div class="field"><label>Confirm password</label><input type="password" name="confirm_password" required></div><button class="btn btn-primary btn-block">Update password</button></form><?php endif; ?>
<p><a href="<?= HS_REL ?>index.php">Back to sign in</a></p></div></div></main></body></html>
