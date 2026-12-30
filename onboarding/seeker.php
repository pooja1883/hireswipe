<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$user = hs_require_auth();
if (($user['role'] ?? '') === 'admin') hs_redirect('admin/dashboard.php');
$uid = (int)$user['id'];
$sp = hs_get_seeker_profile_db($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name       = trim((string)($_POST['full_name'] ?? $user['full_name']));
    $age             = trim((string)($_POST['age'] ?? ''));
    $city            = trim((string)($_POST['city'] ?? ''));
    $latitude        = trim((string)($_POST['latitude'] ?? ''));
    $longitude       = trim((string)($_POST['longitude'] ?? ''));
    $nationality     = trim((string)($_POST['nationality'] ?? ''));
    $qualification   = trim((string)($_POST['qualification'] ?? ''));
    $experience      = trim((string)($_POST['experience'] ?? ''));
    $expected_ctc    = trim((string)($_POST['expected_ctc'] ?? ''));
    $employment_type = trim((string)($_POST['employment_type'] ?? 'Full time'));
    $industries      = array_values(array_filter(array_map('trim', (array)($_POST['industries'] ?? []))));
    $ticket_names    = array_slice((array)($_POST['ticket_names'] ?? []), 0, 5);
    $valid_tickets   = array_values(array_filter(array_map('trim', $ticket_names)));

    $photo_path = $sp['photo'];
    $resume_path = $sp['resume'];
    $cv_name = $sp['cv_name'];
    $resume_size = $sp['resume_size'];
    $resume_date = $sp['resume_date'];
    $has_photo = !empty($photo_path) && $photo_path !== 'assets/img/user.svg';
    $has_cv = !empty($resume_path);

    if ($full_name === '' || !ctype_digit($age) || (int)$age < 14 || $city === '' || $nationality === '' || $qualification === '' || count($valid_tickets) < 1 || !ctype_digit($experience) || (int)$experience >= (int)$age || !is_numeric($expected_ctc) || (float)$expected_ctc <= 0 || empty($industries)) {
        hs_flash_set((ctype_digit($experience) && ctype_digit($age) && (int)$experience >= (int)$age) ? 'Experience should be less than age.' : 'Please complete all compulsory steps.', 'err');
        hs_redirect('onboarding/seeker.php');
    }

    try {
        $photo = hs_upload('profile_photo', 'profiles', $uid);
        $preset = trim((string)($_POST['preset_avatar'] ?? ''));
        if ($photo) {
            $photo_path = $photo['path'];
        } elseif ($preset !== '' && in_array($preset, hs_preset_avatars(), true)) {
            $photo_path = $preset;
        } elseif (!$has_photo) {
            hs_flash_set('Upload your picture or choose a preset avatar.', 'err'); hs_redirect('onboarding/seeker.php');
        }

        $cv = hs_upload('resume', 'resumes', $uid);
        if ($cv) {
            $resume_path = $cv['path'];
            $cv_name = $cv['orig_name'];
            $resume_size = $cv['size'];
            $resume_date = $cv['date'];
        } elseif (!$has_cv) {
            hs_flash_set('Upload your CV.', 'err'); hs_redirect('onboarding/seeker.php');
        }
    } catch (RuntimeException $ex) {
        hs_flash_set($ex->getMessage(), 'err');
        hs_redirect('onboarding/seeker.php');
    }

    $lat_db = ($latitude !== '' && is_numeric($latitude)) ? (float)$latitude : 23.0225;
    $lng_db = ($longitude !== '' && is_numeric($longitude)) ? (float)$longitude : 72.5714;
    $pdo = hs_db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE users SET full_name = :fn, role = "job_seeker", onboarding_completed = 1, updated_at = NOW() WHERE id = :uid')
            ->execute([':fn' => $full_name, ':uid' => $uid]);

        $pdo->prepare(
            'INSERT INTO seeker_profiles (user_id, age, nationality, city, latitude, longitude, qualification, experience, expected_ctc, employment_type, industry, industries_json, photo, resume, cv_name, resume_size, resume_date)
             VALUES (:uid, :age, :nat, :city, :lat, :lng, :qual, :exp, :ctc, :etype, :ind, :inds, :photo, :resume, :cvname, :rsize, :rdate)
             ON DUPLICATE KEY UPDATE age = VALUES(age), nationality = VALUES(nationality), city = VALUES(city), latitude = VALUES(latitude), longitude = VALUES(longitude),
             qualification = VALUES(qualification), experience = VALUES(experience), expected_ctc = VALUES(expected_ctc),
             employment_type = VALUES(employment_type), industry = VALUES(industry), industries_json = VALUES(industries_json),
             photo = VALUES(photo), resume = VALUES(resume), cv_name = VALUES(cv_name), resume_size = VALUES(resume_size), resume_date = VALUES(resume_date), updated_at = NOW()'
        )->execute([
            ':uid' => $uid, ':age' => (int)$age, ':nat' => $nationality, ':city' => $city,
            ':lat' => $lat_db, ':lng' => $lng_db, ':qual' => $qualification, ':exp' => $experience,
            ':ctc' => (float)$expected_ctc, ':etype' => $employment_type,
            ':ind' => $industries[0], ':inds' => json_encode($industries, JSON_UNESCAPED_UNICODE),
            ':photo' => $photo_path, ':resume' => $resume_path, ':cvname' => $cv_name,
            ':rsize' => $resume_size, ':rdate' => $resume_date,
        ]);

        // Save up to 5 tickets + optional PDF per ticket
        $pdo->prepare('DELETE FROM seeker_tickets WHERE user_id = :uid')->execute([':uid' => $uid]);
        $stTk = $pdo->prepare('INSERT INTO seeker_tickets (user_id, ticket_name, pdf_path, pdf_name) VALUES (?, ?, ?, ?)');
        for ($i = 0; $i < 5; $i++) {
            $tName = trim((string)($ticket_names[$i] ?? ''));
            if ($tName === '') continue;
            $tPdf = null; $tPdfName = null;
            if (!empty($_FILES['ticket_pdfs']['name'][$i]) && $_FILES['ticket_pdfs']['error'][$i] === UPLOAD_ERR_OK) {
                $_FILES['_tk_tmp'] = [
                    'name'     => $_FILES['ticket_pdfs']['name'][$i],
                    'type'     => $_FILES['ticket_pdfs']['type'][$i],
                    'tmp_name' => $_FILES['ticket_pdfs']['tmp_name'][$i],
                    'error'    => $_FILES['ticket_pdfs']['error'][$i],
                    'size'     => $_FILES['ticket_pdfs']['size'][$i],
                ];
                $up = hs_upload('_tk_tmp', 'tickets', $uid);
                if ($up) { $tPdf = $up['path']; $tPdfName = $up['orig_name']; }
            }
            $stTk->execute([$uid, $tName, $tPdf, $tPdfName]);
        }

        $pdo->commit();
        $_SESSION['hs_name'] = $full_name;
        $_SESSION['hs_active_role'] = 'job_seeker';
        $_SESSION['hs_role'] = 'job_seeker';
        $_SESSION['hs_onboarding_completed'] = 1;
        hs_flash_set('Job seeker profile created!', 'ok');
        hs_redirect('seeker/home.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

$flash = hs_flash_get();
$initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$user['full_name']) ?: 'HS', 0, 2));
$has_photo = !empty($sp['photo']) && $sp['photo'] !== 'assets/img/user.svg';
$has_cv = !empty($sp['resume']);
$page_title = 'Job Seeker Setup | HireSwipe';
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
  <div class="head"><span class="eyebrow" id="wlabel">Step 1 of 12</span><h1>Job Seeker Setup</h1><div style="height:6px;background:#e2e8f0;border-radius:99px;overflow:hidden;margin-top:.6rem"><div id="wbar" style="height:100%;width:8%;background:var(--brand);transition:width .25s"></div></div></div>
  <div class="card xl" style="max-width:none">
    <?php if($flash):?><div class="alert <?= e($flash['type']) ?>"><span><?= e($flash['msg']) ?></span></div><?php endif;?>
    <div id="werr" class="alert err" style="display:none"></div>
    <form method="post" action="<?= HS_REL ?>onboarding/seeker.php" enctype="multipart/form-data" class="form" data-wizard="seeker" novalidate><?= hs_csrf_field() ?>

      <div class="wstep"><div class="field"><label>Your full name <span class="req">*</span></label><input name="full_name" value="<?= e($sp['full_name']) ?>" data-req="1" data-msg="Enter a valid name."></div></div>

      <div class="wstep" hidden><div class="field"><label>Your age <span class="req">*</span></label><input type="number" name="age" min="14" max="100" value="<?= e($sp['age']) ?>" placeholder="e.g. 24" data-req="1" data-msg="Enter a valid age."></div></div>

      <div class="wstep" hidden>
        <div class="field"><label>Your location <span class="req">*</span></label><input name="city" value="<?= e($sp['city']) ?>" placeholder="Address / City" data-req="1" data-msg="Enter a valid location."></div>
        <div id="map-picker" style="height:220px;border-radius:12px;border:1px solid var(--line);margin-top:.5rem"></div>
        <small id="coords-text" class="hint" style="display:block;margin-top:.35rem"></small>
        <input type="hidden" id="lat-inp" name="latitude" value="<?= e($sp['latitude']) ?>">
        <input type="hidden" id="lng-inp" name="longitude" value="<?= e($sp['longitude']) ?>">
      </div>

      <div class="wstep" hidden><div class="field" style="position:relative" id="nat-wrap"><label>Nationality <span class="req">*</span></label><input id="nat-input" name="nationality" value="<?= e($sp['nationality']) ?>" placeholder="Type to search nationality (e.g. Indian)…" autocomplete="off" data-req="1" data-msg="Enter a valid nationality."><div id="nat-menu" hidden style="position:absolute;left:0;right:0;top:100%;z-index:50;background:#fff;border:1px solid var(--line-strong);border-radius:11px;margin-top:4px;max-height:200px;overflow-y:auto;box-shadow:0 10px 25px rgba(15,23,42,.12)"></div></div></div>

      <div class="wstep" hidden><div class="field"><label>Highest qualification <span class="req">*</span></label><input name="qualification" value="<?= e($sp['qualification']) ?>" placeholder="e.g. B.Tech Computer Science" data-req="1" data-msg="Enter a valid qualification."></div></div>

      <div class="wstep" hidden data-validate="tickets">
        <label style="font-weight:700;display:block;margin-bottom:.25rem">Work Licences / Certificates (Tickets) <span class="req">*</span></label>
        <small class="hint" style="display:block;margin-bottom:.6rem">Enter up to 5 work licences or certificates (e.g. Safety Card, Forklift Licence) and optionally attach a PDF for each. At least 1 is required.</small>
        <?php for ($i = 0; $i < 5; $i++): $tk = $sp['tickets'][$i] ?? null; ?>
          <div class="row" style="margin-bottom:.5rem">
            <input name="ticket_names[]" value="<?= e($tk['ticket_name'] ?? '') ?>" placeholder="Licence / Certificate <?= $i + 1 ?> (e.g. Safety Card)">
            <input type="file" name="ticket_pdfs[]" accept="application/pdf">
          </div>
        <?php endfor; ?>
      </div>

      <div class="wstep" hidden data-validate="experience"><div class="field"><label>Experience (whole years, must be less than age) <span class="req">*</span></label><input type="number" name="experience" min="0" value="<?= e(is_numeric($sp['experience']) ? $sp['experience'] : '0') ?>" data-req="1" data-msg="Enter a valid experience."></div></div>

      <div class="wstep" hidden><div class="field"><label>Expected salary <span class="req">*</span></label><input type="number" name="expected_ctc" min="1" value="<?= e($sp['expected_ctc']) ?>" placeholder="e.g. 45000" data-req="1" data-msg="Enter a valid salary."></div></div>

      <div class="wstep" hidden><div class="field"><label>Employment type <span class="req">*</span></label>
        <select name="employment_type" data-req="1" data-msg="Select employment type.">
          <?php foreach (hs_seeker_employment_types() as $et): ?>
            <option value="<?= e($et) ?>" <?= ($sp['employment_type'] ?? '') === $et ? 'selected' : '' ?>><?= e($et) ?></option>
          <?php endforeach; ?>
        </select>
      </div></div>

      <div class="wstep" hidden data-validate="industries">
        <label style="font-weight:700;display:block;margin-bottom:.5rem">Industries you want to work in (select at least 1) <span class="req">*</span></label>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:.45rem;max-height:260px;overflow:auto;padding:.4rem;border:1px solid var(--line);border-radius:10px">
          <?php foreach (hs_industry_options() as $ind): ?>
            <label style="display:flex;align-items:center;gap:.45rem;font-size:.86rem"><input type="checkbox" name="industries[]" value="<?= e($ind) ?>" <?= in_array($ind, $sp['industries'] ?? [], true) ? 'checked' : '' ?>><span><?= e($ind) ?></span></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Profile picture (JPG/PNG, max 1 MB) or choose a preset avatar <span class="req">*</span></label>
          <input type="file" id="crop-photo-input" name="profile_photo" accept="image/png,image/jpeg" capture="user" data-req="1" data-has-saved="<?= $has_photo ? '1' : '0' ?>" data-msg="Upload your picture or select a preset avatar.">
          <input type="hidden" id="preset-photo-input" name="preset_avatar" value="">
          <div style="display:flex;flex-wrap:wrap;gap:.45rem;margin-top:.6rem">
            <?php foreach (hs_preset_avatars() as $av): ?>
              <button type="button" class="preset-av-btn" data-path="<?= e($av) ?>" data-url="<?= e(hs_url($av)) ?>" title="Choose avatar" style="width:48px;height:48px;padding:0;border:0;border-radius:10px;overflow:hidden;cursor:pointer;outline:1px solid var(--line);background:#f8fafc"><img src="<?= e(hs_url($av)) ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;display:block"></button>
            <?php endforeach; ?>
          </div>
          <img id="crop-photo-preview" src="<?= $has_photo ? e(hs_url($sp['photo'])) : '' ?>" alt="Preview" style="width:96px;height:96px;object-fit:cover;border-radius:12px;margin-top:.6rem;<?= $has_photo ? '' : 'display:none' ?>">
        </div>
      </div>

      <div class="wstep" hidden>
        <div class="field"><label>Upload your CV (PDF only) <span class="req">*</span></label>
          <input type="file" id="cv-pdf-input" name="resume" accept="application/pdf" data-req="1" data-has-saved="<?= $has_cv ? '1' : '0' ?>" data-msg="Upload your CV.">
          <small id="cv-pdf-meta" class="hint" style="display:block;margin-top:.4rem"><?= $has_cv ? e($sp['cv_name'] . ' (' . $sp['resume_size'] . ')') : 'PDF up to 5 MB.' ?></small>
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
<script src="<?= HS_REL ?>assets/js/wizard.js?v=12"></script>
</body></html>