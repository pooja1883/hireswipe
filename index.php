<?php
require_once __DIR__ . '/includes/bootstrap.php';

$cur = hs_current_user();
if ($cur && ($_GET['reauth'] ?? '') !== '1') {
    hs_redirect_for_user($cur);
}

function hs_send_dev_otp(string $cc, string $mobile): array {
    // Fixed OTP for development/testing (configurable via HS_DEV_FIXED_OTP)
    $fixedOtp = (string)(defined('HS_DEV_FIXED_OTP') && HS_DEV_FIXED_OTP !== '' ? HS_DEV_FIXED_OTP : '123456');
    return ['ok' => true, 'otp' => $fixedOtp, 'error' => ''];
}

$err = '';
$ok_msg = '';
$active_tab = 'email';
$otp_state = $_SESSION['hs_otp_login'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['auth_action'] ?? 'email_login';
    $pdo = hs_db();
    hs_rate_limit('login', 25, 300);

    if (in_array($act, ['send_otp','resend_otp','verify_otp'], true) && !HS_DEMO_MODE) {
        $err = 'Mobile OTP is available only in local demo mode.';
    } elseif ($act === 'send_otp' || $act === 'resend_otp') {
        $active_tab = 'otp';
        $cc = trim((string)($_POST['country_code'] ?? ($otp_state['cc'] ?? '+91')));
        if (!in_array($cc, hs_country_codes(), true)) $cc = '+91';
        $ph = preg_replace('/\D+/', '', trim((string)($_POST['phone'] ?? ($otp_state['mobile'] ?? ''))));
        if ($cc === '+91' && strlen($ph) === 12 && str_starts_with($ph, '91')) {
            $ph = substr($ph, 2);
        }

        $phoneErr = ($cc === '+91')
            ? hs_val_indian_mobile($ph)
            : (preg_match('/^\d{7,14}$/', $ph) ? '' : 'Enter a valid mobile number.');

        if ($phoneErr !== '') {
            $err = $phoneErr;
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, role, onboarding_completed, is_active FROM users WHERE mobile = :mob AND country_code = :cc LIMIT 1');
            $stmt->execute([':mob' => $ph, ':cc' => $cc]);
            $u = $stmt->fetch();
            if (!$u || (int)$u['is_active'] !== 1) {
                $err = 'No active account is registered with this mobile number.';
            } else {
                $stLast = $pdo->prepare(
                    "SELECT id, resend_count, UNIX_TIMESTAMP(last_sent_at) AS sent_ts
                     FROM otp_verifications
                     WHERE user_id = :uid AND mobile = :mob AND purpose = 'login' AND used_at IS NULL AND expires_at > NOW()
                     ORDER BY id DESC LIMIT 1"
                );
                $stLast->execute([':uid' => (int)$u['id'], ':mob' => $ph]);
                $prevOtp = $stLast->fetch();

                $resendCount = $prevOtp ? ((int)$prevOtp['resend_count'] + 1) : 0;
                if ($prevOtp) {
                    $elapsed = time() - (int)($prevOtp['sent_ts'] ?? 0);
                    if ($elapsed < 30) {
                        $err = 'Please wait ' . (30 - $elapsed) . ' seconds before requesting another OTP.';
                    } elseif ($resendCount > 3) {
                        $err = 'Maximum OTP resend attempts reached. Please try again later.';
                    }
                }

                if ($err === '') {
                    $sms = hs_send_dev_otp($cc, $ph);
                    $otpCode = (string)$sms['otp'];
                    if (!$sms['ok']) {
                        $err = $sms['error'];
                    } else {
                        $pdo->prepare("UPDATE otp_verifications SET used_at = NOW() WHERE user_id = :uid AND purpose = 'login' AND used_at IS NULL")
                            ->execute([':uid' => (int)$u['id']]);

                        $otpHash = password_hash($otpCode, PASSWORD_DEFAULT);
                        $pdo->prepare(
                            "INSERT INTO otp_verifications (user_id, country_code, mobile, otp_hash, purpose, attempts, resend_count, last_sent_at, expires_at)
                             VALUES (:uid, :cc, :mob, :hash, 'login', 0, :rc, NOW(), DATE_ADD(NOW(), INTERVAL 5 MINUTE))"
                        )->execute([
                            ':uid'  => (int)$u['id'],
                            ':cc'   => $cc,
                            ':mob'  => $ph,
                            ':hash' => $otpHash,
                            ':rc'   => $resendCount,
                        ]);

                        $_SESSION['hs_otp_login'] = [
                            'user_id' => (int)$u['id'],
                            'cc'      => $cc,
                            'mobile'  => $ph,
                            'sent_at' => time(),
                        ];
                        $otp_state = $_SESSION['hs_otp_login'];
                        $ok_msg = 'OTP sent to ' . $cc . ' ' . $ph . ' (Dev/Test OTP: ' . HS_DEV_FIXED_OTP . ').';
                    }
                }
            }
        }
    } elseif ($act === 'verify_otp') {
        $active_tab = 'otp';
        $cc = trim((string)($_POST['country_code'] ?? ($otp_state['cc'] ?? '+91')));
        $ph = preg_replace('/\D+/', '', trim((string)($_POST['phone'] ?? ($otp_state['mobile'] ?? ''))));
        $enteredOtp = preg_replace('/\D+/', '', trim((string)($_POST['otp_code'] ?? '')));

        if (!$otp_state || $ph !== $otp_state['mobile'] || $cc !== $otp_state['cc'] || strlen($enteredOtp) !== 6) {
            $err = 'Please enter the 6-digit OTP sent to your mobile number.';
        } else {
            $stOtp = $pdo->prepare(
                "SELECT ov.*, u.id AS uid, u.full_name, u.role, u.onboarding_completed, u.is_active, u.password_hash
                 FROM otp_verifications ov
                 JOIN users u ON u.id = ov.user_id
                 WHERE ov.mobile = :mob AND ov.user_id = :uid AND ov.country_code = :cc AND ov.purpose = 'login' AND ov.used_at IS NULL
                 ORDER BY ov.id DESC LIMIT 1"
            );
            $stOtp->execute([':mob' => $ph, ':uid' => (int)$otp_state['user_id'], ':cc' => $cc]);
            $row = $stOtp->fetch();

            if (!$row) {
                $err = 'No active OTP request found. Please request a new OTP.';
            } elseif (strtotime((string)$row['expires_at']) < time()) {
                $pdo->prepare('UPDATE otp_verifications SET used_at = NOW() WHERE id = :id')->execute([':id' => (int)$row['id']]);
                $err = 'This OTP has expired. Please click Resend OTP to get a new code.';
            } elseif ((int)$row['attempts'] >= 5) {
                $pdo->prepare('UPDATE otp_verifications SET used_at = NOW() WHERE id = :id')->execute([':id' => (int)$row['id']]);
                $err = 'Too many incorrect OTP attempts. Please request a new OTP.';
            } elseif (!password_verify($enteredOtp, (string)$row['otp_hash'])) {
                $newAttempts = (int)$row['attempts'] + 1;
                $pdo->prepare('UPDATE otp_verifications SET attempts = :att WHERE id = :id')
                    ->execute([':att' => $newAttempts, ':id' => (int)$row['id']]);
                $rem = max(0, 5 - $newAttempts);
                $err = $rem > 0
                    ? "Incorrect OTP. {$rem} attempt" . ($rem === 1 ? '' : 's') . " remaining."
                    : 'Maximum verification attempts exceeded. Please request a new OTP.';
            } elseif ((int)$row['is_active'] !== 1) {
                $err = 'Account is inactive.';
            } else {
                $pdo->prepare('UPDATE otp_verifications SET used_at = NOW() WHERE id = :id')->execute([':id' => (int)$row['id']]);
                unset($_SESSION['hs_otp_login']);

                session_regenerate_id(true);
                unset($_SESSION['hs_csrf']);
                $_SESSION['hs_user_id'] = (int)$row['uid'];
                $_SESSION['hs_auth_hash']=hash('sha256',$row['password_hash']);
                $_SESSION['hs_name'] = (string)$row['full_name'];
                $_SESSION['hs_role'] = (string)($row['role'] ?? '');
                $_SESSION['hs_onboarding_completed'] = (int)($row['onboarding_completed'] ?? 0);
                $row['id'] = (int)$row['uid'];
                hs_redirect_for_user($row);
            }
        }
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pass  = (string)($_POST['password'] ?? '');
        if ($e1 = hs_val_email($email)) {
            $err = $e1;
        } elseif ($pass === '') {
            $err = 'Please enter your password.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, password_hash, role, onboarding_completed, is_active FROM users WHERE email = :em LIMIT 1');
            $stmt->execute([':em' => $email]);
            $u = $stmt->fetch();
            if (!$u || !password_verify($pass, (string)$u['password_hash'])) {
                $err = 'Invalid email or password.';
            } elseif ((int)$u['is_active'] !== 1) {
                $err = 'Account is inactive.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['hs_csrf']);
                $_SESSION['hs_user_id'] = (int)$u['id'];
                $_SESSION['hs_auth_hash']=hash('sha256',$u['password_hash']);
                $_SESSION['hs_name'] = (string)$u['full_name'];
                $_SESSION['hs_role'] = (string)($u['role'] ?? '');
                $_SESSION['hs_onboarding_completed'] = (int)($u['onboarding_completed'] ?? 0);
                hs_redirect_for_user($u);
            }
        }
    }
}

