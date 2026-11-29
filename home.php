<?php
require_once __DIR__ . '/includes/bootstrap.php';
$role = $_SESSION['hs_role'] ?? 'job_seeker';
hs_redirect($role === 'employer' ? 'employer-home.php' : 'seeker-home.php');
