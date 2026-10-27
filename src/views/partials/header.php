<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($conn)) include_once __DIR__ . '/../../config/db.php';
$role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';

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

    if (isset($_SESSION['user']['id']) && isset($conn)) {
      $sessionUserId = (int)$_SESSION['user']['id'];
      $statusCheck = $conn->prepare('SELECT status FROM users WHERE id = ?');
      $statusCheck->bind_param('i', $sessionUserId);
      $statusCheck->execute();
      $statusResult = $statusCheck->get_result();
      $sessionUser = $statusResult ? $statusResult->fetch_assoc() : null;
      $sessionUserIsActive = $sessionUser && in_array(strtolower(trim((string)($sessionUser['status'] ?? ''))), ['1', 'active', 'enabled'], true);
      $scriptName = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
      $isOwnUserEdit = $scriptName === 'useredit.php'
        && (int)($_GET['id'] ?? 0) === $sessionUserId;

      if (!$sessionUserIsActive && !$isOwnUserEdit) {
        session_unset();
        session_destroy();
        $loginPath = str_replace('index.php', 'login.php', $index_path ?? '../../../public/index.php');
        header('Location: ' . $loginPath . '?disabled=1');
        exit;
      }
    }
?>
<style>
  /* ============================================================
     PREMIUM HEADER — minimal-risk version.
     - White background kept (no bg color change).
     - No display/width/height/position touched on .logo,
       .logo-small, or .header-left — that's what breaks the
       mini-sidebar collapse swap.
     - Bell icon and avatar link are BOTH technically
       ".nav-item.dropdown > .nav-link.dropdown-toggle", so bell
       rules are scoped with :not(.main-drop) on the parent <li>
       to stop them leaking onto the avatar (that was the cause
       of the misalignment).
     ============================================================ */
  :root{
    --hd-navy-950:#0E1A30;
    --hd-navy-850:#16305C;
    --hd-blue:#1E5AA8;
    --hd-orange:#F97316;
    --hd-orange-soft:#FFF1E6;
    --hd-border:#E6E8F0;
    --hd-text-600:#5B6479;
    --hd-gradient:linear-gradient(135deg, var(--hd-blue) 0%, var(--hd-orange) 100%);
  }

  .header{
    box-shadow:0 1px 2px rgba(16,24,40,0.04), 0 4px 16px -8px rgba(16,24,40,0.08);
  }

  /* Welcome block — vertically centered to full header height, proper hierarchy */
  .header .user-menu li.welcome-item{
    height:60px;
    display:flex;
    align-items:center;
    padding:0 16px;
    margin-right:4px;
    border-right:1px solid var(--hd-border);
  }
  .header .welcome-text{
    display:flex;
    align-items:baseline;
    gap:6px;
    min-width:0;
  }
  .header .welcome-label{
    font-size:13px;
    font-weight:400;
    color:var(--hd-text-600);
    white-space:nowrap;
  }
  .header .welcome-name{
    font-size:14px;
    font-weight:600;
    color:var(--hd-navy-850);
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
    max-width:200px;
  }
  .header .role-badge{
    font-size:11px;
    font-weight:700;
    color:var(--hd-blue);
    background:var(--hd-orange-soft);
    padding:2px 8px;
    border-radius:20px;
    text-transform:uppercase;
    letter-spacing:.3px;
    white-space:nowrap;
    flex-shrink:0;
  }
  @media (max-width:767.98px){
    .header .user-menu li.welcome-item{display:none}
  }

  /* Search — border/focus glow only */
  .top-nav-search .searchinputs{
    border-color:var(--hd-border);
    transition:.2s;
  }
  .top-nav-search .searchinputs:focus-within{
    border-color:var(--hd-orange);
    box-shadow:0 0 0 3px rgba(249,115,22,0.12);
  }
  .top-nav-search #searchdiv{
    background:var(--hd-gradient) !important;
  }
  .top-nav-search #searchdiv img{
    filter:brightness(0) invert(1);
  }

  /* Notification bell ONLY — :not(.main-drop) keeps this off the avatar link */
  .header li.nav-item.dropdown:not(.main-drop) > .nav-link.dropdown-toggle{
    transition:.2s;
    border-radius:8px;
  }
  .header li.nav-item.dropdown:not(.main-drop) > .nav-link.dropdown-toggle:hover{
    background:var(--hd-orange-soft);
  }

  /* Avatar — scoped to .userset only, never touches the bell */
  .header .userset .user-img img{
    border-radius:50%;
    object-fit:cover;
    outline:2px solid var(--hd-orange-soft);
    outline-offset:1px;
    transition:.2s;
  }
  .header .userset:hover .user-img img{
    outline-color:var(--hd-orange);
  }
  .header .user-img .status.online{
    background:#1C8A6E;
    box-shadow:0 0 0 2px #fff;
  }

  /* Profile dropdown card */
  .header .menu-drop-user{
    border:1px solid var(--hd-border);
    border-radius:14px;
    box-shadow:0 1px 2px rgba(16,24,40,0.04), 0 12px 32px -12px rgba(16,24,40,0.2);
    padding:14px;
    min-width:220px;
  }
  .header .menu-drop-user .profileset .user-img img{
    border-radius:50%;
    object-fit:cover;
    outline:2px solid var(--hd-orange-soft);
    outline-offset:1px;
  }
  .header .menu-drop-user .profilesets h5{
    font-family:'Plus Jakarta Sans',sans-serif;
    font-weight:700;
    font-size:13.5px;
    color:var(--hd-navy-950);
    margin:0;
  }
  .header .menu-drop-user hr{
    border-color:var(--hd-border);
    opacity:1;
  }
  .header .menu-drop-user .dropdown-item{
    border-radius:8px;
    font-size:13px;
    font-weight:500;
    color:var(--hd-text-600);
    transition:.15s;
  }
  .header .menu-drop-user .dropdown-item:hover{
    background:var(--hd-orange-soft);
    color:var(--hd-orange);
  }
  .header .menu-drop-user .dropdown-item.logout{
    color:#C0524A;
  }
  .header .menu-drop-user .dropdown-item.logout:hover{
    background:#FBEAE8;
    color:#C0524A;
  }
