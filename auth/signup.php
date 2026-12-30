<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$err = '';
$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $email     = strtolower(trim((string)($_POST['email'] ?? '')));
    $cc        = trim((string)($_POST['country_code'] ?? '+91'));
    $phone     = preg_replace('/\D+/', '', trim((string)($_POST['phone'] ?? '')));
    if ($cc==='+91' && strlen($phone) === 12 && str_starts_with($phone, '91')) {
        $phone = substr($phone, 2);
    }
    $pass      = (string)($_POST['password'] ?? '');
    $cpass     = (string)($_POST['confirm_password'] ?? '');

    if ($full_name === '' || strlen($full_name)>120) {
        $err = 'Enter a valid name.';
    } elseif ($e1 = hs_val_email($email)) {
        $err = $e1;
    } elseif ($e2 = hs_val_phone($cc,$phone)) {
        $err = $e2;
    } elseif (strlen($pass) < 1 || strlen($pass)>72) {
        $err = 'Enter a valid password.';
    } elseif ($pass !== $cpass) {
        $err = 'Enter a valid confirm password.';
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
            try { $stIns->execute([
                ':name'   => $full_name,
                ':email'  => $email,
                ':cc'     => $cc ?: '+91',
                ':mobile' => $phone,
                ':hash'   => $hash,
            ]);
            $newUid = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO subscriptions (user_id, plan, start_date, end_date) VALUES (:uid, 'trial', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY))")
                ->execute([':uid' => $newUid]);
            } catch (PDOException $ex) { $err='Could not create account. Verify your email and mobile are unique.'; }
            if ($err==='') { hs_flash_set('Account created! Please sign in with your credentials.', 'ok');
            hs_redirect('index.php'); }
        }
    }
}

$page_title = 'Create Account | HireSwipe';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="auth">
<div class="auth-wrap">
<aside class="auth-side">
<span class="auth-pill">Hiring, made human</span>
<h2>Where great talent meets great teams.</h2>
<p class="lead">Discover roles that fit, connect with verified employers and manage interviews, all in one place.</p>
<ul class="perks">
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Smart, swipe-based matching for employers and job seekers</li>
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Role-based profiles and secure email sign-in</li>
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Applications, interviews and updates in one dashboard</li>
</ul>
</aside>
<main class="auth-main"><div class="card lg">
<div class="auth-logo"><a class="brand" href="<?= HS_REL ?>index.php"><span class="logo"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span><span>Hire<b>Swipe</b></span></a></div>
<div class="head"><h1>Create your account</h1><p>Join employers and job seekers on HireSwipe</p></div>

<div class="divider"><span>Sign up with email</span></div>
<?php if ($err !== ''): ?><div class="alert err"><span><?= e($err) ?></span></div><?php endif; ?>
<form method="post" action="<?= HS_REL ?>auth/signup.php" class="form"><?= hs_csrf_field() ?>
<div class="field"><label for="n">Full name</label><input id="n" name="full_name" value="<?= e($full_name) ?>" placeholder="Pooja Yadav" required></div>
<div class="row"><div class="field"><label for="se">Email</label><input type="email" id="se" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required></div>
<div class="field"><label for="sp">Mobile</label><div class="phone"><select name="country_code" aria-label="Country code"><option>+91</option><option>+1</option><option>+44</option><option>+65</option><option>+971</option></select><input type="tel" id="sp" name="phone" value="<?= e($phone) ?>" placeholder="9876543210" required></div></div></div>
<div class="row"><div class="field"><label for="sw">Password</label><div class="pw"><input type="password" id="sw" name="password" class="pw-meter" placeholder="At least 8 characters" minlength="8" required><button type="button" aria-label="Show or hide password"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></div><div class="meter"><i></i></div></div>
<div class="field"><label for="sc">Confirm password</label><input type="password" id="sc" name="confirm_password" placeholder="Re-type password" required></div></div>
<label class="check"><input type="checkbox" required><span>I agree to the <a href="#terms" onclick="alert('HireSwipe Phase 1 Terms: Use fictional or authorized account data. Accounts must provide accurate profile details.');return false;">Terms</a> and <a href="#privacy" onclick="alert('HireSwipe Phase 1 Privacy Policy: Your profile, CV, and contact details are stored securely and shared only for job matching.');return false;">Privacy Policy</a></span></label>
<button class="btn btn-primary btn-block">Create Account</button></form>
<p class="foot">Already have an account? <a href="<?= HS_REL ?>index.php">Sign in</a></p>
</div></main>
</div>
<script src="<?= HS_REL ?>assets/js/app.js"></script>
</body></html>
