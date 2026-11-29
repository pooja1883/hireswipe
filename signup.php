<?php
require_once __DIR__ . '/includes/bootstrap.php';

$err = '';
$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $email     = strtolower(trim((string)($_POST['email'] ?? '')));
    $cc        = trim((string)($_POST['country_code'] ?? '+91'));
    $phone     = preg_replace('/\D+/', '', trim((string)($_POST['phone'] ?? '')));
    if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
        $phone = substr($phone, 2);
    }
    $pass      = (string)($_POST['password'] ?? '');
    $cpass     = (string)($_POST['confirm_password'] ?? '');

    if ($full_name === '') {
        $err = 'Full name is required.';
    } elseif ($e1 = hs_val_email($email)) {
        $err = $e1;
    } elseif ($e2 = hs_val_indian_mobile($phone)) {
        $err = $e2;
    } elseif (strlen($pass) < 8) {
        $err = 'Password must be at least 8 characters.';
    } elseif ($pass !== $cpass) {
        $err = 'Passwords do not match.';
    } else {
        $pdo = hs_db();
        $stChk = $pdo->prepare('SELECT id, email, mobile FROM users WHERE email = :email OR mobile = :mobile LIMIT 1');
        $stChk->execute([':email' => $email, ':mobile' => $phone]);
        $dup = $stChk->fetch();
        if ($dup) {
            $err = strtolower((string)$dup['email']) === $email
                ? 'An account with this email address is already registered.'
                : 'An account with this mobile number is already registered.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stIns = $pdo->prepare(
                'INSERT INTO users (full_name, email, country_code, mobile, password_hash, role, onboarding_completed, is_active)
                 VALUES (:name, :email, :cc, :mobile, :hash, NULL, 0, 1)'
            );
            $stIns->execute([
                ':name'   => $full_name,
                ':email'  => $email,
                ':cc'     => $cc ?: '+91',
                ':mobile' => $phone,
                ':hash'   => $hash,
            ]);
            hs_flash_set('Account created! Please sign in with your credentials.', 'ok');
            hs_redirect('index.php');
        }
    }
}

$page_title = 'Create Account | HireSwipe';
require __DIR__ . '/includes/head.php';
?>
<body class="auth">
<div class="auth-wrap">
<aside class="auth-side">
<span class="auth-pill">Hiring, made human</span>
<h2>Where great talent meets great teams.</h2>
<p class="lead">Discover roles that fit, connect with verified employers and manage interviews, all in one place.</p>
<ul class="perks">
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Smart, swipe-based matching for employers and job seekers</li>
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Verified profiles with secure OTP and social sign-in</li>
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Applications, interviews and updates in one dashboard</li>
</ul>
</aside>
<main class="auth-main"><div class="card lg">
<div class="auth-logo"><a class="brand" href="index.php"><span class="logo"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span><span>Hire<b>Swipe</b></span></a></div>
<div class="head"><h1>Create your account</h1><p>Join employers and job seekers on HireSwipe</p></div>
<div class="social" role="group" aria-label="Sign up with">
<a href="onboarding.php" class="sbtn" aria-label="Sign up with Google"><svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg><span>Google</span></a>
<a href="onboarding.php" class="sbtn" aria-label="Sign up with Facebook"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#1877F2" d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg><span>Facebook</span></a>
</div>
<div class="divider"><span>or sign up with email</span></div>
<?php if ($err !== ''): ?><div class="alert err"><span><?= e($err) ?></span></div><?php endif; ?>
<form method="post" action="signup.php" class="form">
<div class="field"><label for="n">Full name</label><input id="n" name="full_name" value="<?= e($full_name) ?>" placeholder="Pooja Yadav" required></div>
<div class="row"><div class="field"><label for="se">Email</label><input type="email" id="se" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required></div>
<div class="field"><label for="sp">Mobile</label><div class="phone"><select name="country_code" aria-label="Country code"><option>+91</option><option>+1</option><option>+44</option><option>+65</option><option>+971</option></select><input type="tel" id="sp" name="phone" value="<?= e($phone) ?>" placeholder="9876543210" required></div></div></div>
<div class="row"><div class="field"><label for="sw">Password</label><div class="pw"><input type="password" id="sw" name="password" class="pw-meter" placeholder="At least 8 characters" minlength="8" required><button type="button" aria-label="Show or hide password"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></div><div class="meter"><i></i></div></div>
<div class="field"><label for="sc">Confirm password</label><input type="password" id="sc" name="confirm_password" placeholder="Re-type password" required></div></div>
<label class="check"><input type="checkbox" required><span>I agree to the <a href="#">Terms</a> and <a href="#">Privacy Policy</a></span></label>
<button class="btn btn-primary btn-block">Create Account</button></form>
<p class="foot">Already have an account? <a href="index.php">Sign in</a></p>
</div></main>
</div>
<script src="assets/app.js"></script>
</body></html>