</style>
<div class="header">

<a id="mobile_btn" class="mobile_btn" href="#sidebar">
<span class="bar-icon">
<span></span>
<span></span>
<span></span>
</span>
</a>

<ul class="nav user-menu">
<li class="nav-item welcome-item">
  <span class="welcome-text">
    <span class="welcome-label">Welcome,</span>
    <span class="welcome-name"><?= isset($_SESSION['user']['email']) ? htmlspecialchars($_SESSION['user']['email']) : ''; ?></span>
    <span class="role-badge"><?= ucfirst(htmlspecialchars($role)); ?></span>
  </span>
</li>

<li class="nav-item dropdown has-arrow main-drop">
<a href="javascript:void(0);" class="dropdown-toggle nav-link userset" data-bs-toggle="dropdown">
<span class="user-img"><img src="<?= $assets_path ?>img/profiles/avator1.jpg" alt="">
<span class="status online"></span></span>
</a>
<div class="dropdown-menu menu-drop-user">
<div class="profilename">
<div class="profileset">
<span class="user-img"><img src="<?= $assets_path ?>img/profiles/avator1.jpg" alt="">
<span class="status online"></span></span>
<div class="profilesets">
<h5><?php echo htmlspecialchars(ucwords(str_replace('_',' ',$role)));?></h5>
</div>
</div>
<hr class="m-0">
<a class="dropdown-item" href="profile.html"> <i class="me-2" data-feather="user"></i> My Profile</a>
<a class="dropdown-item" href="generalsettings.html"><i class="me-2" data-feather="settings"></i>Settings</a>
<hr class="m-0">
<a class="dropdown-item logout pb-0" href="<?= $logout_path ?>"><img src="<?= $assets_path ?>img/icons/log-out.svg" class="me-2" alt="img">Logout</a>
</div>
</div>
</li>
</ul>


<div class="dropdown mobile-user-menu">
<a href="javascript:void(0);" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
<div class="dropdown-menu dropdown-menu-right">
<a class="dropdown-item" href="profile.html">My Profile</a>
<a class="dropdown-item" href="generalsettings.html">Settings</a>
<a class="dropdown-item" href="<?= $logout_path ?>">Logout</a>
</div>
</div>

</div>