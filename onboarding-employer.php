<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = hs_require_auth();
if ($user['role'] === 'admin') hs_redirect('admin-dashboard.php');
if ((string)$user['role'] === 'job_seeker') {
    hs_flash_set('Access restricted: Job Seekers cannot access Employer onboarding.', 'err');
    hs_redirect('seeker-home.php');
}
if ((int)$user['onboarding_completed'] === 1 && (string)$user['role'] === 'employer') {
    hs_redirect('employer-home.php');
}

$uid = (int)$user['id'];
$ep = hs_get_employer_profile_db($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name    = trim((string)($_POST['company_name'] ?? ''));
    $industry        = trim((string)($_POST['industry'] ?? ''));
    $location        = trim((string)($_POST['location'] ?? ''));
    $website         = trim((string)($_POST['website'] ?? ''));
    $about           = trim((string)($_POST['about'] ?? ''));
    $position_title  = trim((string)($_POST['position_title'] ?? ''));
    $employment_type = trim((string)($_POST['employment_type'] ?? 'Full Time'));
    $salary_raw      = trim((string)($_POST['salary'] ?? ''));
    $job_details     = trim((string)($_POST['job_details'] ?? ''));

    $logo_path=$ep['logo'];
    if($company_name===''||$industry===''||$location===''||($website!==''&&!hs_valid_web($website))){hs_flash_set('Enter valid company, industry, location and website.','err');hs_redirect('onboarding-employer.php');}
    try{$logo=hs_upload('company_logo','logos',$uid);if($logo)$logo_path=$logo['path'];}
    catch(RuntimeException $ex){hs_flash_set($ex->getMessage(),'err');hs_redirect('onboarding-employer.php');}
    $sal_db = ($salary_raw !== '' && is_numeric($salary_raw) && (float)$salary_raw >= 0) ? (float)$salary_raw : null;

    $pdo = hs_db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO employer_profiles (user_id, company_name, industry, location, website, logo, about, position_title, employment_type, salary, job_details)
             VALUES (:uid, :cname, :ind, :loc, :web, :logo, :about, :pos, :etype, :sal, :jdet)
             ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), industry = VALUES(industry), location = VALUES(location),
             website = VALUES(website), logo = VALUES(logo), about = VALUES(about), position_title = VALUES(position_title),
             employment_type = VALUES(employment_type), salary = VALUES(salary), job_details = VALUES(job_details), updated_at = NOW()'
        )->execute([
            ':uid' => $uid, ':cname' => $company_name, ':ind' => $industry, ':loc' => $location,
            ':web' => $website ?: null, ':logo' => $logo_path, ':about' => $about ?: null,
            ':pos' => $position_title, ':etype' => $employment_type, ':sal' => $sal_db, ':jdet' => $job_details,
        ]);
        $pdo->prepare("UPDATE users SET role = 'employer', onboarding_completed = 1, updated_at = NOW() WHERE id = :uid")
            ->execute([':uid' => $uid]);
        $pdo->commit();
        $_SESSION['hs_role'] = 'employer';
        $_SESSION['hs_onboarding_completed'] = 1;
        hs_redirect('employer-home.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

$flash = hs_flash_get();
$initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$user['full_name']) ?: 'PY', 0, 2));
$page_title = 'Employer Setup | HireSwipe';
require __DIR__ . '/includes/head.php';
?>
<body class="onboarding-page">
<header class="nav"><div class="nav-in">
<a class="brand" href="index.php"><span class="logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span>Hire<b>Swipe</b></a>
<div class="nav-actions"><span class="avatar"><?= e($initials) ?></span><?php if($flash):?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif;?>
<form method="post" action="logout.php" style="display:inline"><?= hs_csrf_field() ?><button type="submit" class="btn btn-ghost" >Sign Out</button></form></div></div></header>
<main>
<div class="wrap"><div class="head"><span class="eyebrow">Step 2 of 2</span><h1>Set up your hiring profile</h1><p>Tell us about your company and the role you're hiring for.</p></div>
<div class="card xl" style="max-width:none"><?php if($flash):?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif;?>
<form method="post" action="onboarding-employer.php" enctype="multipart/form-data" class="form"><?= hs_csrf_field() ?>
<div class="section">Company</div>
<div class="row"><div class="field"><label>Company name <span class="req">*</span></label><input name="company_name" value="<?= e($ep['company_name']) ?>" placeholder="Acme Technologies Ltd." required></div><div class="field"><label>Industry <span class="req">*</span></label><select name="industry" required><option value="">Select Industry</option><?php foreach (hs_select_options_with_saved(hs_industry_options(), $ep['industry']) as $indOpt): ?><option value="<?= e($indOpt) ?>" <?= ($ep['industry'] ?? '') === $indOpt ? 'selected' : '' ?>><?= e($indOpt) ?></option><?php endforeach; ?></select></div></div>
<div class="row"><div class="field"><label>Location <span class="req">*</span></label><select name="location" required><option value="">Select Location</option><?php foreach (hs_select_options_with_saved(hs_location_options(), $ep['location']) as $locOpt): ?><option value="<?= e($locOpt) ?>" <?= ($ep['location'] ?? '') === $locOpt ? 'selected' : '' ?>><?= e($locOpt) ?></option><?php endforeach; ?></select></div><div class="field"><label>Website</label><input type="url" name="website" value="<?= e($ep['website']) ?>" placeholder="https://company.com"></div></div>
<div class="field"><label>Company logo</label><input type="file" name="company_logo" accept="image/*"><span class="hint">PNG, JPG or WebP, up to 2 MB.</span></div>
<div class="field"><label>About the company</label><textarea name="about" rows="3" placeholder="A short overview of your mission and culture…"><?= e($ep['about']) ?></textarea></div>
<hr><div class="section">Open position</div>
<div class="row"><div class="field"><label>Position title <span class="req">*</span></label><input name="position_title" value="<?= e($ep['position_title']) ?>" placeholder="Senior Full-Stack Developer" required></div>
<div class="field"><label>Employment type</label><select name="employment_type"><?php foreach (hs_select_options_with_saved(hs_employment_types(), $ep['employment_type']) as $et): ?><option value="<?= e($et) ?>" <?= ($ep['employment_type'] ?? '') === $et ? 'selected' : '' ?>><?= e($et) ?></option><?php endforeach; ?></select></div></div>
<div class="field half-desktop"><label>Salary (per annum)</label><input type="number" name="salary" min="0" value="<?= e($ep['salary']) ?>" placeholder="900000"><span class="hint">Leave blank if undisclosed.</span></div>
<div class="field"><label>Job details <span class="req">*</span></label><textarea name="job_details" rows="4" placeholder="Responsibilities, skills and qualifications…" required><?= e($ep['job_details']) ?></textarea></div>
<button class="btn btn-primary btn-block">Finish setup</button></form></div></div>
</main>
<footer class="footer">&copy; 2026 HireSwipe. Matching talent with vision.</footer>
<script src="assets/app.js"></script>
</body></html>