$otp_sent = is_array($otp_state) && !empty($otp_state['mobile']);
$otp_cooldown = $otp_sent ? max(0, 30 - (time() - (int)($otp_state['sent_at'] ?? 0))) : 0;
$flash = hs_flash_get();
$page_title = 'Sign In | HireSwipe';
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
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Role-based profiles and secure email sign-in</li>
<li><span class="tk"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>Applications, interviews and updates in one dashboard</li>
</ul>
</aside>
<main class="auth-main"><div class="card">
<div class="auth-logo"><a class="brand" href="<?= HS_REL ?>index.php"><span class="logo"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span><span>Hire<b>Swipe</b></span></a></div>
<div class="head"><h1>Welcome back</h1><p>Sign in to continue to HireSwipe</p></div>

<?php if ($flash): ?><div class="alert <?= e($flash['type']) ?> flash-banner"><span><?= e($flash['msg']) ?></span></div><?php endif; ?>
<?php if ($ok_msg !== ''): ?><div class="alert ok"><span><?= e($ok_msg) ?></span></div><?php endif; ?>
<?php if ($err !== ''): ?><div class="alert err"><span><?= e($err) ?></span></div><?php endif; ?>


<div class="tabs"><button type="button" class="tab <?= $active_tab === 'email' ? 'on' : '' ?>" data-target="p-email">Email</button><button type="button" class="tab <?= $active_tab === 'otp' ? 'on' : '' ?>" data-target="p-otp">Mobile OTP (demo)</button></div>

