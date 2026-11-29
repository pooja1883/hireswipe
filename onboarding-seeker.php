<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = hs_require_auth();
if ((string)$user['role'] === 'employer') {
    hs_flash_set('Access restricted: Employers cannot access Job Seeker onboarding.', 'err');
    hs_redirect('employer-home.php');
}
if ((int)$user['onboarding_completed'] === 1 && (string)$user['role'] === 'job_seeker') {
    hs_redirect('seeker-home.php');
}

$uid = (int)$user['id'];
$sp = hs_get_seeker_profile_db($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $city            = trim((string)($_POST['city'] ?? ''));
    $qualification   = trim((string)($_POST['qualification'] ?? ''));
    $dob             = trim((string)($_POST['dob'] ?? ''));
    $nationality     = trim((string)($_POST['nationality'] ?? 'Indian'));
    $experience      = trim((string)($_POST['experience'] ?? 'Fresher'));
    $expected_ctc    = trim((string)($_POST['expected_ctc'] ?? ''));
    $employment_type = trim((string)($_POST['employment_type'] ?? 'Full Time'));
    $industry        = trim((string)($_POST['industry'] ?? ''));
    $skills          = trim((string)($_POST['skills'] ?? ''));
    $bio             = trim((string)($_POST['bio'] ?? ''));

    $photo_path = $sp['photo'] ?: 'assets/img/user.svg';
    if (!empty($_FILES['profile_photo']['name']) && is_uploaded_file((string)$_FILES['profile_photo']['tmp_name'])) {
        $ext = strtolower(pathinfo((string)$_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) && (int)$_FILES['profile_photo']['size'] <= 2 * 1024 * 1024) {
            $fname = 'avatar_' . $uid . '_' . time() . '.' . $ext;
            if (move_uploaded_file((string)$_FILES['profile_photo']['tmp_name'], __DIR__ . '/uploads/profiles/' . $fname)) {
                $photo_path = 'uploads/profiles/' . $fname;
            }
        }
    }

    $resume_path = $sp['resume'];
    $resume_size = $sp['resume_size'];
    $resume_date = $sp['resume_date'];
    if (!empty($_FILES['resume']['name']) && is_uploaded_file((string)$_FILES['resume']['tmp_name'])) {
        $ext = strtolower(pathinfo((string)$_FILES['resume']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf', 'doc', 'docx'], true) && (int)$_FILES['resume']['size'] <= 5 * 1024 * 1024) {
            $fname = 'resume_' . $uid . '_' . time() . '.' . $ext;
            if (move_uploaded_file((string)$_FILES['resume']['tmp_name'], __DIR__ . '/uploads/resumes/' . $fname)) {
                $resume_path = 'uploads/resumes/' . $fname;
                $resume_size = round(((int)$_FILES['resume']['size']) / 1024) . ' KB';
                $resume_date = date('d M Y');
            }
        }
    }

    $ctc_db = ($expected_ctc !== '' && is_numeric($expected_ctc) && (float)$expected_ctc >= 0) ? (float)$expected_ctc : null;
    $dob_db = ($dob !== '') ? $dob : null;

    $pdo = hs_db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO seeker_profiles (user_id, dob, nationality, city, qualification, experience, expected_ctc, employment_type, industry, skills, bio, photo, resume, resume_size, resume_date)
             VALUES (:uid, :dob, :nat, :city, :qual, :exp, :ctc, :etype, :ind, :skills, :bio, :photo, :resume, :rsize, :rdate)
             ON DUPLICATE KEY UPDATE dob = VALUES(dob), nationality = VALUES(nationality), city = VALUES(city),
             qualification = VALUES(qualification), experience = VALUES(experience), expected_ctc = VALUES(expected_ctc),
             employment_type = VALUES(employment_type), industry = VALUES(industry), skills = VALUES(skills),
             bio = VALUES(bio), photo = VALUES(photo), resume = VALUES(resume), resume_size = VALUES(resume_size),
             resume_date = VALUES(resume_date), updated_at = NOW()'
        )->execute([
            ':uid' => $uid, ':dob' => $dob_db, ':nat' => $nationality ?: 'Indian', ':city' => $city,
            ':qual' => $qualification, ':exp' => $experience, ':ctc' => $ctc_db, ':etype' => $employment_type,
            ':ind' => $industry ?: null, ':skills' => $skills ?: null, ':bio' => $bio ?: null,
            ':photo' => $photo_path, ':resume' => $resume_path, ':rsize' => $resume_size, ':rdate' => $resume_date,
        ]);
        $pdo->prepare("UPDATE users SET role = 'job_seeker', onboarding_completed = 1, updated_at = NOW() WHERE id = :uid")
            ->execute([':uid' => $uid]);
        $pdo->commit();
        $_SESSION['hs_role'] = 'job_seeker';
        $_SESSION['hs_onboarding_completed'] = 1;
        hs_redirect('seeker-home.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

$initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$user['full_name']) ?: 'PY', 0, 2));
$page_title = 'Candidate Setup | HireSwipe';
require __DIR__ . '/includes/head.php';
?>
<body class="onboarding-page">
<header class="nav"><div class="nav-in">
<a class="brand" href="index.php"><span class="logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></span>Hire<b>Swipe</b></a>
<div class="nav-actions"><span class="avatar"><?= e($initials) ?></span><a class="btn btn-ghost" href="logout.php">Sign Out</a></div></div></header>
<main>
<div class="wrap"><div class="head"><span class="eyebrow">Step 2 of 2</span><h1>Showcase your background</h1><p>Build a profile employers will want to open.</p></div>
<div class="card xl" style="max-width:none"><form method="post" action="onboarding-seeker.php" enctype="multipart/form-data" class="form">
<div class="section">About you</div>
<div class="row"><div class="field"><label>Current city <span class="req">*</span></label><select name="city" required><option value="">Select City / Location</option><?php foreach (hs_select_options_with_saved(hs_location_options(), $sp['city']) as $locOpt): ?><option value="<?= e($locOpt) ?>" <?= ($sp['city'] ?? '') === $locOpt ? 'selected' : '' ?>><?= e($locOpt) ?></option><?php endforeach; ?></select></div><div class="field"><label>Highest qualification <span class="req">*</span></label><select name="qualification" required><option value="">Select Qualification</option><?php foreach (hs_select_options_with_saved(hs_qualification_options(), $sp['qualification']) as $qOpt): ?><option value="<?= e($qOpt) ?>" <?= ($sp['qualification'] ?? '') === $qOpt ? 'selected' : '' ?>><?= e($qOpt) ?></option><?php endforeach; ?></select></div></div>
<div class="row"><div class="field"><label>Date of birth</label><input type="date" name="dob" value="<?= e($sp['dob']) ?>"></div><div class="field"><label>Nationality</label><input name="nationality" value="<?= e($sp['nationality']) ?>"></div></div>
<hr><div class="section">Career preferences</div>
<div class="row"><div class="field"><label>Experience</label><select name="experience"><?php foreach (hs_select_options_with_saved(hs_experience_options(), $sp['experience']) as $ex): ?><option value="<?= e($ex) ?>" <?= ($sp['experience'] ?? '') === $ex ? 'selected' : '' ?>><?= e($ex) ?></option><?php endforeach; ?></select></div><div class="field"><label>Expected annual CTC</label><input type="number" name="expected_ctc" min="0" value="<?= e($sp['expected_ctc']) ?>" placeholder="600000"></div></div>
<div class="row"><div class="field"><label>Employment type</label><select name="employment_type"><?php foreach (hs_select_options_with_saved(hs_employment_types(), $sp['employment_type']) as $et): ?><option value="<?= e($et) ?>" <?= ($sp['employment_type'] ?? '') === $et ? 'selected' : '' ?>><?= e($et) ?></option><?php endforeach; ?></select></div><div class="field"><label>Target industry</label><select name="industry"><option value="">Select Industry</option><?php foreach (hs_select_options_with_saved(hs_industry_options(), $sp['industry']) as $indOpt): ?><option value="<?= e($indOpt) ?>" <?= ($sp['industry'] ?? '') === $indOpt ? 'selected' : '' ?>><?= e($indOpt) ?></option><?php endforeach; ?></select></div></div>
<div class="field"><label>Skills</label><input name="skills" value="<?= e($sp['skills']) ?>" placeholder="PHP, MySQL, JavaScript, React"><span class="hint">Separate skills with commas.</span></div>
<div class="field"><label>Professional summary</label><textarea name="bio" rows="3" placeholder="Your strengths and what you're looking for…"><?= e($sp['bio']) ?></textarea></div>
<hr><div class="section">Documents</div>
<div class="row"><div class="field"><label>Profile picture</label><input type="file" name="profile_photo" accept="image/*"></div><div class="field"><label>Resume</label><input type="file" name="resume" accept=".pdf,.doc,.docx"></div></div>
<button class="btn btn-primary btn-block">Finish setup</button></form></div></div>
</main>
<footer class="footer">&copy; 2026 HireSwipe. Matching talent with vision.</footer>
<script src="assets/app.js"></script>
</body></html>
