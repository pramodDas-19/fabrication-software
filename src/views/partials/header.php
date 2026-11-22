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
    $isOwnUserEdit = $scriptName === 'useredit.php' && (int)($_GET['id'] ?? 0) === $sessionUserId;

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
  :root {
    --hd-navy-950: #0E1A30;
    --hd-blue: #1E5AA8;
    --hd-orange: #F97316;
    --hd-border: #E2E8F0;
  }

  .header {
    background: #FFFFFF;
    border-bottom: 1px solid var(--hd-border);
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 24px;
    position: fixed;
    top: 0;
    right: 0;
    left: 260px;
    z-index: 1001;
    transition: all 0.2s ease;
  }

  @media (max-width: 991.98px) {
    .header {
      left: 0;
      padding: 0 16px;
    }
  }

  .header-left-title {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .header-brand-tag {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 700;
    color: var(--hd-navy-950);
    letter-spacing: 0.02em;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .header-brand-tag .brand-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--hd-orange);
  }

  .header-right-actions {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .header-logout-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: #DC2626;
    background: #FEF2F2;
    border: 1px solid #FEE2E2;
    text-decoration: none;
    transition: all 0.2s ease;
  }

  .header-logout-btn:hover {
    background: #DC2626;
    color: #FFFFFF;
    border-color: #DC2626;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(220, 38, 38, 0.2);
  }

  .header-logout-btn svg {
    width: 15px;
    height: 15px;
  }
</style>

<div class="header">
  <div class="header-left-title">
    <a id="mobile_btn" class="mobile_btn" href="#sidebar">
      <span class="bar-icon">
        <span></span>
        <span></span>
        <span></span>
      </span>
    </a>
    <div class="header-brand-tag">
      <span class="brand-dot"></span>
      <span>OM SAI STEEL & HARDWARE</span>
    </div>
  </div>

  <div class="header-right-actions">
    <a href="<?= $logout_path ?>" class="header-logout-btn" title="Sign Out of System">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
      </svg>
      <span>Logout</span>
    </a>
  </div>
</div>
