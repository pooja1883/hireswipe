<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hs_flash_set('Reset instructions sent! Choose a new password below.', 'ok');
    hs_redirect('reset-password.php');
}
$page_title = 'Reset Password | HireSwipe';
require __DIR__ . '/includes/head.php';
?>
<body>
<header class="nav"><div class="nav-in">
<a class="brand" href="index.php"><span class="logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span>Hire<b>Swipe</b></a>
<div class="nav-actions"><a href="index.php">Sign In</a><a class="btn btn-primary" style="padding:.5rem 1rem;font-size:.88rem" href="signup.php">Create Account</a></div></div></header>
<main>
<div class="center"><div class="card">
<div class="head"><h1>Reset password</h1><p>Enter your email and we'll send a reset link</p></div>
<form method="post" action="forgot-password.php" class="form"><div class="field"><label for="fe">Email address</label><input type="email" id="fe" placeholder="you@example.com" required></div>
<button class="btn btn-primary btn-block">Send reset link</button></form>
<p class="foot">Remembered it? <a href="index.php">Sign in</a></p></div></div>
</main>
<footer class="footer">&copy; 2026 HireSwipe. Matching talent with vision.</footer>
<script src="assets/app.js"></script>
</body></html>
