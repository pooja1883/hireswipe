<?php
/**
 * HireSwipe Core PHP Bootstrap — MySQL PDO Backend Integration
 */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');
    session_start();
}

define('HS_ROOT_DIR', dirname(__DIR__));
$__hsScriptDir = str_replace('\\', '/', realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? HS_ROOT_DIR)) ?: HS_ROOT_DIR);
$__hsRootReal  = str_replace('\\', '/', realpath(HS_ROOT_DIR) ?: HS_ROOT_DIR);
$__hsSub = trim(str_replace($__hsRootReal, '', $__hsScriptDir), '/');
$__hsDepth = $__hsSub === '' ? 0 : count(explode('/', $__hsSub));
define('HS_REL', str_repeat('../', $__hsDepth));

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/security.php';
hs_check_csrf();

function e($val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}

function hs_lpa($num): string {
    $f = (float)$num;
    $s = number_format($f, 1, '.', '');
    return preg_replace('/\.0$/', '', $s);
}

function hs_flash_set(string $msg, string $type = 'ok'): void {
    $_SESSION['hs_flash'] = ['msg' => $msg, 'type' => $type];
}

function hs_flash_get(): ?array {
    if (!empty($_SESSION['hs_flash'])) {
        $f = $_SESSION['hs_flash'];
        unset($_SESSION['hs_flash']);
        return $f;
    }
    return null;
}

function hs_url(string $path): string {
    if ($path === '' || preg_match('#^(https?:|/|data:|mailto:)#i', $path)) return $path;
    return HS_REL . ltrim($path, '/');
}

function hs_redirect(string $url): never {
    header('Location: ' . hs_url($url));
    exit;
}

