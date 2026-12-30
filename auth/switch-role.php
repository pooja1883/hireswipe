<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$user = hs_require_auth();
if (($user['role'] ?? '') === 'admin') hs_redirect('admin/dashboard.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hs_redirect_for_user($user);
}

$uid = (int)$user['id'];
$current = hs_active_role($user);
$target = $current === 'employer' ? 'job_seeker' : 'employer';

if ($target === 'employer') {
    if (hs_user_has_employer($uid)) {
        $_SESSION['hs_active_role'] = 'employer';
        $_SESSION['hs_role'] = 'employer';
        hs_flash_set('Switched to Employer profile.', 'ok');
        hs_redirect('employer/home.php');
    } else {
        hs_flash_set('Please create employer', 'err');
        hs_redirect('onboarding/employer.php');
    }
} else {
    if (hs_user_has_seeker($uid)) {
        $_SESSION['hs_active_role'] = 'job_seeker';
        $_SESSION['hs_role'] = 'job_seeker';
        hs_flash_set('Switched to Job Seeker profile.', 'ok');
        hs_redirect('seeker/home.php');
    } else {
        hs_flash_set('Please create employee', 'err');
        hs_redirect('onboarding/seeker.php');
    }
}
