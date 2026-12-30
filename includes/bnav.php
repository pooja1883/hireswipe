<?php
/**
 * Shared Bottom Navigation Bar — Strictly Separated by User Role
 * Employer: Home | Post | Interview | Profile
 * Job Seeker: Home | Apply | Interview | Profile
 */
$active_page = $active_page ?? 'home';
$session_role = $_SESSION['hs_role'] ?? 'job_seeker';
$nav_role = $nav_role ?? ($session_role === 'employer' ? 'employer' : 'seeker');

if ($nav_role === 'employer') {
    $nav_items = [
        ['home',       'employer/home.php',       'Home',      'home'],
        ['jobs',       'employer/jobs.php',       'Post',      'job'],
        ['interviews', 'employer/interviews.php', 'Interview', 'video'],
        ['profile',    'employer/profile.php',    'Profile',   'user'],
    ];
} else {
    $nav_items = [
        ['home',       'seeker/home.php',         'Home',      'home'],
        ['jobs',       'seeker/jobs.php',         'Apply',     'job'],
        ['interviews', 'seeker/interviews.php',   'Interview', 'video'],
        ['profile',    'seeker/profile.php',      'Profile',   'user'],
    ];
}
?>
<nav class="bnav" id="bnav" aria-label="Primary navigation">
<?php foreach ($nav_items as [$key, $href, $label, $icon]): ?>
  <a href="<?= e(hs_url($href)) ?>" class="<?= $active_page === $key ? 'on' : '' ?>">
    <span class="bi"><?= hs_ic($icon) ?></span><?= e($label) ?>
  </a>
<?php endforeach; ?>
</nav>