function hs_current_user(): ?array {
    $uid = (int)($_SESSION['hs_user_id'] ?? 0);
    if ($uid <= 0) {
        return null;
    }
    $stmt = hs_db()->prepare('SELECT id, full_name, email, country_code, mobile, role, onboarding_completed, is_active, password_hash FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $uid]);
    $u = $stmt->fetch();
    if (!$u || (int)$u['is_active'] !== 1 || (!empty($_SESSION['hs_auth_hash']) && !hash_equals($_SESSION['hs_auth_hash'],hash('sha256',$u['password_hash'])))) {
        unset($_SESSION['hs_user_id'],$_SESSION['hs_auth_hash']);
        return null;
    }
    $_SESSION['hs_auth_hash'] = hash('sha256',$u['password_hash']);
    unset($u['password_hash']);
    $_SESSION['hs_name'] = (string)$u['full_name'];
    $_SESSION['hs_role'] = (string)($u['role'] ?? '');
    $_SESSION['hs_onboarding_completed'] = (int)$u['onboarding_completed'];
    return $u;
}

function hs_user_has_employer(int $userId): bool {
    if ($userId <= 0) return false;
    $st = hs_db()->prepare('SELECT 1 FROM employer_profiles WHERE user_id = :uid LIMIT 1');
    $st->execute([':uid' => $userId]);
    return (bool)$st->fetchColumn();
}

function hs_user_has_seeker(int $userId): bool {
    if ($userId <= 0) return false;
    $st = hs_db()->prepare('SELECT 1 FROM seeker_profiles WHERE user_id = :uid LIMIT 1');
    $st->execute([':uid' => $userId]);
    return (bool)$st->fetchColumn();
}

function hs_active_role(array $user): string {
    $uid = (int)$user['id'];
    if (($user['role'] ?? '') === 'admin') return 'admin';
    $sessRole = (string)($_SESSION['hs_active_role'] ?? '');
    if ($sessRole === 'employer' && hs_user_has_employer($uid)) return 'employer';
    if ($sessRole === 'job_seeker' && hs_user_has_seeker($uid)) return 'job_seeker';
    $hasEmp = hs_user_has_employer($uid);
    $hasSk = hs_user_has_seeker($uid);
    if ($hasEmp) return 'employer'; // A4: both exist -> employer Home; only employer -> employer Home
    if ($hasSk) return 'job_seeker';
    return (string)($user['role'] ?? '');
}

function hs_redirect_for_user(array $user): never {
    $uid = (int)$user['id'];
    if (($user['role'] ?? '') === 'admin') hs_redirect('admin/dashboard.php');
    $hasEmp = hs_user_has_employer($uid);
    $hasSk  = hs_user_has_seeker($uid);
    if ($hasEmp) {
        $_SESSION['hs_active_role'] = 'employer';
        $_SESSION['hs_role'] = 'employer';
        hs_redirect('employer/home.php');
    }
    if ($hasSk) {
        $_SESSION['hs_active_role'] = 'job_seeker';
        $_SESSION['hs_role'] = 'job_seeker';
        hs_redirect('seeker/home.php');
    }
    $role = (string)($user['role'] ?? '');
    if ($role === 'employer') hs_redirect('onboarding/employer.php');
    if ($role === 'job_seeker') hs_redirect('onboarding/seeker.php');
    hs_redirect('onboarding/index.php');
}

function hs_require_auth(): array {
    $u = hs_current_user();
    if (!$u) {
        hs_flash_set('Please sign in to continue.', 'err');
        hs_redirect('index.php');
    }
    return $u;
}

function hs_require_employer(): array {
    $u = hs_require_auth();
    if (($u['role'] ?? '') === 'admin') hs_redirect('admin/dashboard.php');
    $uid = (int)$u['id'];
    if (!hs_user_has_employer($uid)) {
        if (hs_user_has_seeker($uid) && ($_SESSION['hs_active_role'] ?? '') !== 'employer') {
            hs_flash_set('Access restricted: you are signed in as a Job Seeker.', 'err');
            hs_redirect('seeker/home.php');
        }
        hs_redirect('onboarding/employer.php');
    }
    $_SESSION['hs_active_role'] = 'employer';
    $_SESSION['hs_role'] = 'employer';
    return $u;
}

function hs_require_seeker(): array {
    $u = hs_require_auth();
    if (($u['role'] ?? '') === 'admin') hs_redirect('admin/dashboard.php');
    $uid = (int)$u['id'];
    if (!hs_user_has_seeker($uid)) {
        if (hs_user_has_employer($uid) && ($_SESSION['hs_active_role'] ?? '') !== 'job_seeker') {
            hs_flash_set('Access restricted: you are signed in as an Employer.', 'err');
            hs_redirect('employer/home.php');
        }
        hs_redirect('onboarding/seeker.php');
    }
    $_SESSION['hs_active_role'] = 'job_seeker';
    $_SESSION['hs_role'] = 'job_seeker';
    return $u;
}

function hs_get_employer_profile_db(int $userId): array {
    $stmt = hs_db()->prepare(
        'SELECT u.full_name, u.email, u.country_code, u.mobile,
                ep.company_name, ep.industry, ep.location, ep.contact_number, ep.company_email,
                ep.latitude, ep.longitude, ep.website, ep.logo,
                ep.about, ep.position_title, ep.employment_type, ep.salary, ep.job_details
         FROM users u
         LEFT JOIN employer_profiles ep ON ep.user_id = u.id
         WHERE u.id = :uid LIMIT 1'
    );
    $stmt->execute([':uid' => $userId]);
    $r = $stmt->fetch() ?: [];
    return [
        'full_name'       => $r['full_name'] ?? 'Employer',
        'email'           => $r['email'] ?? '',
        'country_code'    => $r['country_code'] ?? '+91',
        'mobile'          => $r['mobile'] ?? '',
        'company_name'    => $r['company_name'] ?? '',
        'industry'        => $r['industry'] ?? '',
        'location'        => $r['location'] ?? '',
        'contact_number'  => $r['contact_number'] ?: ($r['mobile'] ?? ''),
        'company_email'   => $r['company_email'] ?: ($r['email'] ?? ''),
        'latitude'        => $r['latitude'] !== null ? (string)$r['latitude'] : '',
        'longitude'       => $r['longitude'] !== null ? (string)$r['longitude'] : '',
        'website'         => $r['website'] ?? '',
        'logo'            => $r['logo'] ?: 'assets/img/company.svg',
        'about'           => $r['about'] ?? '',
        'position_title'  => $r['position_title'] ?? '',
        'employment_type' => $r['employment_type'] ?? 'Full time',
        'salary'          => $r['salary'] !== null ? (string)(int)(float)$r['salary'] : '',
        'job_details'     => $r['job_details'] ?? '',
    ];
}

function hs_get_seeker_profile_db(int $userId): array {
    $stmt = hs_db()->prepare(
        'SELECT u.full_name, u.email, u.country_code, u.mobile,
                sp.dob, sp.age, sp.nationality, sp.city, sp.latitude, sp.longitude,
                sp.qualification, sp.experience, sp.expected_ctc, sp.employment_type,
                sp.industry, sp.industries_json, sp.company_prefs_json, sp.work_type,
                sp.skills, sp.bio, sp.photo, sp.resume, sp.cv_name, sp.resume_size, sp.resume_date
         FROM users u
         LEFT JOIN seeker_profiles sp ON sp.user_id = u.id
         WHERE u.id = :uid LIMIT 1'
    );
    $stmt->execute([':uid' => $userId]);
    $r = $stmt->fetch() ?: [];
    $age = $r['age'] ?? null;
    if ($age === null && !empty($r['dob'])) {
        try { $age = (new DateTime($r['dob']))->diff(new DateTime())->y; } catch (Throwable $e) { $age = null; }
    }
    $industries = json_decode((string)($r['industries_json'] ?? '[]'), true);
    if (!is_array($industries) || empty($industries)) {
        $industries = !empty($r['industry']) ? [$r['industry']] : [];
    }
    $companyPrefs = json_decode((string)($r['company_prefs_json'] ?? '[]'), true);
    if (!is_array($companyPrefs)) $companyPrefs = [];

    $stTk = hs_db()->prepare('SELECT id, ticket_name, pdf_path, pdf_name FROM seeker_tickets WHERE user_id = :uid ORDER BY id ASC LIMIT 5');
    $stTk->execute([':uid' => $userId]);
    $tickets = $stTk->fetchAll() ?: [];

    return [
        'full_name'       => $r['full_name'] ?? 'Candidate',
        'email'           => $r['email'] ?? '',
        'country_code'    => $r['country_code'] ?? '+91',
        'mobile'          => $r['mobile'] ?? '',
        'dob'             => $r['dob'] ?? '',
        'age'             => $age !== null ? (string)(int)$age : '',
        'nationality'     => $r['nationality'] ?? 'Indian',
        'city'            => $r['city'] ?? '',
        'latitude'        => $r['latitude'] !== null ? (string)$r['latitude'] : '',
        'longitude'       => $r['longitude'] !== null ? (string)$r['longitude'] : '',
        'qualification'   => $r['qualification'] ?? '',
        'experience'      => $r['experience'] ?? '0',
        'expected_ctc'    => $r['expected_ctc'] !== null ? (string)(int)(float)$r['expected_ctc'] : '',
        'employment_type' => $r['employment_type'] ?? 'Full time',
        'industry'        => $r['industry'] ?? ($industries[0] ?? ''),
        'industries'      => $industries,
        'company_prefs'   => $companyPrefs,
        'work_type'       => $r['work_type'] ?? '',
        'tickets'         => $tickets,
        'skills'          => $r['skills'] ?? '',
        'bio'             => $r['bio'] ?? '',
        'photo'           => $r['photo'] ?: 'assets/img/user.svg',
        'resume'          => $r['resume'] ?? '',
        'cv_name'         => $r['cv_name'] ?: (!empty($r['resume']) ? basename((string)$r['resume']) : ''),
        'resume_size'     => $r['resume_size'] ?? '',
        'resume_date'     => $r['resume_date'] ?? '',
    ];
}

function hs_company_colors(): array {
    return [
        'Acme Technologies Ltd.' => ['#3445d1', '#17236b'],
        'TechNova Solutions'     => ['#6366f1', '#4338ca'],
        'Brightpath Finance'     => ['#0ea5e9', '#0369a1'],
        'Lumen Studio'           => ['#f59e0b', '#b45309'],
        'GreenLeaf Retail'       => ['#10b981', '#047857'],
        'Orbit Media'            => ['#8b5cf6', '#6d28d9'],
    ];
}

function hs_company_logo(string $company, int $size = 46): string {
    $colors = hs_company_colors();
    $pair = $colors[$company] ?? ['#3445d1', '#17236b'];
    $words = preg_split('/\s+/', trim($company));
    $init = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $init .= strtoupper(substr($w, 0, 1));
    }
    return '<div class="clogo" style="width:' . $size . 'px;height:' . $size . 'px;background:linear-gradient(135deg,' . e($pair[0]) . ',' . e($pair[1]) . ')">' . e($init ?: 'HS') . '</div>';
}

