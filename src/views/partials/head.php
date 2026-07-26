<?php
if (!isset($assets_path)) {
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if (basename($docRoot) === 'public' || (file_exists($docRoot . '/assets/css/style.css'))) {
        $assets_path = '/assets/';
        $index_path  = '/index.php';
        $logout_path = '/logout.php';
        $view_path   = '/src/views/';
    } elseif (file_exists($docRoot . '/public/assets/css/style.css')) {
        $assets_path = '/public/assets/';
        $index_path  = '/public/index.php';
        $logout_path = '/public/logout.php';
        $view_path   = '/src/views/';
    } else {
        $current_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $is_public = (basename($current_dir) === 'public');
        $assets_path = $is_public ? 'assets/' : '../../../public/assets/';
        $index_path  = $is_public ? 'index.php' : '../../../public/index.php';
        $logout_path = $is_public ? 'logout.php' : '../../../public/logout.php';
        $view_path   = $is_public ? '../src/views/' : '../';
    }
}
?>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
<meta name="description" content="POS - Bootstrap Admin Template">
<meta name="keywords" content="admin, estimates, bootstrap, business, corporate, creative, invoice, html5, responsive, Projects">
<meta name="author" content="Dreamguys - Bootstrap Admin Template">
<meta name="robots" content="noindex, nofollow">
<title>Om Sai Fabrication</title>

<link rel="shortcut icon" type="image/x-icon" href="<?= $assets_path ?>img/favicon.jpg">

<link rel="stylesheet" href="<?= $assets_path ?>css/bootstrap.min.css">

<link rel="stylesheet" href="<?= $assets_path ?>css/animate.css">

<link rel="stylesheet" href="<?= $assets_path ?>plugins/select2/css/select2.min.css">

<link rel="stylesheet" href="<?= $assets_path ?>css/bootstrap-datetimepicker.min.css">

<link rel="stylesheet" href="<?= $assets_path ?>css/dataTables.bootstrap4.min.css">

<link rel="stylesheet" href="<?= $assets_path ?>plugins/fontawesome/css/fontawesome.min.css">
<link rel="stylesheet" href="<?= $assets_path ?>plugins/fontawesome/css/all.min.css">

<link rel="stylesheet" href="<?= $assets_path ?>css/style.css">
<style>
@keyframes autoHideLoader {
  0%, 80% { opacity: 1; visibility: visible; }
  100% { opacity: 0; visibility: hidden; pointer-events: none; display: none !important; }
}
#global-loader {
  animation: autoHideLoader 0.5s ease-out forwards;
  animation-delay: 0.4s;
}
</style>
</head>