<div class="panel <?= $active_tab === 'email' ? 'on' : '' ?>" id="p-email">
<form method="post" action="<?= HS_REL ?>index.php" class="form"><?= hs_csrf_field() ?>
<input type="hidden" name="auth_action" value="email_login">
<div class="field"><label for="e">Email address</label><input type="email" id="e" name="email" value="" placeholder="you@example.com" autocomplete="off" required></div>
<div class="field"><div class="label-row"><label for="p">Password</label><a href="<?= HS_REL ?>auth/forgot-password.php">Forgot?</a></div><div class="pw"><input type="password" id="p" name="password" value="" placeholder="••••••••" autocomplete="new-password" required><button type="button" aria-label="Show or hide password"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button></div></div>
<button class="btn btn-primary btn-block">Sign In</button></form></div>

<div class="panel <?= $active_tab === 'otp' ? 'on' : '' ?>" id="p-otp">
<form method="post" action="<?= HS_REL ?>index.php" class="form" id="otp-form"><?= hs_csrf_field() ?>
<input type="hidden" name="auth_action" id="otp-auth-action" value="<?= $otp_sent ? 'verify_otp' : 'send_otp' ?>">
<div class="field">
  <label for="otp-phone">Mobile number</label>
  <div class="phone">
    <select name="country_code" id="otp-cc" aria-label="Country code">
      <?php foreach (hs_country_codes() as $ccOpt): ?>
        <option value="<?= e($ccOpt) ?>" <?= (($otp_state['cc'] ?? '+91') === $ccOpt) ? 'selected' : '' ?>><?= e($ccOpt) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="tel" id="otp-phone" name="phone" value="<?= e($otp_state['mobile'] ?? '') ?>" placeholder="9876543210" autocomplete="off" required>
  </div>
  <span class="hint">Enter your registered mobile number (Dev/Test OTP: <?= e(HS_DEV_FIXED_OTP) ?>).</span>