function hs_db_candidates_for_employer(int $employerId): array {
    $pdo = hs_db();
    $stmt = $pdo->prepare(
        "SELECT u.id, u.full_name, sp.dob, sp.age, sp.city, sp.qualification, sp.experience,
                sp.expected_ctc, sp.employment_type, sp.industry, sp.skills, sp.photo, sp.resume,
                ca.action AS emp_action
         FROM users u
         JOIN seeker_profiles sp ON sp.user_id = u.id
         LEFT JOIN candidate_actions ca ON ca.seeker_id = u.id AND ca.employer_id = :eid
         WHERE u.is_active = 1 AND u.id != :eid2
         ORDER BY u.id ASC"
    );
    $stmt->execute([':eid' => $employerId, ':eid2' => $employerId]);
    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $age = !empty($r['age']) ? (int)$r['age'] : 25;
        if (empty($r['age']) && !empty($r['dob'])) {
            try {
                $age = max(18, (new DateTime($r['dob']))->diff(new DateTime())->y);
            } catch (Throwable $e) {
                $age = 25;
            }
        }
        $ctc = (float)($r['expected_ctc'] ?? 0);
        $salStr = $ctc > 0 ? '₹' . number_format($ctc) : 'Negotiable';
        $skills = array_values(array_filter(array_map('trim', explode(',', (string)($r['skills'] ?? '')))));
        $out[] = [
            'id'              => (int)$r['id'],
            'name'            => (string)$r['full_name'],
            'age'             => $age,
            'role'            => (string)($r['qualification'] ?: 'Candidate'),
            'exp'             => (string)($r['experience'] ?: '0'),
            'industry'        => (string)($r['industry'] ?: 'General'),
            'employment_type' => (string)($r['employment_type'] ?: 'Full time'),
            'salary'          => $salStr,
            'location'        => (string)($r['city'] ?: 'India'),
            'skills'          => $skills,
            'img'             => (string)($r['photo'] ?: 'assets/img/user.svg'),
            'resume'          => (string)($r['resume'] ?? ''),
            'emp_action'      => $r['emp_action'] ?? null,
        ];
    }
    return $out;
}

