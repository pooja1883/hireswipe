<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$user = hs_require_auth();
if (($user['role'] ?? '') === 'admin') hs_redirect('admin/dashboard.php');
$uid = (int)$user['id'];
$ep = hs_get_employer_profile_db($uid);
$hasEmp = hs_user_has_employer($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name    = trim((string)($_POST['company_name'] ?? ''));
    $location        = trim((string)($_POST['location'] ?? ''));
    $latitude        = trim((string)($_POST['latitude'] ?? ''));
    $longitude       = trim((string)($_POST['longitude'] ?? ''));
    $industry        = trim((string)($_POST['industry'] ?? ''));
    $position_title  = trim((string)($_POST['position_title'] ?? ''));
    $employment_type = trim((string)($_POST['employment_type'] ?? 'Full time'));
    $salary_raw      = trim((string)($_POST['salary'] ?? ''));
    $job_details     = trim((string)($_POST['job_details'] ?? ''));

    $logo_path = $ep['logo'];
    $has_saved_logo = !empty($logo_path) && $logo_path !== 'assets/img/company.svg';

    if ($company_name === '' || $location === '' || $industry === '' || $position_title === '' || $employment_type === '' || $salary_raw === '' || !is_numeric($salary_raw) || (float)$salary_raw <= 0 || $job_details === '') {
        hs_flash_set('Please complete all compulsory steps.', 'err');
        hs_redirect('onboarding/employer.php');
    }

    try {
        $logo = hs_upload('company_logo', 'logos', $uid);
        if ($logo) {
            $logo_path = $logo['path'];
        } elseif (!$has_saved_logo) {
            hs_flash_set('Upload your logo.', 'err');
            hs_redirect('onboarding/employer.php');
        }
    } catch (RuntimeException $ex) {
        hs_flash_set($ex->getMessage(), 'err');
        hs_redirect('onboarding/employer.php');
    }

    $lat_db = ($latitude !== '' && is_numeric($latitude)) ? (float)$latitude : 23.0225;
    $lng_db = ($longitude !== '' && is_numeric($longitude)) ? (float)$longitude : 72.5714;
    $sal_db = (float)$salary_raw;

    $pdo = hs_db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO employer_profiles (user_id, company_name, industry, location, contact_number, company_email, latitude, longitude, logo, position_title, employment_type, salary, job_details)
             VALUES (:uid, :cname, :ind, :loc, :cnum, :cemail, :lat, :lng, :logo, :pos, :etype, :sal, :jdet)
             ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), industry = VALUES(industry), location = VALUES(location),
             contact_number = VALUES(contact_number), company_email = VALUES(company_email), latitude = VALUES(latitude), longitude = VALUES(longitude),
             logo = VALUES(logo), position_title = VALUES(position_title), employment_type = VALUES(employment_type), salary = VALUES(salary), job_details = VALUES(job_details), updated_at = NOW()'
        )->execute([
            ':uid' => $uid, ':cname' => $company_name, ':ind' => $industry, ':loc' => $location,
            ':cnum' => $user['mobile'], ':cemail' => $user['email'],
            ':lat' => $lat_db, ':lng' => $lng_db, ':logo' => $logo_path,
            ':pos' => $position_title, ':etype' => $employment_type, ':sal' => $sal_db, ':jdet' => $job_details,
        ]);
        $pdo->prepare("UPDATE users SET role = 'employer', onboarding_completed = 1, updated_at = NOW() WHERE id = :uid")
            ->execute([':uid' => $uid]);
        $pdo->commit();
        $_SESSION['hs_active_role'] = 'employer';
        $_SESSION['hs_role'] = 'employer';
        $_SESSION['hs_onboarding_completed'] = 1;
        hs_flash_set('Employer profile created!', 'ok');
        hs_redirect('employer/home.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

$flash = hs_flash_get();
$initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$user['full_name']) ?: 'HS', 0, 2));
$has_saved_logo = !empty($ep['logo']) && $ep['logo'] !== 'assets/img/company.svg';
$page_title = 'Employer Setup | HireSwipe';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="onboarding-page">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<header class="nav"><div class="nav-in">
<a class="brand" href="<?= HS_REL ?>index.php"><span class="logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span>Hire<b>Swipe</b></a>
<div class="nav-actions"><span class="avatar"><?= e($initials) ?></span><form method="post" action="<?= HS_REL ?>auth/logout.php" style="display:inline"><?= hs_csrf_field() ?><button type="submit" class="btn btn-ghost">Sign Out</button></form></div></div></header>
<main>
<div class="wrap" style="max-width:620px">
  <div class="head"><span class="eyebrow" id="wlabel">Step 1 of 8</span><h1>Employer Setup</h1><div style="height:6px;background:#e2e8f0;border-radius:99px;overflow:hidden;margin-top:.6rem"><div id="wbar" style="height:100%;width:12%;background:var(--brand);transition:width .25s"></div></div></div>
  <div class="card xl" style="max-width:none">
    <?php if($flash):?><div class="alert <?= e($flash['type']) ?>"><span><?= e($flash['msg']) ?></span></div><?php endif;?>
    <div id="werr" class="alert err" style="display:none"></div>
    <form method="post" action="<?= HS_REL ?>onboarding/employer.php" enctype="multipart/form-data" class="form" data-wizard="employer" novalidate><?= hs_csrf_field() ?>

      <div class="wstep">
        <div class="field"><label>What is your company name? <span class="req">*</span></label>
          <input name="company_name" value="<?= e($ep['company_name']) ?>" placeholder="Acme Technologies Ltd." data-req="1" data-msg="Enter a valid company name.">
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Where is your company located? <span class="req">*</span></label>
          <input name="location" value="<?= e($ep['location']) ?>" placeholder="Address / City, e.g. Ahmedabad, Gujarat" data-req="1" data-msg="Enter a valid location.">
        </div>
        <div id="map-picker" style="height:220px;border-radius:12px;border:1px solid var(--line);margin-top:.5rem"></div>
        <small id="coords-text" class="hint" style="display:block;margin-top:.35rem"></small>
        <input type="hidden" id="lat-inp" name="latitude" value="<?= e($ep['latitude']) ?>">
        <input type="hidden" id="lng-inp" name="longitude" value="<?= e($ep['longitude']) ?>">
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Which industry are you in? <span class="req">*</span></label>
          <select name="industry" data-req="1" data-msg="Select an industry.">
            <option value="">Select Industry</option>
            <?php foreach (hs_select_options_with_saved(hs_industry_options(), $ep['industry']) as $indOpt): ?>
              <option value="<?= e($indOpt) ?>" <?= ($ep['industry'] ?? '') === $indOpt ? 'selected' : '' ?>><?= e($indOpt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>What is your position in the company? <span class="req">*</span></label>
          <input name="position_title" value="<?= e($ep['position_title']) ?>" placeholder="e.g. HR Manager" data-req="1" data-msg="Enter a valid position.">
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Employment type <span class="req">*</span></label>
          <select name="employment_type" data-req="1" data-msg="Select employment type.">
            <?php foreach (hs_employer_employment_types() as $et): ?>
              <option value="<?= e($et) ?>" <?= ($ep['employment_type'] ?? '') === $et ? 'selected' : '' ?>><?= e($et) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Salary (numeric) <span class="req">*</span></label>
          <input type="number" name="salary" min="1" value="<?= e($ep['salary']) ?>" placeholder="e.g. 50000" data-req="1" data-msg="Enter a valid salary.">
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Job detail <span class="req">*</span></label>
          <textarea name="job_details" rows="4" placeholder="Short description of what the company hires for…" data-req="1" data-msg="Enter job details."><?= e($ep['job_details']) ?></textarea>
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Upload company logo <span class="req">*</span></label>
          <input type="file" name="company_logo" accept="image/png,image/jpeg" data-req="1" data-has-saved="<?= $has_saved_logo ? '1' : '0' ?>" data-msg="Upload your logo.">
          <span class="hint">JPG or PNG, max 1 MB.</span>
        </div>
      </div>

      <div style="display:flex;justify-content:space-between;gap:.75rem;margin-top:1.25rem">
        <button type="button" id="wprev" class="btn btn-ghost">Back</button>
        <button type="button" id="wnext" class="btn btn-primary">Next</button>
        <button type="submit" id="wfinish" class="btn btn-primary" style="display:none">Finish setup</button>
      </div>
    </form>
  </div>
</div>
</main>
<script src="<?= HS_REL ?>assets/js/wizard.js?v=11"></script>
</body></html>