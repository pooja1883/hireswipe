<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = hs_require_employer();
$uid = (int)$user['id'];
$pdo = hs_db();
$ep = hs_get_employer_profile_db($uid);

$edit_id = (int)($_GET['edit'] ?? ($_POST['edit_job_id'] ?? 0));
$editing_job = null;
if ($edit_id > 0) {
    $stE = $pdo->prepare('SELECT * FROM jobs WHERE id = :id AND employer_id = :eid LIMIT 1');
    $stE->execute([':id' => $edit_id, ':eid' => $uid]);
    $editing_job = $stE->fetch() ?: null;
    if (!$editing_job) {
        hs_flash_set('Job posting not found.', 'err');
        hs_redirect('employer/jobs.php');
    }
}

$savedSkills = '';
if ($editing_job) {
    $arr = json_decode((string)($editing_job['skills_json'] ?? '[]'), true);
    $savedSkills = is_array($arr) ? implode(', ', $arr) : '';
}

$form = [
    'job_title'            => $editing_job ? (string)$editing_job['title'] : '',
    'job_category'         => $editing_job ? (string)($editing_job['job_category'] ?? 'Software Development') : 'Software Development',
    'company_name'         => $editing_job ? (string)$editing_job['company'] : ($ep['company_name'] ?: 'Acme Technologies Ltd.'),
    'job_description'      => $editing_job ? (string)$editing_job['description'] : '',
    'job_location'         => $editing_job ? (string)$editing_job['location'] : ($ep['location'] ?: 'Ahmedabad, Gujarat'),
    'employment_type'      => $editing_job ? (string)$editing_job['employment'] : 'Full time',
    'job_type'             => $editing_job ? (string)($editing_job['type'] ?? 'Full time') : 'Full time',
    'workplace'            => $editing_job ? (string)$editing_job['workplace'] : 'Hybrid',
    'experience'           => $editing_job ? (string)$editing_job['exp'] : '1–3 Years',
    'salary'               => $editing_job ? (string)hs_lpa($editing_job['min_lpa']) : '',
    'required_skills'      => $savedSkills,
    'qualification'        => $editing_job ? (string)$editing_job['qualification'] : 'Graduate',
    'vacancies'            => $editing_job ? (string)$editing_job['vacancies'] : '1',
    'application_deadline' => $editing_job ? (string)$editing_job['deadline'] : '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'create_job') {
    $_POST['company_name'] = $ep['company_name'] ?: $form['company_name'];
    [$clean, $errors] = hs_validate_new_job($_POST);
    $job_type = trim((string)($_POST['job_type'] ?? 'Full time'));
    if (!in_array($job_type, hs_job_type_options(), true)) $job_type = 'Full time';
    $form = array_merge($form, $clean, ['job_type' => $job_type]);

    if (empty($errors)) {
        $sal_num = (float)$clean['salary'];
        $sal_max = ($editing_job && $sal_num === (float)$editing_job['min_lpa']) ? (float)$editing_job['max_lpa'] : round($sal_num * 1.25, 1);
        $skills_arr = array_values(array_filter(array_map('trim', explode(',', $clean['required_skills']))));

        if ($editing_job) {
            $stmt = $pdo->prepare(
                "UPDATE jobs
                 SET title = :title, job_category = :cat, company = :comp, description = :descr, location = :loc,
                     employment = :emp, workplace = :wp, type = :jtype, exp = :exp, min_lpa = :min_lpa, max_lpa = :max_lpa,
                     skills_json = :skills, qualification = :qual, vacancies = :vac, deadline = :dl, updated_at = NOW()
                 WHERE id = :id AND employer_id = :eid"
            );
            $stmt->execute([
                ':title'   => $clean['job_title'],
                ':cat'     => $clean['job_category'],
                ':comp'    => $clean['company_name'],
                ':descr'   => $clean['job_description'],
                ':loc'     => $clean['job_location'],
                ':emp'     => $clean['employment_type'],
                ':wp'      => $clean['workplace'],
                ':jtype'   => $job_type,
                ':exp'     => $clean['experience'],
                ':min_lpa' => $sal_num,
                ':max_lpa' => $sal_max,
                ':skills'  => json_encode($skills_arr, JSON_UNESCAPED_UNICODE),
                ':qual'    => $clean['qualification'],
                ':vac'     => (int)$clean['vacancies'],
                ':dl'      => $clean['application_deadline'],
                ':id'      => (int)$editing_job['id'],
                ':eid'     => $uid,
            ]);
            hs_flash_set('Job updated successfully!', 'ok');
        } else {
            $job_code = 'emp_' . time() . '_' . mt_rand(100, 999);
            $stmt = $pdo->prepare(
                "INSERT INTO jobs
                   (job_code, employer_id, title, job_category, company, description, location, employment, workplace, type, exp, min_lpa, max_lpa, skills_json, qualification, vacancies, deadline, status)
                 VALUES
                   (:code, :eid, :title, :cat, :comp, :descr, :loc, :emp, :wp, :jtype, :exp, :min_lpa, :max_lpa, :skills, :qual, :vac, :dl, 'active')"
            );
            $stmt->execute([
                ':code'    => $job_code,
                ':eid'     => $uid,
                ':title'   => $clean['job_title'],
                ':cat'     => $clean['job_category'],
                ':comp'    => $clean['company_name'],
                ':descr'   => $clean['job_description'],
                ':loc'     => $clean['job_location'],
                ':emp'     => $clean['employment_type'],
                ':wp'      => $clean['workplace'],
                ':jtype'   => $job_type,
                ':exp'     => $clean['experience'],
                ':min_lpa' => $sal_num,
                ':max_lpa' => $sal_max,
                ':skills'  => json_encode($skills_arr, JSON_UNESCAPED_UNICODE),
                ':qual'    => $clean['qualification'],
                ':vac'     => (int)$clean['vacancies'],
                ':dl'      => $clean['application_deadline'],
            ]);
            hs_flash_set('Job created successfully!', 'ok');
        }
        hs_redirect('employer/jobs.php');
    }
}