function hs_db_employer_jobs(int $employerId): array {
    $pdo = hs_db();
    $pdo->prepare("UPDATE jobs SET status = 'expired' WHERE status = 'active' AND deadline < CURDATE()")->execute();
    $stmt = $pdo->prepare(
        "SELECT j.*,
                (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicants_cnt
         FROM jobs j
         WHERE j.employer_id = :eid AND j.is_deleted = 0
         ORDER BY j.created_at DESC, j.id DESC"
    );
    $stmt->execute([':eid' => $employerId]);
    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $skills = json_decode((string)($r['skills_json'] ?? '[]'), true);
        if (!is_array($skills)) $skills = [];
        $out[] = [
            'id'            => (int)$r['id'],
            'job_code'      => (string)$r['job_code'],
            'title'         => (string)$r['title'],
            'company'       => (string)$r['company'],
            'description'   => (string)$r['description'],
            'location'      => (string)$r['location'],
            'employment'    => (string)$r['employment'],
            'workplace'     => (string)$r['workplace'],
            'type'          => (string)$r['type'],
            'exp'           => (string)$r['exp'],
            'min'           => (float)$r['min_lpa'],
            'max'           => (float)$r['max_lpa'],
            'sal'           => '₹' . hs_lpa($r['min_lpa']) . '–' . hs_lpa($r['max_lpa']) . ' LPA',
            'skills'        => $skills,
            'qualification' => (string)$r['qualification'],
            'vacancies'     => (int)$r['vacancies'],
            'deadline'      => (string)$r['deadline'],
            'status'        => (string)$r['status'],
            'posted'        => date('d M Y', strtotime((string)$r['created_at'])),
            'applicants'    => (int)$r['applicants_cnt'],
        ];
    }
    return $out;
}

