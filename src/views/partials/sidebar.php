<?php


if (!isset($login_path)) {
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if (basename($docRoot) === 'public' || (file_exists($docRoot . '/assets/css/style.css'))) {
        $login_path = '/login.php';
    } else {
        $login_path = '/public/login.php';
    }
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    header("Location: " . $login_path);
    exit;
}

$role = $_SESSION['user']['role'];
$current = basename($_SERVER['PHP_SELF']);

if (!isset($view_path)) {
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

function lg_active($targetPage, $current) {
    return (basename($targetPage) === $current) ? 'is-active' : '';
}

/* Which accordion should be expanded on load — computed for every role,
   not just admin, so the active page is never hidden inside a closed menu. */
$purchaseOpen = in_array($current, ['inventory.php', 'purchase_entry.php', 'purchase_approvals.php']);
$stockOpen    = in_array($current, ['stock_list.php', 'categorylist.php', 'warehouse_locations.php', 'cut_pieces.php']);
$productOpen  = in_array($current, ['productlist.php', 'add_product.php', 'price_list.php']);
$approvalOpen = in_array($current, ['approval_center.php']);
$peopleOpen   = in_array($current, ['adduser.php', 'userlists.php', 'activity_logs.php']);
$customerOpen = in_array($current, ['add_customer.php', 'customer_list.php', 'ledger.php']);
$quoteOpen    = in_array($current, ['create_quotation.php', 'quotationlist.php', 'quotation_list.php', 'quotation_view.php', 'quotation_edit.php', 'followup_list.php']);
$invoiceOpen  = in_array($current, ['create_invoice.php', 'invoice_list.php', 'invoice_view.php', 'invoice_print.php', 'invoice_return.php']);
?>

<style>
  :root {
    /* Matching Login Page Colors */
    --sidebar-bg: #0E1A30;            /* Deep navy base — keeps text legible everywhere */
    --sidebar-bg-hover: #17284A;
    --sidebar-border: rgba(255,255,255,0.08);
    --sidebar-text: #FFFFFF;
    --sidebar-text-muted: #A7B3CC;
    --sidebar-accent: #F97316;        /* Orange accent, matches login button */
    --sidebar-accent-light: #FBCD8A;
    --sidebar-active-bg: var(--sidebar-bg-hover);
    --sidebar-active-border: #F97316;

    --font-display: 'Fraunces', Georgia, serif;
    --font-body: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  }

  /* ===========================
     SIDEBAR LAYOUT
  =========================== */

  .sidebar {
    /* Solid navy base + a faint diagonal wash of the login gradient,
       not a full-strength gradient — keeps every line of text readable
       top to bottom instead of fading into orange at the base. */
     background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
    border-right: 1px solid var(--sidebar-border);
    font-family: var(--font-body);
    display: flex;
    flex-direction: column;
    height: 100%;
    box-shadow: 2px 0 12px rgba(0,0,0,0.2);
    /* Sits above the header (z-index:1001 vs 999) — pulling top to 0
       lets it fill the space the old header-left toggle box left behind
       instead of starting 60px down below the header bar. */
    top: 0;
  }

  /* thin brand rule at the very top edge, echoing the login gradient bar */
  .sidebar::before{
    content:"";
    display:block;
    height:3px;
    width:100%;
    background: linear-gradient(90deg, #1E5AA8 0%, #F08A2E 100%);
  }

  /* ===========================
     BRAND SECTION
  =========================== */

  .sidebar-brand {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 18px 16px;
    border-bottom: 1px solid var(--sidebar-border);
  }

  .sidebar-brand-logo {
    width: 100%;
    max-width: 168px;
    background: #FFFFFF;
    border-radius: 12px;
    padding: 10px 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 14px -4px rgba(0,0,0,0.4);
  }

  .sidebar-brand-logo img {
    width: 100%;
    height: auto;
    max-width: 140px;
    display: block;
  }

  .sidebar-role {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.15em;
    color: var(--sidebar-text-muted);
    font-weight: 700;
    padding: 12px 16px;
    border-bottom: 1px solid var(--sidebar-border);
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .sidebar-role::before{
    content:"";
    width:6px;
    height:6px;
    border-radius:1px;
    background:var(--sidebar-accent);
    transform:rotate(45deg);
    flex:0 0 auto;
  }

  /* ===========================
     NAVIGATION
  =========================== */

  .sidebar-nav {
    flex: 1;
    overflow-y: auto;
    padding: 10px 10px 20px;
    scroll-behavior: smooth;
  }

  .sidebar-nav::-webkit-scrollbar {
    width: 5px;
  }

  .sidebar-nav::-webkit-scrollbar-track {
    background: transparent;
  }

  .sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(249, 115, 22, 0.3);
    border-radius: 10px;
  }

  .sidebar-nav::-webkit-scrollbar-thumb:hover {
    background: rgba(249, 115, 22, 0.5);
  }

  .sidebar-section {
    padding: 0;
    margin: 0 0 4px;
  }

  .sidebar-section-label{
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.14em;
    color: var(--sidebar-text-muted);
    padding: 14px 14px 6px;
  }

  /* ===========================
     NAV LINKS
  =========================== */

  .sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    border-radius: 8px;
    text-decoration: none;
    color: var(--sidebar-text-muted);
    transition: all 0.2s ease;
    font-size: 13px;
    font-weight: 500;
    margin: 2px 0;
    border-left: 3px solid transparent;
  }

  .sidebar-link:hover {
    color: var(--sidebar-text);
    background-color: var(--sidebar-bg-hover);
  }

  .sidebar-link.is-active {
    background-color: var(--sidebar-active-bg);
    color: var(--sidebar-accent-light);
    border-left: 3px solid var(--sidebar-active-border);
  }

  .sidebar-link svg {
    width: 16px;
    height: 16px;
    stroke-width: 1.8;
    flex-shrink: 0;
    color: inherit; /* let icon follow the link's own state color */
  }

  /* ===========================
     EXPANDABLE MENU
  =========================== */

  .sidebar-menu {
    border-radius: 8px;
    overflow: hidden;
  }

  .sidebar-menu-btn {
    width: 100%;
    background: none;
    border: none;
    color: var(--sidebar-text-muted);
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    transition: all 0.2s ease;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    font-family: var(--font-body);
    margin: 2px 0;
  }

  .sidebar-menu-btn:hover {
    background-color: var(--sidebar-bg-hover);
    color: var(--sidebar-text);
  }

  .sidebar-menu-btn:focus-visible {
    outline: 2px solid var(--sidebar-accent);
    outline-offset: -2px;
  }

  /* Menu is "open" (expanded) OR contains the active page — both get the
     highlighted treatment so you can always see where you are. */
  .sidebar-menu.open .sidebar-menu-btn,
  .sidebar-menu.has-active .sidebar-menu-btn {
    background-color: var(--sidebar-active-bg);
    color: var(--sidebar-accent-light);
  }

  .sidebar-menu-left {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size:14px;
  }

  .sidebar-menu-left svg {
    width: 16px;
    height: 16px;
    stroke-width: 1.8;
    flex-shrink: 0;
    color: #fff; /* was hardcoded #fff — now follows the button's state */
  }
  
  .sidebar-menu-left span{
    color: #fff; /* was hardcoded #fff — now follows the button's state */
  }

    
  .sidebar-arrow {
    font-size: 12px;
    transition: transform 0.3s ease;
    color:#fff;
  }

  .sidebar-menu.open .sidebar-arrow {
    transform: rotate(90deg);
    color: var(--sidebar-accent);
  }

  /* ===========================
     SUBMENU
  =========================== */

  .sidebar-submenu {
    display: flex;
    flex-direction: column;
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.35s ease;
    padding-left: 16px;
    margin-left: 14px;
    border-left: 1px solid var(--sidebar-border);
  }

  .sidebar-menu.open .sidebar-submenu {
    max-height: 500px;
  }

  .sidebar-submenu .sidebar-link {
    font-size: 13px;
    padding: 8px 10px;
    border-left: none;
    color:#fff;
  }

  .sidebar-submenu .sidebar-link.is-active {
    border-left: none;
    background-color: var(--sidebar-active-bg);
  }

  /* ===========================
     FOOTER
  =========================== */

  .sidebar-footer {
    border-top: 1px solid var(--sidebar-border);
    padding: 10px;
  }

  .sidebar-footer .sidebar-link {
    margin: 0;
  }

  .sidebar-footer .sidebar-link:hover {
    background-color: rgba(249, 115, 22, 0.15);
    color: var(--sidebar-accent-light);
  }
</style>

<div class="sidebar" id="sidebar">
  <!-- Brand Logo -->
  <div class="sidebar-brand">
    <div class="sidebar-brand-logo">
      <img src="<?= $assets_path ?>img/OM SAI LOGO.jpeg" alt="OM SAI Steel & Hardware">
    </div>
  </div>

  <!-- User Role -->
  <div class="sidebar-role"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $role))); ?></div>

  <!-- Navigation Menu -->
  <nav class="sidebar-nav">

    <!-- Overview -->
    <div class="sidebar-section">
      <a href="<?= $index_path ?>" class="sidebar-link <?php echo lg_active('index.php', $current); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <rect x="3" y="3" width="7" height="9" rx="1"/>
          <rect x="14" y="3" width="7" height="5" rx="1"/>
          <rect x="14" y="12" width="7" height="9" rx="1"/>
          <rect x="3" y="16" width="7" height="5" rx="1"/>
        </svg>
        <span>Overview</span>
      </a>
    </div>

    <?php if ($role === 'admin') { ?>

    <!-- Purchases -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $purchaseOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M7 18H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2"/>
              <path d="M16 8h5v11a1 1 0 0 1-1 1H16z"/>
              <path d="M16 12h5"/>
            </svg>
            <span>Purchases</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>

        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>purchases/purchase_entry.php"
             class="sidebar-link <?php echo lg_active('purchase_entry.php', $current); ?>">
            Purchase Entry
          </a>
          <a href="<?= $view_path ?>purchases/purchase_approvals.php"
             class="sidebar-link <?php echo lg_active('purchase_approvals.php', $current); ?>">
            Purchase Approvals
          </a>
        </div>
      </div>
    </div>

    <!-- Stock -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $stockOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M3 7L12 3l9 4-9 4-9-4z"/>
              <path d="M3 12l9 4 9-4"/>
              <path d="M3 17l9 4 9-4"/>
            </svg>
            <span>Stock</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>inventory/warehouse_locations.php"
             class="sidebar-link <?php echo lg_active('warehouse_locations.php', $current); ?>">
            Warehouse Locations
          </a>
          <a href="<?= $view_path ?>inventory/stock_list.php"
             class="sidebar-link <?php echo lg_active('stock_list.php', $current); ?>">
            Stock List
          </a>
          <a href="<?= $view_path ?>inventory/cut_pieces.php"
             class="sidebar-link <?php echo lg_active('cut_pieces.php', $current); ?>">
            Cut-Pieces Yard
          </a>
        </div>
      </div>
    </div>

    <!-- Products -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $productOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <rect x="3" y="4" width="18" height="16" rx="2"/>
              <path d="M8 9h8"/>
              <path d="M8 14h5"/>
            </svg>
            <span>Products</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>

        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>products/add_product.php"
             class="sidebar-link <?php echo lg_active('add_product.php', $current); ?>">
            Category &amp; Add Product
          </a>
          <a href="<?= $view_path ?>products/price_list.php"
             class="sidebar-link <?php echo lg_active('price_list.php', $current); ?>">
            Price List
          </a>
          <a href="<?= $view_path ?>products/productlist.php"
             class="sidebar-link <?php echo lg_active('productlist.php', $current); ?>">
            Edit Product List
          </a>
        </div>
      </div>
    </div>
    <!--Quotations-->
     <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $quoteOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <rect x="3" y="4" width="18" height="16" rx="2"/>
              <path d="M8 9h8"/>
              <path d="M8 14h5"/>
            </svg>
            <span>Quotation</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>quotations/create_quotation.php"
             class="sidebar-link <?php echo lg_active('create_quotation.php', $current); ?>">
            Add Quotation
          </a>
          <a href="<?= $view_path ?>quotations/quotation_list.php"
             class="sidebar-link <?php echo lg_active('quotation_list.php', $current); ?>">
            Quotation List
          </a>
          <a href="<?= $view_path ?>followups/followup_list.php"
             class="sidebar-link <?php echo lg_active('followup_list.php', $current); ?>">
            Follow-Ups (CRM)
          </a>
        </div>
      </div>
    </div>
    <!-- Invoices / Sales -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $invoiceOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="16" y1="13" x2="8" y2="13"/>
              <line x1="16" y1="17" x2="8" y2="17"/>
              <polyline points="10 9 9 9 8 9"/>
            </svg>
            <span>Invoices</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>invoices/create_invoice.php"
             class="sidebar-link <?php echo lg_active('create_invoice.php', $current); ?>">
            Create Invoice
          </a>
          <a href="<?= $view_path ?>invoices/invoice_list.php"
             class="sidebar-link <?php echo lg_active('invoice_list.php', $current); ?>">
            Invoice List
          </a>
          <a href="<?= $view_path ?>invoices/invoice_return.php"
             class="sidebar-link <?php echo lg_active('invoice_return.php', $current); ?>">
            Invoice Returns
          </a>
        </div>
      </div>
    </div>
    <!-- Customers & Ledger (Admin) -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $customerOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
              <circle cx="9" cy="7" r="4"/>
            </svg>
            <span>Customers</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>customers/add_customer.php"
             class="sidebar-link <?php echo lg_active('add_customer.php', $current); ?>">
            Add Customer
          </a>
          <a href="<?= $view_path ?>customers/customer_list.php"
             class="sidebar-link <?php echo lg_active('customer_list.php', $current); ?>">
            Customer List
          </a>
        </div>
      </div>
    </div>

    <!-- People -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $peopleOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <circle cx="9" cy="8" r="3"/>
              <circle cx="17" cy="10" r="2"/>
              <path d="M3 20c0-3 2.5-5 6-5s6 2 6 5"/>
              <path d="M15 20c.3-1.8 1.7-3.2 4-3.8"/>
            </svg>
            <span>People</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>

        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>users/adduser.php"
             class="sidebar-link <?php echo lg_active('adduser.php', $current); ?>">
            Add User
          </a>
          <a href="<?= $view_path ?>users/userlists.php"
             class="sidebar-link <?php echo lg_active('userlists.php', $current); ?>">
            User List
          </a>
          <a href="<?= $view_path ?>users/activity_logs.php"
             class="sidebar-link <?php echo lg_active('activity_logs.php', $current); ?>">
            Activity Logs
          </a>
        </div>
      </div>
    </div>

    <!-- Admin Approval Center -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $approvalOpen ? 'open' : ''; ?>">
        <a href="<?= $view_path ?>approvals/approval_center.php"
           class="sidebar-menu-btn sidebar-single-link <?php echo lg_active('approval_center.php', $current); ?>"
           style="text-decoration:none;">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M9 12l2 2 4-4"/>
              <path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/>
            </svg>
            <span>Approval Center</span>
          </div>
        </a>
      </div>
    </div>

    <?php } ?>

    <!-- Manager Role Menu -->
    <?php if (strtolower($role) === 'manager') { ?>

    <!-- Purchases -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $purchaseOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M7 18H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2"/>
              <path d="M16 8h5v11a1 1 0 0 1-1 1H16z"/>
              <path d="M16 12h5"/>
            </svg>
            <span>Purchases</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>purchases/purchase_entry.php"
             class="sidebar-link <?php echo lg_active('purchase_entry.php', $current); ?>">
            Purchase Entry
          </a>
        </div>
      </div>
    </div>

    <!-- Stock -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $stockOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M3 7L12 3l9 4-9 4-9-4z"/>
              <path d="M3 12l9 4 9-4"/>
              <path d="M3 17l9 4 9-4"/>
            </svg>
            <span>Stock</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>inventory/warehouse_locations.php"
             class="sidebar-link <?php echo lg_active('warehouse_locations.php', $current); ?>">
            Warehouse Locations
          </a>
          <a href="<?= $view_path ?>inventory/stock_list.php"
             class="sidebar-link <?php echo lg_active('stock_list.php', $current); ?>">
            Stock List
          </a>
          <a href="<?= $view_path ?>inventory/cut_pieces.php"
             class="sidebar-link <?php echo lg_active('cut_pieces.php', $current); ?>">
            Cut-Pieces Yard
          </a>
        </div>
      </div>
    </div>

    <!-- Products (Manager: Category & Add Product + Price List only, no Edit Product List) -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $productOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <rect x="3" y="4" width="18" height="16" rx="2"/>
              <path d="M8 9h8"/>
              <path d="M8 14h5"/>
            </svg>
            <span>Products</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>products/add_product.php"
             class="sidebar-link <?php echo lg_active('add_product.php', $current); ?>">
            Category &amp; Add Product
          </a>
          <a href="<?= $view_path ?>products/price_list.php"
             class="sidebar-link <?php echo lg_active('price_list.php', $current); ?>">
            Price List
          </a>
        </div>
      </div>
    </div>

    <!-- Quotation -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $quoteOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <rect x="3" y="4" width="18" height="16" rx="2"/>
              <path d="M8 9h8"/>
              <path d="M8 14h5"/>
            </svg>
            <span>Quotation</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>quotations/create_quotation.php"
             class="sidebar-link <?php echo lg_active('create_quotation.php', $current); ?>">
            Add Quotation
          </a>
          <a href="<?= $view_path ?>quotations/quotation_list.php"
             class="sidebar-link <?php echo lg_active('quotation_list.php', $current); ?>">
            Quotation List
          </a>
          <a href="<?= $view_path ?>followups/followup_list.php"
             class="sidebar-link <?php echo lg_active('followup_list.php', $current); ?>">
            Follow-Ups (CRM)
          </a>
        </div>
      </div>
    </div>

    <!-- Invoices -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $invoiceOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="16" y1="13" x2="8" y2="13"/>
              <line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
            <span>Invoices</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>invoices/create_invoice.php"
             class="sidebar-link <?php echo lg_active('create_invoice.php', $current); ?>">
            Create Invoice
          </a>
          <a href="<?= $view_path ?>invoices/invoice_list.php"
             class="sidebar-link <?php echo lg_active('invoice_list.php', $current); ?>">
            Invoice List
          </a>
          <a href="<?= $view_path ?>invoices/invoice_return.php"
             class="sidebar-link <?php echo lg_active('invoice_return.php', $current); ?>">
            Invoice Returns
          </a>
        </div>
      </div>
    </div>

    <?php } ?>

    <!-- Sales Role Menu -->
    <?php if ($role === 'sales') { ?>

    <!-- Products (Price List only for Sales) -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $productOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <rect x="3" y="4" width="18" height="16" rx="2"/>
              <path d="M8 9h8"/>
              <path d="M8 14h5"/>
            </svg>
            <span>Products</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>products/price_list.php"
             class="sidebar-link <?php echo lg_active('price_list.php', $current); ?>">
            Price List
          </a>
        </div>
      </div>
    </div>

    <!-- Quotation -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $quoteOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <rect x="3" y="4" width="18" height="16" rx="2"/>
              <path d="M8 9h8"/>
              <path d="M8 14h5"/>
            </svg>
            <span>Quotation</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>quotations/create_quotation.php"
             class="sidebar-link <?php echo lg_active('create_quotation.php', $current); ?>">
            Add Quotation
          </a>
          <a href="<?= $view_path ?>quotations/quotation_list.php"
             class="sidebar-link <?php echo lg_active('quotation_list.php', $current); ?>">
            Quotation List
          </a>
          <a href="<?= $view_path ?>followups/followup_list.php"
             class="sidebar-link <?php echo lg_active('followup_list.php', $current); ?>">
            Follow-Ups (CRM)
          </a>
        </div>
      </div>
    </div>

    <!-- Sales Invoices for Sales Role -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $invoiceOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="16" y1="13" x2="8" y2="13"/>
              <line x1="16" y1="17" x2="8" y2="17"/>
              <polyline points="10 9 9 9 8 9"/>
            </svg>
            <span>Invoices</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>invoices/create_invoice.php"
             class="sidebar-link <?php echo lg_active('create_invoice.php', $current); ?>">
            Create Invoice
          </a>
          <a href="<?= $view_path ?>invoices/invoice_list.php"
             class="sidebar-link <?php echo lg_active('invoice_list.php', $current); ?>">
            Invoice List
          </a>
          <a href="<?= $view_path ?>invoices/invoice_return.php"
             class="sidebar-link <?php echo lg_active('invoice_return.php', $current); ?>">
            Invoice Returns
          </a>
        </div>
      </div>
    </div>

    <!-- Customers & Ledger (Sales) -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $customerOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
              <circle cx="9" cy="7" r="4"/>
            </svg>
            <span>Customers</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>customers/add_customer.php"
             class="sidebar-link <?php echo lg_active('add_customer.php', $current); ?>">
            Add Customer
          </a>
          <a href="<?= $view_path ?>customers/customer_list.php"
             class="sidebar-link <?php echo lg_active('customer_list.php', $current); ?>">
            Customer List
          </a>
        </div>
      </div>
    </div>

    <?php } ?>

    <!-- Inventory Manager Menu -->
    <?php if (in_array(strtolower($role), ['inventory_manager', 'inventory'], true)) { ?>

    <!-- Purchases -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $purchaseOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M7 18H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2"/>
              <path d="M16 8h5v11a1 1 0 0 1-1 1H16z"/>
              <path d="M16 12h5"/>
            </svg>
            <span>Purchases</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>

        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>purchases/purchase_entry.php"
             class="sidebar-link <?php echo lg_active('purchase_entry.php', $current); ?>">
            Purchase Entry
          </a>
        </div>
      </div>
    </div>

    <!-- Stock -->
    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $stockOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M3 7L12 3l9 4-9 4-9-4z"/>
              <path d="M3 12l9 4 9-4"/>
              <path d="M3 17l9 4 9-4"/>
            </svg>
            <span>Stock</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>inventory/warehouse_locations.php"
             class="sidebar-link <?php echo lg_active('warehouse_locations.php', $current); ?>">
            Warehouse Locations
          </a>
          <a href="<?= $view_path ?>inventory/stock_list.php"
             class="sidebar-link <?php echo lg_active('stock_list.php', $current); ?>">
            Stock List
          </a>
          <a href="<?= $view_path ?>inventory/cut_pieces.php"
             class="sidebar-link <?php echo lg_active('cut_pieces.php', $current); ?>">
            Cut-Pieces Yard
          </a>
        </div>
      </div>
    </div>

    <?php } ?>

    <!-- Purchase Manager Menu -->
    <?php if ($role === 'purchase_manager') { ?>

    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $purchaseOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M7 18H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2"/>
              <path d="M16 8h5v11a1 1 0 0 1-1 1H16z"/>
              <path d="M16 12h5"/>
            </svg>
            <span>Purchase Invoices</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>inventory/addinventory.php"
             class="sidebar-link <?php echo lg_active('addinventory.php', $current); ?>">
            Add Invoice
          </a>
          <a href="<?= $view_path ?>inventory/inventory.php"
             class="sidebar-link <?php echo lg_active('inventory.php', $current); ?>">
            All Invoices
          </a>
        </div>
      </div>
    </div>

    <?php } ?>

    <!-- Finance Menu -->
    <?php if ($role === 'finance') { ?>

    <div class="sidebar-section">
      <div class="sidebar-menu <?php echo $invoiceOpen ? 'open' : ''; ?>">
        <button type="button" class="sidebar-menu-btn">
          <div class="sidebar-menu-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M7 18H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2"/>
              <path d="M16 8h5v11a1 1 0 0 1-1 1H16z"/>
              <path d="M16 12h5"/>
            </svg>
            <span>Invoice</span>
          </div>
          <span class="sidebar-arrow">&#9656;</span>
        </button>
        <div class="sidebar-submenu">
          <a href="<?= $view_path ?>inventory/invoiceapproved.php"
             class="sidebar-link <?php echo lg_active('invoiceapproved.php', $current); ?>">
            Approved Invoices
          </a>
          <a href="<?= $view_path ?>inventory/invoicereport.php"
             class="sidebar-link <?php echo lg_active('invoicereport.php', $current); ?>">
            Invoice Report
          </a>
        </div>
      </div>
    </div>

    <?php } ?>

  </nav>

  <!-- Footer / Logout -->
  <div class="sidebar-footer">
    <a href="<?= $logout_path ?>" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
        <path d="M10 17l5-5-5-5"/>
        <path d="M15 12H3"/>
      </svg>
      <span>Log out</span>
    </a>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const menus = document.querySelectorAll(".sidebar-menu");

  menus.forEach(menu => {
    const btn = menu.querySelector(".sidebar-menu-btn");
    if (!btn) return;

    btn.addEventListener("click", function () {
      menus.forEach(item => {
        if (item !== menu) {
          item.classList.remove("open");
        }
      });

      menu.classList.toggle("open");
    });
  });

  // Mobile & Tablet Sidebar Drawer Toggle
  const sidebarEl = document.getElementById("sidebar") || document.querySelector(".sidebar");
  const mobileBtn = document.getElementById("mobile_btn");
  let backdrop = document.querySelector(".sidebar-backdrop");
  if (!backdrop) {
    backdrop = document.createElement("div");
    backdrop.className = "sidebar-backdrop";
    document.body.appendChild(backdrop);
  }

  function closeMobileSidebar() {
    if (sidebarEl) sidebarEl.classList.remove("mobile-open");
    backdrop.classList.remove("show");
  }

  if (mobileBtn && sidebarEl) {
    mobileBtn.addEventListener("click", function (e) {
      e.preventDefault();
      e.stopPropagation();
      const willOpen = !sidebarEl.classList.contains("mobile-open");
      sidebarEl.classList.toggle("mobile-open", willOpen);
      backdrop.classList.toggle("show", willOpen);
    });
  }

  backdrop.addEventListener("click", closeMobileSidebar);

  // Close drawer when clicking a navigation link on small screens
  if (sidebarEl) {
    sidebarEl.querySelectorAll("a.sidebar-link").forEach(link => {
      link.addEventListener("click", function () {
        if (window.innerWidth < 992) {
          closeMobileSidebar();
        }
      });
    });
  }
});
</script>