</div>

<?php if (!$otp_sent): ?>
  <button type="submit" class="btn btn-primary btn-block" onclick="document.getElementById('otp-auth-action').value='send_otp'">Send OTP</button>
<?php else: ?>
  <div class="field">
    <label for="otp-code">Enter 6-digit OTP</label>
    <input type="text" id="otp-code" name="otp_code" inputmode="numeric" maxlength="6" pattern="\d{6}" placeholder="Enter 6-digit OTP" autocomplete="one-time-code">
    <span class="hint" id="otp-timer-wrap" data-seconds="<?= (int)$otp_cooldown ?>">
      <?php if ($otp_cooldown > 0): ?>
        Resend OTP available in <strong id="otp-countdown"><?= (int)$otp_cooldown ?></strong>s · Code expires in 5 minutes
      <?php else: ?>
        Code valid for 5 minutes. You can request a new OTP now.
      <?php endif; ?>
    </span>
  </div>
  <button type="submit" class="btn btn-primary btn-block" onclick="document.getElementById('otp-auth-action').value='verify_otp'">Verify OTP</button>
  <button type="submit" id="resend-otp-btn" class="btn btn-ghost btn-block" formnovalidate onclick="document.getElementById('otp-auth-action').value='resend_otp'" <?= $otp_cooldown > 0 ? 'disabled' : '' ?>>Resend OTP</button>
<?php endif; ?>
</form></div>

<p class="foot">New to HireSwipe? <a href="<?= HS_REL ?>auth/signup.php">Create an account</a></p>
</div></main>
</div>
<script src="<?= HS_REL ?>assets/js/app.js"></script>
<script>
(() => {
  const clearLoginFields = () => {
    const eInp = document.getElementById('e');
    const pInp = document.getElementById('p');
    if (eInp) eInp.value = '';
    if (pInp) pInp.value = '';
  };
  window.addEventListener('DOMContentLoaded', clearLoginFields);
  window.addEventListener('pageshow', clearLoginFields);

  const wrap = document.getElementById('otp-timer-wrap');
  const resendBtn = document.getElementById('resend-otp-btn');
  if (wrap && resendBtn) {
    let rem = parseInt(wrap.getAttribute('data-seconds') || '0', 10);
    if (rem > 0) {
      const iv = setInterval(() => {
        rem -= 1;
        const c = document.getElementById('otp-countdown');
        if (rem > 0) {
          if (c) c.textContent = String(rem);
        } else {
          clearInterval(iv);
          resendBtn.disabled = false;
          wrap.textContent = 'Code valid for 5 minutes. You can request a new OTP now.';
        }
      }, 1000);
    }
  }
})();
</script>
</body></html>