function hs_db_seeker_jobs(int $seekerId): array {
    $pdo = hs_db();
    $pdo->prepare("UPDATE jobs SET status = 'expired' WHERE status = 'active' AND deadline < CURDATE()")->execute();
    $stmt = $pdo->prepare(
        "SELECT j.*,
                (SELECT a.id FROM applications a WHERE a.job_id = j.id AND a.seeker_id = :sid LIMIT 1) AS applied_id,
                (SELECT ja.action FROM job_actions ja WHERE ja.job_id = j.id AND ja.seeker_id = :sid2 LIMIT 1) AS ja_action
         FROM jobs j
         WHERE j.is_deleted = 0 AND j.status = 'active' AND j.deadline >= CURDATE() AND j.employer_id != :sid3 AND EXISTS (SELECT 1 FROM users u WHERE u.id=j.employer_id AND u.is_active=1)
         ORDER BY j.created_at DESC, j.id DESC"
    );
    $stmt->execute([':sid' => $seekerId, ':sid2' => $seekerId, ':sid3' => $seekerId]);
    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $skills = json_decode((string)($r['skills_json'] ?? '[]'), true);
        if (!is_array($skills)) $skills = [];
        $out[] = [
            'id'            => (int)$r['id'],
            'job_code'      => (string)$r['job_code'],
            'title'         => (string)$r['title'],
            'company'       => (string)$r['company'],
            'description'   => (string)$r['description'],
            'location'      => (string)$r['location'],
            'employment'    => (string)$r['employment'],
            'workplace'     => (string)$r['workplace'],
            'type'          => (string)$r['type'],
            'exp'           => (string)$r['exp'],
            'min'           => (float)$r['min_lpa'],
            'max'           => (float)$r['max_lpa'],
            'sal'           => '₹' . hs_lpa($r['min_lpa']) . '–' . hs_lpa($r['max_lpa']) . ' LPA',
            'skills'        => $skills,
            'qualification' => (string)$r['qualification'],
            'vacancies'     => (int)$r['vacancies'],
            'deadline'      => (string)$r['deadline'],
            'posted'        => date('d M Y', strtotime((string)$r['created_at'])),
            'is_applied'    => !empty($r['applied_id']),
            'ja_action'     => $r['ja_action'] ?? null,
        ];
    }
    return $out;
}

function hs_db_is_job_applied(int $seekerId, int $jobId): bool {
    $stmt = hs_db()->prepare('SELECT 1 FROM applications WHERE seeker_id = :sid AND job_id = :jid LIMIT 1');
    $stmt->execute([':sid' => $seekerId, ':jid' => $jobId]);
    return (bool)$stmt->fetchColumn();
}

