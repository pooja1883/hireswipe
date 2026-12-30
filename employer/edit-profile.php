<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];
$ep = hs_get_employer_profile_db($uid);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim((string)($_POST['full_name'] ?? ''));
    $email     = strtolower(trim((string)($_POST['email'] ?? '')));
    $cc        = trim((string)($_POST['country_code'] ?? '+91'));
    $mobile    = preg_replace('/\D+/', '', trim((string)($_POST['mobile'] ?? '')));
    $company   = trim((string)($_POST['company_name'] ?? ''));
    $industry  = trim((string)($_POST['industry'] ?? ''));
    $location  = trim((string)($_POST['location'] ?? ''));
    $website   = trim((string)($_POST['website'] ?? ''));
    $about     = trim((string)($_POST['about'] ?? ''));
    $position  = trim((string)($_POST['position_title'] ?? ''));
    $emp_type  = trim((string)($_POST['employment_type'] ?? 'Full Time'));
    $salary    = trim((string)($_POST['salary'] ?? ''));
    $details   = trim((string)($_POST['job_details'] ?? ''));

    if ($full_name === '' || strlen($full_name)>120) $errors['full_name'] = 'Full name is required.';
    if ($e1 = hs_val_email($email)) $errors['email'] = $e1;
    if ($e2 = hs_val_phone($cc,$mobile)) $errors['mobile'] = $e2;
    if ($company === '') $errors['company_name'] = 'Company name is required.';
    if ($industry === '') $errors['industry'] = 'Industry is required.';
    if ($location === '') $errors['location'] = 'Location is required.';

    if ($website!=='' && !hs_valid_web($website)) $errors['website']='Enter a valid HTTP or HTTPS website.';
    if (empty($errors)) {
        $logo_path=$ep['logo'];
        try{$logo=hs_upload('company_logo','logos',$uid);if($logo)$logo_path=$logo['path'];}
        catch(RuntimeException $ex){hs_flash_set($ex->getMessage(),'err');hs_redirect('employer/edit-profile.php');}
        $pdo = hs_db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET full_name = :fn, email = :em, country_code = :cc, mobile = :mob, updated_at = NOW() WHERE id = :uid')
                ->execute([':fn' => $full_name, ':em' => $email, ':cc' => $cc ?: '+91', ':mob' => $mobile, ':uid' => $uid]);
            $sal_db = ($salary !== '' && is_numeric($salary) && (float)$salary >= 0) ? (float)$salary : null;
            $pdo->prepare(
                'INSERT INTO employer_profiles (user_id, company_name, industry, location, website, logo, about, position_title, employment_type, salary, job_details)
                 VALUES (:uid, :cname, :ind, :loc, :web, :logo, :about, :pos, :etype, :sal, :jdet)
                 ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), industry = VALUES(industry), location = VALUES(location),
                 website = VALUES(website), logo = VALUES(logo), about = VALUES(about), position_title = VALUES(position_title),
                 employment_type = VALUES(employment_type), salary = VALUES(salary), job_details = VALUES(job_details), updated_at = NOW()'
            )->execute([
                ':uid' => $uid, ':cname' => $company, ':ind' => $industry, ':loc' => $location,
                ':web' => $website ?: null, ':logo' => $logo_path,
                ':about' => $about ?: null, ':pos' => $position ?: null, ':etype' => $emp_type,
                ':sal' => $sal_db, ':jdet' => $details ?: null,
            ]);
            $pdo->commit();
            $_SESSION['hs_name'] = $full_name;
            $msg = $logo ? 'Profile picture updated successfully' : 'Profile updated successfully';
            hs_flash_set($msg, 'ok');
            hs_redirect('employer/profile.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['db'] = 'Failed to save changes.';
        }
    }
}

