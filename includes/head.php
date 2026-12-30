<?php
$page_title = $page_title ?? 'HireSwipe';
$extra_css  = $extra_css ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($page_title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= HS_REL ?>assets/css/style.css?v=4">
<?php foreach ($extra_css as $css): ?>
<link rel="stylesheet" href="<?= e(hs_url($css)) ?>?v=3">
<?php endforeach; ?>
</head>