function hs_db_apply_job(int $seekerId, int $jobId, string $status = 'Applied'): bool {
    $pdo = hs_db();
    $pdo->beginTransaction();
    try {
        $stJob = $pdo->prepare("SELECT id, employer_id, title, company FROM jobs WHERE id = :jid AND status = 'active' AND deadline >= CURDATE() AND EXISTS (SELECT 1 FROM users u WHERE u.id=jobs.employer_id AND u.is_active=1) FOR UPDATE");
        $stJob->execute([':jid' => $jobId]);
        $job = $stJob->fetch();
        if (!$job) {
            $pdo->rollBack();
            return false;
        }

        $stChk = $pdo->prepare('SELECT id FROM applications WHERE seeker_id = :sid AND job_id = :jid LIMIT 1');
        $stChk->execute([':sid' => $seekerId, ':jid' => $jobId]);
        if ($stChk->fetchColumn()) {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare('INSERT INTO applications (job_id, seeker_id, status, seeker_interested, applied_label) VALUES (:jid, :sid, :st, 1, :lbl)')
            ->execute([':jid' => $jobId, ':sid' => $seekerId, ':st' => $status, ':lbl' => date('d M Y')]);

        $pdo->prepare(
            "INSERT INTO job_actions (seeker_id, job_id, action) VALUES (:sid, :jid, 'applied')
             ON DUPLICATE KEY UPDATE action = 'applied', updated_at = NOW()"
        )->execute([':sid' => $seekerId, ':jid' => $jobId]);

        $stSk = $pdo->prepare('SELECT full_name FROM users WHERE id = :sid LIMIT 1');
        $stSk->execute([':sid' => $seekerId]);
        $skName = (string)($stSk->fetchColumn() ?: 'A candidate');

        hs_notify((int)$job['employer_id'],'employer','match','New job application',"{$skName} applied for {$job['title']} ({$job['company']}).");

        // I1: Check if employer already accepted this candidate -> mutual match -> auto-create interview
        $stEmpAct = $pdo->prepare("SELECT action FROM candidate_actions WHERE employer_id = :eid AND seeker_id = :sid LIMIT 1");
        $stEmpAct->execute([':eid' => (int)$job['employer_id'], ':sid' => $seekerId]);
        if ($stEmpAct->fetchColumn() === 'accepted') {
            $pdo->prepare('UPDATE applications SET employer_interested = 1 WHERE job_id = :jid AND seeker_id = :sid')
                ->execute([':jid' => $jobId, ':sid' => $seekerId]);
            hs_create_interview_if_missing((int)$job['employer_id'], $seekerId, $jobId, 'Match Interview');
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}

function hs_db_invitations_for_seeker(int $seekerId): array {
    $stmt = hs_db()->prepare(
        "SELECT ca.id, ca.job_id, ca.invitation_status, ca.invitation_message, ca.created_at,
                COALESCE(j.title, ep.position_title, 'Open Role') AS title,
                COALESCE(j.company, ep.company_name, 'HireSwipe Partner') AS company,
                COALESCE(j.location, ep.location, 'India') AS location,
                COALESCE(j.employment, ep.employment_type, 'Full Time') AS employment,
                COALESCE(j.min_lpa, 8) AS min_lpa,
                COALESCE(j.max_lpa, 14) AS max_lpa
         FROM invitations ca
         LEFT JOIN jobs j ON j.id = ca.job_id
         LEFT JOIN employer_profiles ep ON ep.user_id = ca.employer_id
         WHERE ca.seeker_id = :sid
         ORDER BY ca.id DESC"
    );
    $stmt->execute([':sid' => $seekerId]);
    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id'         => (int)$r['id'],
            'job_id'     => $r['job_id'] ? (int)$r['job_id'] : 0,
            'title'      => (string)$r['title'],
            'company'    => (string)$r['company'],
            'location'   => (string)$r['location'],
            'employment' => (string)$r['employment'],
            'min'        => (float)$r['min_lpa'],
            'max'        => (float)$r['max_lpa'],
            'status'     => (string)($r['invitation_status'] ?: 'Pending'),
            'message'    => (string)($r['invitation_message'] ?? ''),
            'invited_at' => date('d M Y', strtotime((string)$r['created_at'])),
        ];
    }
    return $out;
}

function hs_db_applied_for_seeker(int $seekerId): array {
    $stmt = hs_db()->prepare(
        "SELECT a.id, a.job_id, a.status, a.applied_label, a.created_at,
                j.title, j.company, j.location, j.employment, j.min_lpa, j.max_lpa
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         WHERE a.seeker_id = :sid
         ORDER BY a.created_at DESC, a.id DESC"
    );
    $stmt->execute([':sid' => $seekerId]);
    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id'         => (int)$r['id'],
            'job_id'     => (int)$r['job_id'],
            'title'      => (string)$r['title'],
            'company'    => (string)$r['company'],
            'location'   => (string)$r['location'],
            'employment' => (string)$r['employment'],
            'min'        => (float)$r['min_lpa'],
            'max'        => (float)$r['max_lpa'],
            'status'     => (string)$r['status'],
            'applied_at' => (string)($r['applied_label'] ?: date('d M Y', strtotime((string)$r['created_at']))),
        ];
    }
    return $out;
}