$flash=hs_flash_get();
$page_title  = 'Edit profile | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="edit" data-role="employer">
<div class="app">
<div class="topbar"><a class="iconbtn" href="<?= HS_REL ?>employer/profile.php" aria-label="Back"><?= hs_ic('back') ?></a><h1>Edit profile</h1></div>
<?php if($flash):?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif;?>
<?php foreach($errors as $error):?><div class="alert err"><?= e($error) ?></div><?php endforeach;?>
<form method="post" action="<?= HS_REL ?>employer/edit-profile.php" enctype="multipart/form-data" class="form" novalidate><?= hs_csrf_field() ?><div class="field"><label>Change company logo</label><input type="file" name="company_logo" accept="image/png,image/jpeg,image/webp"></div>
  <div class="sec-t">Contact person</div>
  <div class="ecard">
    <div class="field"><label>Full name <span class="req">*</span></label><input name="full_name" value="<?= e($_POST['full_name'] ?? $ep['full_name']) ?>" required><?php if (!empty($errors['full_name'])): ?><div class="ferr"><?= e($errors['full_name']) ?></div><?php endif; ?></div>
    <div class="field"><label>Email <span class="req">*</span></label><input type="email" name="email" value="<?= e($_POST['email'] ?? $ep['email']) ?>" required><?php if (!empty($errors['email'])): ?><div class="ferr"><?= e($errors['email']) ?></div><?php endif; ?></div>
    <div class="field"><label>Mobile <span class="req">*</span></label><div class="phone"><select name="country_code"><?php foreach (hs_country_codes() as $ccOpt): ?><option value="<?= e($ccOpt) ?>" <?= (($_POST['country_code'] ?? $ep['country_code'] ?? '+91') === $ccOpt) ? 'selected' : '' ?>><?= e($ccOpt) ?></option><?php endforeach; ?></select><input name="mobile" value="<?= e($_POST['mobile'] ?? $ep['mobile']) ?>" required></div><?php if (!empty($errors['mobile'])): ?><div class="ferr"><?= e($errors['mobile']) ?></div><?php endif; ?></div>
  </div>
  <div class="sec-t">Company</div>
  <div class="ecard">
    <div class="field"><label>Company name <span class="req">*</span></label><input name="company_name" value="<?= e($_POST['company_name'] ?? $ep['company_name']) ?>" required><?php if (!empty($errors['company_name'])): ?><div class="ferr"><?= e($errors['company_name']) ?></div><?php endif; ?></div>
    <div class="field"><label>Industry <span class="req">*</span></label><select name="industry" required><option value="">Select Industry</option><?php foreach (hs_select_options_with_saved(hs_industry_options(), (string)($_POST['industry'] ?? $ep['industry'])) as $indOpt): ?><option value="<?= e($indOpt) ?>" <?= (($_POST['industry'] ?? $ep['industry']) === $indOpt) ? 'selected' : '' ?>><?= e($indOpt) ?></option><?php endforeach; ?></select><?php if (!empty($errors['industry'])): ?><div class="ferr"><?= e($errors['industry']) ?></div><?php endif; ?></div>
    <div class="field"><label>Location <span class="req">*</span></label><select name="location" required><option value="">Select Location</option><?php foreach (hs_select_options_with_saved(hs_location_options(), (string)($_POST['location'] ?? $ep['location'])) as $locOpt): ?><option value="<?= e($locOpt) ?>" <?= (($_POST['location'] ?? $ep['location']) === $locOpt) ? 'selected' : '' ?>><?= e($locOpt) ?></option><?php endforeach; ?></select><?php if (!empty($errors['location'])): ?><div class="ferr"><?= e($errors['location']) ?></div><?php endif; ?></div>
    <div class="field"><label>Website</label><input type="url" name="website" value="<?= e($_POST['website'] ?? $ep['website']) ?>"></div>
    <div class="field"><label>About the company</label><textarea name="about" rows="3"><?= e($_POST['about'] ?? $ep['about']) ?></textarea></div>
  </div>
  <div class="sec-t">Hiring role</div>
  <div class="ecard">
    <div class="field"><label>Position title</label><input name="position_title" value="<?= e($_POST['position_title'] ?? $ep['position_title']) ?>"></div>
    <div class="field"><label>Employment type</label><select name="employment_type"><?php foreach (hs_select_options_with_saved(hs_employment_types(), (string)($_POST['employment_type'] ?? $ep['employment_type'])) as $et): ?><option value="<?= e($et) ?>" <?= (($_POST['employment_type'] ?? $ep['employment_type']) === $et) ? 'selected' : '' ?>><?= e($et) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Salary (per annum)</label><input type="number" name="salary" min="0" value="<?= e($_POST['salary'] ?? $ep['salary']) ?>"></div>
    <div class="field"><label>Job details</label><textarea name="job_details" rows="3"><?= e($_POST['job_details'] ?? $ep['job_details']) ?></textarea></div>
  </div>
  <div class="savebar"><a class="btn btn-ghost" href="<?= HS_REL ?>employer/profile.php" style="padding:.8rem">Cancel</a><button type="submit" class="btn btn-primary" style="padding:.8rem">Save changes</button></div>
</form>
</div>
</body></html>
