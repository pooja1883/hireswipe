<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hs_rate_limit('reset',5,900);
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!hs_val_email($email)) {
        $pdo = hs_db();
        $q = $pdo->prepare('SELECT id FROM users WHERE email=? AND is_active=1');
        $q->execute([$email]); $id=$q->fetchColumn();
        if ($id) {
            try {
                $token=bin2hex(random_bytes(32));
                $pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$id]);
                $pdo->prepare('INSERT INTO password_resets (user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))')->execute([$id,hash('sha256',$token)]);
                hs_reset_deliver($email,$token);
            } catch (Throwable $ex) { error_log($ex->getMessage()); }
        }
    }
    $msg = 'If the account exists, reset instructions have been sent. Check your email (local demo: server mailbox).';
}
$page_title='Reset Password | HireSwipe'; require dirname(__DIR__).'/includes/head.php';
?>
<body><main><div class="center"><div class="card"><div class="head"><h1>Reset password</h1><p>Request a one-time reset link.</p></div>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; ?>
<form method="post"><?= hs_csrf_field() ?><div class="field"><label>Email address</label><input type="email" name="email" required></div><button class="btn btn-primary btn-block">Send reset link</button></form>
<p class="foot"><a href="<?= HS_REL ?>index.php">Back to sign in</a></p></div></div></main></body></html>
