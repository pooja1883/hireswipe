<?php
require_once __DIR__ . '/includes/bootstrap.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $p1 = (string)($_POST['password'] ?? '');
    $p2 = (string)($_POST['confirm_password'] ?? '');
    if ($e1 = hs_val_email($email)) $err = $e1;
    elseif (strlen($p1) < 8) $err = 'Password must be at least 8 characters.';
    elseif ($p1 !== $p2) $err = 'Passwords do not match.';
    else {
        $stmt = hs_db()->prepare('UPDATE users SET password_hash = :h, updated_at = NOW() WHERE email = :em');
        $stmt->execute([':h' => password_hash($p1, PASSWORD_DEFAULT), ':em' => $email]);
        hs_flash_set('Password updated! Sign in with your new password.', 'ok');
        hs_redirect('index.php');
    }
}
$flash = hs_flash_get();
$page_title = 'New Password | HireSwipe';
require __DIR__ . '/includes/head.php';
?>
<body>
<header class="nav"><div class="nav-in">
<a class="brand" href="index.php"><span class="logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span>Hire<b>Swipe</b></a>
<div class="nav-actions"><a href="index.php">Sign In</a><a class="btn btn-primary" style="padding:.5rem 1rem;font-size:.88rem" href="signup.php">Create Account</a></div></div></header>
<main>
<div class="center"><div class="card">
<div class="head"><h1>Set a new password</h1><p>Choose something secure you'll remember</p></div>
<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>
<?php if ($err !== ''): ?><div class="alert err"><span><?= e($err) ?></span></div><?php endif; ?>
<form method="post" action="reset-password.php" class="form">
<div class="field"><label for="re">Email address</label><input type="email" id="re" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com" required></div>
<div class="field"><label for="np">New password</label><div class="pw"><input type="password" id="np" name="password" placeholder="Minimum 8 characters" required minlength="8"><button type="button" aria-label="Show or hide password"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></div></div>
<div class="field"><label for="cp">Confirm password</label><input type="password" id="cp" name="confirm_password" placeholder="Re-type password" required></div>
<button class="btn btn-primary btn-block">Update password</button></form></div></div>
</main>
<footer class="footer">&copy; 2026 HireSwipe. Matching talent with vision.</footer>
<script src="assets/app.js"></script>
</body></html>