function hs_db_notifications(int $userId, string $audience): array {
    $stmt = hs_db()->prepare(
        'SELECT id, notif_type AS type, title, description AS `desc`, created_at, time_label AS time, avatar_img AS img, is_fresh AS fresh, is_read
         FROM notifications
         WHERE user_id = :uid AND audience = :aud
         ORDER BY id DESC'
    );
    $stmt->execute([':uid' => $userId, ':aud' => $audience]);
    $rows=$stmt->fetchAll();
    foreach($rows as &$row){$row['time']=date('d M, g:i A',strtotime($row['created_at']));}
    unset($row);return $rows;
}

function hs_db_unread_count(int $userId, string $audience): int {
    $stmt = hs_db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND audience = :aud AND is_read = 0');
    $stmt->execute([':uid' => $userId, ':aud' => $audience]);
    return (int)$stmt->fetchColumn();
}

function hs_default_notification_prefs(string $role): array {
    if ($role === 'employer') {
        return [
            'inapp'  => true,
            'cats'   => [
                'match'     => true,
                'interview' => true,
                'job'       => true,
                'profile'   => true,
            ],
            'email'  => true,
            'sms'    => false,
            'remind' => '30',
        ];
    }
    return [
        'inapp'  => true,
        'cats'   => [
            'job'       => true,
            'app'       => true,
            'interview' => true,
            'message'   => true,
            'profile'   => true,
        ],
        'email'  => true,
        'sms'    => false,
        'remind' => '30',
    ];
}

function hs_normalize_notification_prefs(string $role, $raw): array {
    $defaults = hs_default_notification_prefs($role);
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $raw = $decoded;
        }
    }
    if (!is_array($raw)) {
        return $defaults;
    }

    $cats = $defaults['cats'];
    if (isset($raw['cats']) && is_array($raw['cats'])) {
        foreach ($cats as $k => $v) {
            if (array_key_exists($k, $raw['cats'])) {
                $cats[$k] = (bool)$raw['cats'][$k];
            }
        }
    }

    $allowedRemind = ['0', '15', '30', '60', '1440'];
    $remind = (string)($raw['remind'] ?? $defaults['remind']);
    if (!in_array($remind, $allowedRemind, true)) {
        $remind = $defaults['remind'];
    }

    return [
        'inapp'  => array_key_exists('inapp', $raw) ? (bool)$raw['inapp'] : $defaults['inapp'],
        'cats'   => $cats,
        'email'  => array_key_exists('email', $raw) ? (bool)$raw['email'] : $defaults['email'],
        'sms'    => array_key_exists('sms', $raw) ? (bool)$raw['sms'] : $defaults['sms'],
        'remind' => $remind,
    ];
}

function hs_create_interview_if_missing(int $employerId, int $seekerId, int $jobId, string $roundTitle = 'Match Interview'): ?string {
    $pdo = hs_db();
    $stChk = $pdo->prepare("SELECT meeting_link FROM interviews WHERE employer_id = :eid AND seeker_id = :sid AND job_id = :jid AND status NOT IN ('Cancelled') LIMIT 1");
    $stChk->execute([':eid' => $employerId, ':sid' => $seekerId, ':jid' => $jobId]);
    $existing = $stChk->fetchColumn();
    if ($existing !== false) {
        return (string)$existing;
    }

    $link = hs_generate_meeting_link($jobId, $employerId, $seekerId);
    $stEmp = $pdo->prepare('SELECT full_name FROM users WHERE id = :id LIMIT 1');
    $stEmp->execute([':id' => $employerId]);
    $empName = (string)($stEmp->fetchColumn() ?: 'Employer');

    $stJob = $pdo->prepare('SELECT title, company FROM jobs WHERE id = :id LIMIT 1');
    $stJob->execute([':id' => $jobId]);
    $jobRow = $stJob->fetch();
    $jobTitle = $jobRow ? (string)$jobRow['title'] : 'Open Role';

    $scheduledAt = date('Y-m-d H:i:s', strtotime('+1 day 11:00:00'));
    $pdo->prepare(
        "INSERT INTO interviews (employer_id, seeker_id, job_id, round_title, mode, interviewer_name, scheduled_at, meeting_link, duration_mins, status)
         VALUES (:eid, :sid, :jid, :round, 'Video call', :who, :at, :link, 45, 'Scheduled')"
    )->execute([
        ':eid'   => $employerId,
        ':sid'   => $seekerId,
        ':jid'   => $jobId > 0 ? $jobId : null,
        ':round' => $roundTitle,
        ':who'   => $empName,
        ':at'    => $scheduledAt,
        ':link'  => $link,
    ]);

    if ($jobId > 0) {
        $pdo->prepare('UPDATE applications SET video_call_link = :link WHERE job_id = :jid AND seeker_id = :sid')
            ->execute([':link' => $link, ':jid' => $jobId, ':sid' => $seekerId]);
    }

    hs_notify($seekerId, 'seeker', 'interview', 'Interview scheduled', "You matched for {$jobTitle}! A video interview has been scheduled.");
    hs_notify($employerId, 'employer', 'interview', 'Interview scheduled', "Mutual match for {$jobTitle}! A video interview has been scheduled.");
    return $link;
}