$page_title  = ($editing_job ? 'Edit Job Details' : 'New Post Job') . ' | HireSwipe';
$extra_css   = ['assets/css/employer.css'];
$nav_role    = 'employer';
$active_page = 'jobs';
require dirname(__DIR__) . '/includes/head.php';
?>
<body class="emp" data-page="jobs">
<div class="app">

<div class="topbar">
  <a class="iconbtn" href="<?= HS_REL ?>employer/jobs.php" aria-label="Back to Posted Jobs"><?= hs_ic('back') ?></a>
  <div style="flex:1">
    <h1><?= $editing_job ? 'Edit Job Details' : 'New Post Job' ?></h1>
    <p style="color:var(--muted);font-size:.82rem"><?= $editing_job ? 'Update vacancy details for ' . e($editing_job['title']) : 'Create a new vacancy for ' . e($ep['company_name'] ?: 'your organization') ?></p>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert err"><span>Please fix the validation errors highlighted beside the fields below.</span></div>
<?php endif; ?>

<div class="post-form-card">
  <div class="post-form-head">
    <h2>Job Posting Details</h2>
    <span>All fields required</span>
  </div>

  <form method="post" action="<?= HS_REL ?>employer/create-job.php<?= $editing_job ? '?edit=' . (int)$editing_job['id'] : '' ?>" id="newPostJobForm" class="form" novalidate><?= hs_csrf_field() ?>
    <input type="hidden" name="form_action" value="create_job">
    <?php if ($editing_job): ?>
      <input type="hidden" name="edit_job_id" value="<?= (int)$editing_job['id'] ?>">
    <?php endif; ?>

    <div class="row">
      <div class="field">
        <label for="job_title">Job Title <span class="req">*</span></label>
        <input type="text" id="job_title" name="job_title" value="<?= e($form['job_title']) ?>" placeholder="e.g. Backend PHP Developer" class="<?= isset($errors['job_title']) ? 'invalid' : '' ?>" required>
        <div class="ferr" id="err_job_title"><?= e($errors['job_title'] ?? '') ?></div>
      </div>

      <div class="field">
        <label for="job_category">Job Category <span class="req">*</span></label>
        <select id="job_category" name="job_category" class="<?= isset($errors['job_category']) ? 'invalid' : '' ?>" required>
          <?php foreach (hs_select_options_with_saved(hs_job_category_options(), $form['job_category']) as $catOpt): ?>
            <option value="<?= e($catOpt) ?>" <?= $form['job_category'] === $catOpt ? 'selected' : '' ?>><?= e($catOpt) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="ferr" id="err_job_category"><?= e($errors['job_category'] ?? '') ?></div>
      </div>
    </div>

    <div class="row">
      <div class="field">
        <label for="company_name">Company Name <span class="req">*</span></label>
        <input type="text" id="company_name" name="company_name" value="<?= e($ep['company_name'] ?: $form['company_name']) ?>" readonly style="background:#f8fafc" class="<?= isset($errors['company_name']) ? 'invalid' : '' ?>" required>
        <div class="ferr" id="err_company_name"><?= e($errors['company_name'] ?? '') ?></div>
      </div>

      <div class="field">
        <label for="job_location">Job Location <span class="req">*</span></label>
        <select id="job_location" name="job_location" class="<?= isset($errors['job_location']) ? 'invalid' : '' ?>" required>
          <option value="">Select Job Location</option>
          <?php foreach (hs_select_options_with_saved(hs_location_options(), $form['job_location']) as $locOpt): ?>
            <option value="<?= e($locOpt) ?>" <?= $form['job_location'] === $locOpt ? 'selected' : '' ?>><?= e($locOpt) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="ferr" id="err_job_location"><?= e($errors['job_location'] ?? '') ?></div>
      </div>
    </div>

    <div class="field">
      <label for="job_description">Job Description <span class="req">*</span></label>
      <textarea id="job_description" name="job_description" rows="4" placeholder="Describe key responsibilities, daily tasks, and team expectations..." class="<?= isset($errors['job_description']) ? 'invalid' : '' ?>" required><?= e($form['job_description']) ?></textarea>
      <div class="ferr" id="err_job_description"><?= e($errors['job_description'] ?? '') ?></div>
    </div>

    <div class="row">
      <div class="field">
        <label for="employment_type">Employment Type <span class="req">*</span></label>
        <select id="employment_type" name="employment_type" class="<?= isset($errors['employment_type']) ? 'invalid' : '' ?>" required>
          <?php foreach (hs_select_options_with_saved(hs_employment_types(), $form['employment_type']) as $et): ?>
            <option value="<?= e($et) ?>" <?= $form['employment_type'] === $et ? 'selected' : '' ?>><?= e($et) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="ferr" id="err_employment_type"><?= e($errors['employment_type'] ?? '') ?></div>
      </div>

      <div class="field">
        <label for="workplace">Work Mode <span class="req">*</span></label>
        <select id="workplace" name="workplace" class="<?= isset($errors['workplace']) ? 'invalid' : '' ?>" required>
          <?php foreach (hs_select_options_with_saved(hs_workplace_options(), $form['workplace']) as $wpOpt): ?>
            <option value="<?= e($wpOpt) ?>" <?= $form['workplace'] === $wpOpt ? 'selected' : '' ?>><?= e($wpOpt) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="ferr" id="err_workplace"><?= e($errors['workplace'] ?? '') ?></div>
      </div>
    </div>

    <div class="row">
      <div class="field">
        <label for="experience">Experience Required <span class="req">*</span></label>
        <select id="experience" name="experience" class="<?= isset($errors['experience']) ? 'invalid' : '' ?>" required>
          <?php foreach (hs_select_options_with_saved(hs_experience_options(), $form['experience']) as $ex): ?>
            <option value="<?= e($ex) ?>" <?= $form['experience'] === $ex ? 'selected' : '' ?>><?= e($ex) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="ferr" id="err_experience"><?= e($errors['experience'] ?? '') ?></div>
      </div>

      <div class="field">
        <label for="salary">Salary (LPA) <span class="req">*</span></label>
        <input type="number" step="0.1" min="0.5" id="salary" name="salary" value="<?= e($form['salary']) ?>" placeholder="e.g. 8.5" class="<?= isset($errors['salary']) ? 'invalid' : '' ?>" required>
        <div class="ferr" id="err_salary"><?= e($errors['salary'] ?? '') ?></div>
      </div>
    </div>

    <div class="field">
      <label for="required_skills">Required Skills <span class="req">*</span></label>
      <div style="display:grid;grid-template-columns:1fr auto;gap:.5rem;margin-bottom:.45rem">
        <select id="skill_dropdown" aria-label="Select a predefined skill">
          <option value="">Choose a skill to add…</option>
          <?php foreach (hs_skill_options() as $skOpt): ?>
            <option value="<?= e($skOpt) ?>"><?= e($skOpt) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-ghost sm" id="add_skill_btn">+ Add Skill</button>
      </div>
      <input type="text" id="required_skills" name="required_skills" value="<?= e($form['required_skills']) ?>" placeholder="e.g. PHP, JavaScript, HTML5, CSS3, REST API" class="<?= isset($errors['required_skills']) ? 'invalid' : '' ?>" required>
      <div class="skill-picks">
        <small>Quick add:</small>
        <?php foreach (['PHP', 'JavaScript', 'HTML5', 'CSS3', 'React', 'SQL', 'Python', 'Figma'] as $sk): ?>
          <button type="button" class="spick" data-skill="<?= e($sk) ?>">+ <?= e($sk) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="ferr" id="err_required_skills"><?= e($errors['required_skills'] ?? '') ?></div>
    </div>

    <div class="row">
      <div class="field">
        <label for="qualification">Qualification <span class="req">*</span></label>
        <select id="qualification" name="qualification" class="<?= isset($errors['qualification']) ? 'invalid' : '' ?>" required>
          <?php foreach (hs_select_options_with_saved(hs_qualification_options(), $form['qualification']) as $ql): ?>
            <option value="<?= e($ql) ?>" <?= $form['qualification'] === $ql ? 'selected' : '' ?>><?= e($ql) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="ferr" id="err_qualification"><?= e($errors['qualification'] ?? '') ?></div>
      </div>

      <div class="field">
        <label for="vacancies">Number of Vacancies <span class="req">*</span></label>
        <input type="number" id="vacancies" name="vacancies" min="1" max="500" value="<?= e($form['vacancies']) ?>" class="<?= isset($errors['vacancies']) ? 'invalid' : '' ?>" required>
        <div class="ferr" id="err_vacancies"><?= e($errors['vacancies'] ?? '') ?></div>
      </div>
    </div>

    <div class="field" style="max-width:340px">
      <label for="application_deadline">Application Deadline <span class="req">*</span></label>
      <input type="date" id="application_deadline" name="application_deadline" min="<?= date('Y-m-d') ?>" value="<?= e($form['application_deadline']) ?>" class="<?= isset($errors['application_deadline']) ? 'invalid' : '' ?>" required>
      <div class="ferr" id="err_application_deadline"><?= e($errors['application_deadline'] ?? '') ?></div>
    </div>

    <div class="row" style="margin-top:.5rem">
      <a href="<?= HS_REL ?>employer/jobs.php" class="btn btn-ghost" style="padding:.78rem;text-align:center">Cancel</a>
      <button type="submit" class="btn btn-primary"><?= $editing_job ? 'Update Job' : 'Submit Job' ?></button>
    </div>
  </form>
</div>

</div>
<?php require dirname(__DIR__) . '/includes/bnav.php'; ?>
<script src="<?= HS_REL ?>assets/js/employer.js?v=3"></script>
</body></html>
