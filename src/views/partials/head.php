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
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, viewport-fit=cover">
<meta name="theme-color" content="#FFFFFF">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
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
<link rel="stylesheet" href="<?= $assets_path ?>plugins/icons/feather/feather.css">

<link rel="stylesheet" href="<?= $assets_path ?>css/style.css">
<link rel="stylesheet" href="<?= $assets_path ?>css/responsive.css">
<style>
@keyframes autoHideLoader {
  0%, 80% { opacity: 1; visibility: visible; }
  100% { opacity: 0; visibility: hidden; pointer-events: none; display: none !important; }
}
#global-loader {
  animation: autoHideLoader 0.5s ease-out forwards;
  animation-delay: 0.4s;
}

/* ============================================================
   PREMIUM LOGO LOADER
   The old .whirly-loader spinner is fully removed (display:none)
   rather than reused — the loader is rebuilt from scratch as two
   CSS pseudo-elements on #global-loader itself, so no page's
   HTML needs to change:
     ::before  = your logo, centered, gently pulsing
     ::after   = a brand-color ring spinning around it (its
                 center is transparent so the logo shows through)
   ============================================================ */
#global-loader{
  position:fixed;
  inset:0;
  z-index:9999;
  background:radial-gradient(circle at 50% 42%, #FFFFFF 0%, #F4F5F9 100%);
}

/* Old spinner — removed completely */
#global-loader .whirly-loader{
  display:none !important;
}

/* Logo mark */
#global-loader::before{
  content:"";
  position:absolute;
  top:50%;
  left:50%;
  width:112px;
  height:112px;
  transform:translate(-50%,-50%);
  border-radius:50%;
  background-color:#FFFFFF;
  background-image:url('<?= $assets_path ?>img/OM SAI LOGO.jpeg');
  background-repeat:no-repeat;
  background-position:center;
  background-size:68%;
  box-shadow:0 10px 28px -10px rgba(14,26,48,0.3);
  animation:pt-logo-pulse 1.3s ease-in-out infinite;
  z-index:1;
}

/* Rotating brand-color ring around the logo */
#global-loader::after{
  content:"";
  position:absolute;
  top:50%;
  left:50%;
  width:136px;
  height:136px;
  transform:translate(-50%,-50%);
  border-radius:50%;
  border:3px solid #EEF0F5;
  border-top-color:#F97316;
  border-right-color:#1E5AA8;
  background:transparent;
  animation:pt-loader-spin 0.9s linear infinite;
  z-index:2;
}

@keyframes pt-logo-pulse{
  0%, 100% { transform:translate(-50%,-50%) scale(1); }
  50%      { transform:translate(-50%,-50%) scale(0.94); }
}
@keyframes pt-loader-spin{
  to { transform:translate(-50%,-50%) rotate(360deg); }
}
/* Global Modal Close Button Fix (overrides theme white-circle conflict) */
.modal .modal-header .btn-close,
.modal .modal-header .btn-close.btn-close-white {
  background-color: rgba(255, 255, 255, 0.92) !important;
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%230f172a'%3e%3cpath d='M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z'/%3e%3c/svg%3e") !important;
  background-repeat: no-repeat !important;
  background-position: center !important;
  background-size: 11px 11px !important;
  filter: none !important;
  opacity: 0.92 !important;
  width: 30px !important;
  height: 30px !important;
  padding: 0 !important;
  border-radius: 50% !important;
  box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16) !important;
}
.modal .modal-header .btn-close:hover {
  background-color: #ffffff !important;
  opacity: 1 !important;
}
</style>
</head>