function hs_get_subscription(int $userId): array {
    $pdo = hs_db();
    $st = $pdo->prepare('SELECT * FROM subscriptions WHERE user_id = :uid ORDER BY id DESC LIMIT 1');
    $st->execute([':uid' => $userId]);
    $row = $st->fetch();
    if (!$row) {
        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime('+14 days'));
        $pdo->prepare("INSERT INTO subscriptions (user_id, plan, start_date, end_date) VALUES (:uid, 'trial', :sd, :ed)")
            ->execute([':uid' => $userId, ':sd' => $start, ':ed' => $end]);
        return ['plan' => 'trial', 'start_date' => $start, 'end_date' => $end, 'expired' => false];
    }
    $expired = (string)$row['end_date'] < date('Y-m-d');
    return [
        'plan'       => (string)$row['plan'],
        'start_date' => (string)$row['start_date'],
        'end_date'   => (string)$row['end_date'],
        'expired'    => $expired,
    ];
}

function hs_get_notification_prefs_db(int $userId, string $role): array {
    $normRole = ($role === 'employer') ? 'employer' : 'job_seeker';
    $defaults = hs_default_notification_prefs($normRole);
    if ($userId <= 0) {
        return $defaults;
    }

    try {
        $stmt = hs_db()->prepare(
            'SELECT prefs_json FROM notification_preferences WHERE user_id = :uid AND role = :role LIMIT 1'
        );
        $stmt->execute([':uid' => $userId, ':role' => $normRole]);
        $row = $stmt->fetch();
        if ($row && isset($row['prefs_json'])) {
            return hs_normalize_notification_prefs($normRole, $row['prefs_json']);
        }
    } catch (Throwable $e) {
        // Fallback if table hasn't been created yet on an un-migrated DB
    }

    $sessKey = ($normRole === 'employer') ? 'hs_prefs_employer' : 'hs_prefs_seeker';
    if (!empty($_SESSION[$sessKey]) && is_array($_SESSION[$sessKey])) {
        return hs_normalize_notification_prefs($normRole, $_SESSION[$sessKey]);
    }
    return $defaults;
}

function hs_save_notification_prefs_db(int $userId, string $role, array $prefs): void {
    $normRole = ($role === 'employer') ? 'employer' : 'job_seeker';
    $clean = hs_normalize_notification_prefs($normRole, $prefs);
    $sessKey = ($normRole === 'employer') ? 'hs_prefs_employer' : 'hs_prefs_seeker';
    $_SESSION[$sessKey] = $clean;

    if ($userId <= 0) {
        return;
    }
    try {
        $stmt = hs_db()->prepare(
            'INSERT INTO notification_preferences (user_id, role, prefs_json)
             VALUES (:uid, :role, :json)
             ON DUPLICATE KEY UPDATE prefs_json = VALUES(prefs_json), updated_at = NOW()'
        );
        $stmt->execute([
            ':uid'  => $userId,
            ':role' => $normRole,
            ':json' => json_encode($clean, JSON_UNESCAPED_UNICODE),
        ]);
    } catch (Throwable $e) {
        // Session copy already updated if table not yet migrated
    }
}
