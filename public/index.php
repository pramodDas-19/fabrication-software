<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../src/config/db.php';

$role = strtolower($_SESSION['user']['role'] ?? 'admin');
$userId = (int)($_SESSION['user']['id'] ?? 0);
$isInventoryRole = in_array($role, ['inventory', 'inventory_manager'], true);
$isSalesRole = ($role === 'sales');
$isManagerRole = ($role === 'manager');

$mgrPendingPurchases = 0;
$mgrDeliveredInvoices = 0;
$mgrPendingDelInvoices = 0;
$mgrWarehouseTotal = 0;
$mgrWarehouseUsed = 0;
$mgrMyApprovals = [];
if ($isManagerRole) {
    require_once __DIR__ . '/../src/config/approval_challan_helper.php';
    ensureApprovalAndChallanSchema($conn);
    $r1 = @$conn->query("SELECT COUNT(*) AS c FROM purchase_invoices WHERE LOWER(COALESCE(approval_status, 'pending')) = 'pending'");
    if ($r1) $mgrPendingPurchases = (int)($r1->fetch_assoc()['c'] ?? 0);
    $r2 = @$conn->query("SELECT SUM(CASE WHEN LOWER(COALESCE(delivery_status,'pending'))='delivered' THEN 1 ELSE 0 END) AS del, SUM(CASE WHEN LOWER(COALESCE(delivery_status,'pending'))!='delivered' THEN 1 ELSE 0 END) AS pend FROM sales_invoices WHERE status='active'");
    if ($r2 && $row2 = $r2->fetch_assoc()) {
        $mgrDeliveredInvoices = (int)($row2['del'] ?? 0);
        $mgrPendingDelInvoices = (int)($row2['pend'] ?? 0);
    }
    $r3 = @$conn->query("SELECT COUNT(*) AS tot, SUM(CASE WHEN COALESCE(used_units,0)>0 THEN 1 ELSE 0 END) AS used FROM warehouse_locations");
    if ($r3 && $row3 = $r3->fetch_assoc()) {
        $mgrWarehouseTotal = (int)($row3['tot'] ?? 0);
        $mgrWarehouseUsed = (int)($row3['used'] ?? 0);
    }
    $r4 = @$conn->query("SELECT request_number, request_type, module, status, created_at FROM approval_requests WHERE requested_by = $userId ORDER BY id DESC LIMIT 6");
    if ($r4) {
        while ($row4 = $r4->fetch_assoc()) $mgrMyApprovals[] = $row4;
    }
}

$salesQuoteWhere = $isSalesRole ? " WHERE created_by = $userId " : "";
$salesInvWhereAnd = $isSalesRole ? " AND created_by = $userId " : "";
$salesInvWhere = $isSalesRole ? " WHERE created_by = $userId " : "";

if ($isInventoryRole) {
    // Inventory Dashboard Metrics (Zero prices/rupees)
    $resPur = $conn->query("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN LOWER(approval_status) = 'pending' THEN 1 ELSE 0 END), 0) AS pending FROM purchase_invoices");
    $purData = $resPur ? $resPur->fetch_assoc() : ['total' => 0, 'pending' => 0];
    $invPurchaseCount = (int)($purData['total'] ?? 0);
    $invPendingApprovalCount = (int)($purData['pending'] ?? 0);

    $resGrids = $conn->query("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN COALESCE(used_units, 0) = 0 THEN 1 ELSE 0 END), 0) AS empty_grids FROM warehouse_grids");
    $gridData = $resGrids ? $resGrids->fetch_assoc() : ['total' => 0, 'empty_grids' => 0];
    $invTotalGrids = (int)($gridData['total'] ?? 0);
    $invEmptyGrids = (int)($gridData['empty_grids'] ?? 0);

    $resLow = $conn->query("SELECT COUNT(*) AS cnt FROM products WHERE COALESCE(quantity, 0) <= COALESCE(stock_threshold, 50)");
    $lowData = $resLow ? $resLow->fetch_assoc() : ['cnt' => 0];
    $invLowStockCount = (int)($lowData['cnt'] ?? 0);

    $invCutPiecesCount = 0;
    $resCut = @$conn->query("SELECT COUNT(*) AS cnt FROM cut_pieces WHERE LOWER(COALESCE(status, 'available')) = 'available'");
    if ($resCut) {
        $cutRow = $resCut->fetch_assoc();
        $invCutPiecesCount = (int)($cutRow['cnt'] ?? 0);
    }

    $recentPurchases = [];
    $resRecPur = $conn->query("
        SELECT id, COALESCE(NULLIF(invoice_number, ''), invoice_no, 'N/A') AS inv_num,
               COALESCE(NULLIF(supplier_name, ''), party_name, 'Unknown Supplier') AS supplier,
               invoice_date, approval_status, created_at
        FROM purchase_invoices
        ORDER BY id DESC
        LIMIT 8
    ");
    if ($resRecPur) {
        while ($rp = $resRecPur->fetch_assoc()) {
            $recentPurchases[] = $rp;
        }
    }
} else {
    // -------------------------------------------------------------
    // 1. Quotations Metric (Card 1: Quotation)
    // -------------------------------------------------------------
    $resQ = $conn->query("SELECT SUM(COALESCE(grand_total, total_amount, 0)) AS total, COUNT(*) AS count FROM quotations" . $salesQuoteWhere);
    $qData = $resQ ? $resQ->fetch_assoc() : ['total' => 0, 'count' => 0];
    $totalQuotationAmount = (float)($qData['total'] ?? 0);
    $totalQuotationCount = (int)($qData['count'] ?? 0);

    // -------------------------------------------------------------
    // 2. Pending Orders / Unsettled Invoices (Card 2: Pending order)
    // -------------------------------------------------------------
    $resPending = $conn->query("SELECT SUM(COALESCE(grand_total, total_amount, 0)) AS total, COUNT(*) AS count FROM sales_invoices WHERE (LOWER(payment_status) != 'paid' OR payment_status IS NULL)" . $salesInvWhereAnd);
    $pendingData = $resPending ? $resPending->fetch_assoc() : ['total' => 0, 'count' => 0];
    $totalPendingAmount = (float)($pendingData['total'] ?? 0);
    $totalPendingCount = (int)($pendingData['count'] ?? 0);

    // -------------------------------------------------------------
    // 3. Settled Payments (Card 3: Payment)
    // -------------------------------------------------------------
    $resPaid = $conn->query("SELECT SUM(COALESCE(grand_total, total_amount, 0)) AS total, COUNT(*) AS count FROM sales_invoices WHERE LOWER(payment_status) = 'paid'" . $salesInvWhereAnd);
    $paidData = $resPaid ? $resPaid->fetch_assoc() : ['total' => 0, 'count' => 0];
    $totalPaidAmount = (float)($paidData['total'] ?? 0);
    $totalPaidCount = (int)($paidData['count'] ?? 0);
}

// -------------------------------------------------------------
// 4. Products / Live Inventory Summary (Card 4)
// -------------------------------------------------------------
$resProducts = $conn->query("SELECT SUM(quantity) AS total_qty, COUNT(*) AS total_skus FROM products");
$prodData = $resProducts ? $resProducts->fetch_assoc() : ['total_qty' => 0, 'total_skus' => 0];
$totalStockItems = (int)($prodData['total_qty'] ?? 0);
$totalProductSkus = (int)($prodData['total_skus'] ?? 0);

// -------------------------------------------------------------
// 5. Category-Wise Stock Breakdown (All Categories & their Stock)
// -------------------------------------------------------------
$categoriesStock = [];
$resCatStock = $conn->query("
    SELECT c.category_id, c.category_name, COUNT(p.product_id) AS sku_count, COALESCE(SUM(p.quantity), 0) AS total_qty
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total_qty DESC
");
if ($resCatStock) {
    while ($cs = $resCatStock->fetch_assoc()) {
        $categoriesStock[] = $cs;
    }
}
$totalCategoriesCount = count($categoriesStock);

// -------------------------------------------------------------
// 6. Active Users & Sales/Admin Tables (Skipped for Inventory)
// -------------------------------------------------------------
$activeUsersList = [];
$activeUsersCount = 0;
$recentQuotations = [];
$recentInvoices = [];
$monthLabels = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
$monthlyQuotes = array_fill(1, 12, 0);
$monthlyInvoices = array_fill(1, 12, 0);
$conversionRate = 0;

if (!$isInventoryRole) {
    if (!$isSalesRole && !$isManagerRole) {
        $resUsers = $conn->query("SELECT id, name, email, role, user_code, status FROM users WHERE status = 'active' OR status = '1' OR status = 1 ORDER BY id ASC LIMIT 5");
        if ($resUsers) {
            while ($u = $resUsers->fetch_assoc()) {
                $activeUsersList[] = $u;
            }
        }
        $activeUsersCount = count($activeUsersList);
    }

    // 7. Recent Quotations (Last 5)
    $qAliasWhere = $isSalesRole ? " WHERE q.created_by = $userId " : "";
    $resRecentQ = $conn->query("SELECT q.id, q.quotation_number, COALESCE(q.grand_total, q.total_amount, 0) AS amount, q.status, q.created_at, c.name AS customer_name, c.company 
                                 FROM quotations q 
                                 LEFT JOIN customers c ON q.customer_id = c.id" . $qAliasWhere . "
                                 ORDER BY q.id DESC LIMIT 5");
    if ($resRecentQ) {
        while ($rq = $resRecentQ->fetch_assoc()) {
            $recentQuotations[] = $rq;
        }
    }

    // 8. Recent Invoices (Last 5)
    $iAliasWhere = $isSalesRole ? " WHERE i.created_by = $userId " : "";
    $resRecentInv = $conn->query("SELECT i.id, i.invoice_number, COALESCE(i.grand_total, i.total_amount, 0) AS amount, i.payment_status, i.delivery_status, i.created_at, c.name AS customer_name, c.company 
                                   FROM sales_invoices i 
                                   LEFT JOIN customers c ON i.customer_id = c.id" . $iAliasWhere . "
                                   ORDER BY i.id DESC LIMIT 5");
    if ($resRecentInv) {
        while ($ri = $resRecentInv->fetch_assoc()) {
            $recentInvoices[] = $ri;
        }
    }

    // 9. Monthly Conversion Chart (Quotations vs Converted Invoices)
    $isSqliteDash = (stripos(get_class($conn), 'sqlite') !== false);
    $monthExpr = $isSqliteDash ? "CAST(strftime('%m', created_at) AS INTEGER)" : "MONTH(created_at)";
    $resQMonth = $conn->query("SELECT $monthExpr AS m, COUNT(*) AS cnt FROM quotations" . $salesQuoteWhere . " GROUP BY $monthExpr");
    if ($resQMonth) {
        while ($row = $resQMonth->fetch_assoc()) {
            $m = (int)$row['m'];
            if ($m >= 1 && $m <= 12) {
                $monthlyQuotes[$m] = (int)$row['cnt'];
            }
        }
    }

    $resInvMonth = $conn->query("SELECT $monthExpr AS m, COUNT(*) AS cnt FROM sales_invoices" . $salesInvWhere . " GROUP BY $monthExpr");
    if ($resInvMonth) {
        while ($row = $resInvMonth->fetch_assoc()) {
            $m = (int)$row['m'];
            if ($m >= 1 && $m <= 12) {
                $monthlyInvoices[$m] = (int)$row['cnt'];
            }
        }
    }

    // Conversion Rate %
    $totalConvertedQuotes = 0;
    $resConv = $conn->query("SELECT COUNT(*) AS cnt FROM quotations WHERE LOWER(status) = 'converted'" . ($isSalesRole ? " AND created_by = $userId " : ""));
    if ($resConv) {
        $rowConv = $resConv->fetch_assoc();
        $totalConvertedQuotes = (int)($rowConv['cnt'] ?? 0);
    }
    $conversionRate = ($totalQuotationCount > 0) ? round(($totalConvertedQuotes / $totalQuotationCount) * 100) : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../src/views/partials/head.php'; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<style>
  :root {
    --app-primary: #1F4A8F;
    --app-primary-light: #3B5FB5;
    --app-primary-dark: #153264;
    --app-accent: #F97316;
    --app-accent-light: #FFEDD5;
    --app-accent-hover: #EA580C;
    
    --app-white: #FFFFFF;
    --app-bg: #F8FAFC;
    --app-surface: #FFFFFF;
    --app-border: #E2E8F0;
    --app-text-primary: #0F172A;
    --app-text-secondary: #64748B;
    --app-text-muted: #94A3B8;
    
    --app-success: #10B981;
    --app-success-bg: #DCFCE7;
    --app-warning: #F59E0B;
    --app-warning-bg: #FEF3C7;
    --app-info: #0284C7;
    --app-info-bg: #E0F2FE;
    
    --app-radius: 14px;
    --app-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);
    --app-shadow-md: 0 4px 6px -1px rgba(15, 23, 42, 0.07), 0 2px 4px -2px rgba(15, 23, 42, 0.05);
    --app-shadow-lg: 0 10px 25px -3px rgba(31, 74, 143, 0.12), 0 4px 6px -4px rgba(31, 74, 143, 0.07);
  }

  * { box-sizing: border-box; }

  body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background-color: var(--app-bg);
    color: var(--app-text-primary);
    margin: 0;
    padding: 0;
  }

  h1, h2, h3, h4, h5, h6 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    margin: 0;
    color: var(--app-text-primary);
  }

  .dashboard-container {
    max-width: 1440px;
    margin: 0 auto;
    padding: 28px 24px 60px;
  }

  /* Header */
  .dashboard-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
  }

  .dashboard-header-content h1 {
    font-size: 30px;
    font-weight: 700;
    color: var(--app-primary);
    letter-spacing: -0.02em;
    margin-bottom: 4px;
  }

  .dashboard-header-content p {
    font-size: 14px;
    color: var(--app-text-secondary);
    margin: 0;
  }

  .dashboard-eyebrow {
    font-family: 'IBM Plex Mono', monospace;
    font-size: 11px;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--app-accent);
    margin-bottom: 6px;
    font-weight: 700;
  }

  .dashboard-date-pill {
    background: #FFFFFF;
    border: 1px solid var(--app-border);
    color: var(--app-text-primary);
    font-size: 13px;
    font-weight: 600;
    padding: 10px 18px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    box-shadow: var(--app-shadow);
  }

  .dashboard-date-pill .status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--app-success);
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
  }

  /* ===== 4 CLICKABLE PIPELINE CARDS (NUMBER AS HERO) ===== */
  .pipeline-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 24px;
  }

  @media (max-width: 1180px) {
    .pipeline-grid { grid-template-columns: repeat(2, 1fr); }
  }

  @media (max-width: 640px) {
    .pipeline-grid { grid-template-columns: 1fr; }
  }

  .pipeline-card {
    display: block;
    text-decoration: none;
    color: inherit;
    background: var(--app-surface);
    border: 1px solid var(--app-border);
    border-radius: var(--app-radius);
    padding: 20px 22px;
    box-shadow: var(--app-shadow);
    position: relative;
    overflow: hidden;
    transition: all 0.25s ease;
    cursor: pointer;
  }

  .pipeline-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--app-shadow-lg);
    border-color: var(--app-primary-light);
  }

  .pipeline-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: var(--card-accent, var(--app-primary));
  }

  .card-quote   { --card-accent: #F97316; }
  .card-pending { --card-accent: #EF4444; }
  .card-payment { --card-accent: #10B981; }
  .card-stock   { --card-accent: #1F4A8F; }

  .pipeline-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }

  .pipeline-badge-group {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .pipeline-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .pipeline-icon svg {
    width: 20px;
    height: 20px;
  }

  .card-quote .pipeline-icon   { background: #FFF7ED; color: #EA580C; }
  .card-pending .pipeline-icon { background: #FEF2F2; color: #DC2626; }
  .card-payment .pipeline-icon { background: #ECFDF5; color: #059669; }
  .card-stock .pipeline-icon   { background: #EFF6FF; color: #1D4ED8; }

  .pipeline-title {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--app-text-secondary);
  }

  .pipeline-action-arrow {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #F1F5F9;
    color: #64748B;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
    transition: all 0.2s ease;
  }

  .pipeline-card:hover .pipeline-action-arrow {
    background: var(--app-primary);
    color: white;
    transform: translate(2px, -2px);
  }

  /* HERO NUMBER */
  .pipeline-hero-number {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 34px;
    font-weight: 800;
    color: var(--app-text-primary);
    line-height: 1.1;
    margin-bottom: 6px;
    letter-spacing: -0.02em;
    display: flex;
    align-items: baseline;
    gap: 8px;
  }

  .pipeline-hero-unit {
    font-size: 15px;
    font-weight: 600;
    color: var(--app-text-secondary);
  }

  .pipeline-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    color: var(--app-text-secondary);
    font-weight: 500;
    padding-top: 10px;
    border-top: 1px dashed var(--app-border);
  }

  .pipeline-amount-value {
    font-weight: 700;
    color: var(--app-text-primary);
    font-family: 'IBM Plex Mono', monospace;
  }

  /* ===== DEDICATED CATEGORY STOCK BREAKDOWN SECTION ===== */
  .category-section {
    background: var(--app-surface);
    border: 1px solid var(--app-border);
    border-radius: var(--app-radius);
    padding: 22px;
    margin-bottom: 24px;
    box-shadow: var(--app-shadow);
  }

  .category-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
    flex-wrap: wrap;
    gap: 12px;
  }

  .category-section-header h2 {
    font-size: 18px;
    font-weight: 700;
    color: var(--app-primary);
    margin: 0 0 2px 0;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .category-section-header p {
    font-size: 13px;
    color: var(--app-text-secondary);
    margin: 0;
  }

  .category-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
  }

  @media (max-width: 1200px) {
    .category-grid { grid-template-columns: repeat(3, 1fr); }
  }

  @media (max-width: 860px) {
    .category-grid { grid-template-columns: repeat(2, 1fr); }
  }

  @media (max-width: 540px) {
    .category-grid { grid-template-columns: 1fr; }
  }

  .category-stock-card {
    background: #F8FAFC;
    border: 1px solid var(--app-border);
    border-radius: 10px;
    padding: 14px 16px;
    display: block;
    text-decoration: none;
    color: inherit;
    transition: all 0.2s ease;
    position: relative;
    overflow: hidden;
  }

  .category-stock-card:hover {
    background: #FFFFFF;
    border-color: var(--app-primary);
    box-shadow: var(--app-shadow-md);
    transform: translateY(-2px);
  }

  .cat-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 8px;
  }

  .cat-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--app-text-primary);
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  .cat-sku-badge {
    font-size: 11px;
    font-weight: 600;
    background: #E2E8F0;
    color: #475569;
    padding: 2px 7px;
    border-radius: 6px;
    white-space: nowrap;
    flex-shrink: 0;
  }

  .cat-stock-value {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 20px;
    font-weight: 800;
    color: var(--app-primary);
    display: flex;
    align-items: baseline;
    gap: 4px;
    margin-bottom: 8px;
  }

  .cat-stock-unit {
    font-size: 12px;
    font-weight: 600;
    color: var(--app-text-secondary);
  }

  .cat-progress-bg {
    width: 100%;
    height: 5px;
    background: #E2E8F0;
    border-radius: 999px;
    overflow: hidden;
  }

  .cat-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--app-primary) 0%, var(--app-accent) 100%);
    border-radius: 999px;
  }

  /* ===== MIDDLE SECTION (CHART & TEAM) ===== */
  .middle-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
  }

  @media (max-width: 1024px) {
    .middle-grid { grid-template-columns: 1fr; }
  }

  .dashboard-card {
    background: var(--app-surface);
    border: 1px solid var(--app-border);
    border-radius: var(--app-radius);
    box-shadow: var(--app-shadow);
    overflow: hidden;
  }

  .card-header-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 22px;
    border-bottom: 1px solid var(--app-border);
    gap: 12px;
    flex-wrap: wrap;
  }

  .card-header-bar h2 {
    font-size: 17px;
    font-weight: 700;
    color: var(--app-primary);
    margin: 0;
  }

  .card-header-bar p {
    font-size: 12px;
    color: var(--app-text-secondary);
    margin: 2px 0 0;
  }

  .conversion-pill {
    background: linear-gradient(135deg, #FFF7ED 0%, #FEF3C7 100%);
    border: 1px solid #FDE68A;
    color: #B45309;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 12px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  /* User List Widget */
  .team-list {
    padding: 12px 18px;
  }

  .team-member-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #F1F5F9;
  }

  .team-member-item:last-child {
    border-bottom: none;
  }

  .member-left {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .member-avatar {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--app-primary) 0%, var(--app-primary-light) 100%);
    color: white;
    font-weight: 700;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 4px rgba(31, 74, 143, 0.15);
  }

  .member-info h4 {
    font-size: 13px;
    font-weight: 600;
    margin: 0 0 2px;
    color: var(--app-text-primary);
  }

  .member-info span {
    font-size: 11px;
    color: var(--app-text-muted);
  }

  .member-role-badge {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    padding: 3px 8px;
    border-radius: 6px;
    background: #F1F5F9;
    color: #475569;
  }

  .member-role-badge.admin {
    background: #E0E7FF;
    color: #3730A3;
  }

  .team-footer-link {
    display: block;
    padding: 12px 18px;
    text-align: center;
    font-size: 12px;
    font-weight: 600;
    color: var(--app-primary);
    text-decoration: none;
    border-top: 1px solid var(--app-border);
    background: #FAFAFC;
    transition: background 0.2s ease;
  }

  .team-footer-link:hover {
    background: #F1F5F9;
    color: var(--app-accent);
  }

  /* ===== BOTTOM SECTION (RECENT TABLES) ===== */
  .tables-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }

  @media (max-width: 1024px) {
    .tables-grid { grid-template-columns: 1fr; }
  }

  .custom-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
  }

  .custom-table th {
    background: #F8FAFC;
    color: #64748B;
    font-weight: 600;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 12px 18px;
    text-align: left;
    border-bottom: 1px solid var(--app-border);
  }

  .custom-table td {
    padding: 13px 18px;
    border-bottom: 1px solid #F1F5F9;
    color: var(--app-text-primary);
    vertical-align: middle;
  }

  .custom-table tr:hover td {
    background: #F8FAFC;
  }

  .doc-num {
    font-family: 'IBM Plex Mono', monospace;
    font-weight: 600;
    color: var(--app-primary);
    font-size: 12px;
  }

  .customer-cell {
    font-weight: 600;
    color: var(--app-text-primary);
  }
  .customer-subtext {
    font-size: 11px;
    color: var(--app-text-muted);
    font-weight: 400;
  }

  .badge-status {
    display: inline-block;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 6px;
    text-transform: capitalize;
  }

  .badge-converted, .badge-paid, .badge-delivered {
    background: #DCFCE7;
    color: #15803D;
  }
  .badge-final, .badge-active {
    background: #DBEAFE;
    color: #1E40AF;
  }
  .badge-draft, .badge-pending, .badge-unpaid {
    background: #FEF3C7;
    color: #B45309;
  }

  .btn-view-link {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    background: #F1F5F9;
    color: var(--app-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.2s ease;
  }

  .btn-view-link:hover {
    background: var(--app-primary);
    color: white;
  }

  .header-action-btn {
    font-size: 12px;
    font-weight: 600;
    color: var(--app-primary);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: color 0.2s ease;
  }

  .header-action-btn:hover {
    color: var(--app-accent);
  }
</style>
</head>
<body>
<div id="global-loader">
  <div class="whirly-loader"></div>
</div>

<div class="main-wrapper">
  <?php include __DIR__ . '/../src/views/partials/header.php'; ?>
  <?php include __DIR__ . '/../src/views/partials/sidebar.php'; ?>

  <div class="page-wrapper">
    <div class="dashboard-container">

      <!-- Page Header -->
      <div class="dashboard-header">
        <div class="dashboard-header-content">
          <p class="dashboard-eyebrow"><?= $isInventoryRole ? 'Inventory Overview' : ($isManagerRole ? 'Manager Operations' : ($isSalesRole ? 'My Sales Overview' : 'Overview Dashboard')) ?></p>
          <h1><?= $isInventoryRole ? 'Inventory & Warehouse Command Center' : ($isManagerRole ? 'Manager Operational Dashboard' : ($isSalesRole ? 'Sales Performance & Pipeline' : 'Sales & Inventory Command Center')) ?></h1>
          <p><?= $isInventoryRole ? 'Real-time physical stock, warehouse grids, purchase entries, and cut-pieces yard.' : ($isManagerRole ? 'Operational overview across inventory, purchases, quotations, invoices, delivery progress, and your approval requests.' : ($isSalesRole ? 'Your personal quotation pipeline, pending orders, settlements, and live warehouse stock.' : 'Real-time operational counts: Quotations, Pending Orders, Settlements, and Category-Wise Stock.')) ?></p>
        </div>
        <div class="dashboard-date-pill">
          <span class="status-dot"></span>
          <span id="current-date"></span>
        </div>
      </div>

      <?php if ($isInventoryRole): ?>
      <!-- 4 Clickable Inventory Pipeline Cards (Zero Prices) -->
      <div class="pipeline-grid">
        <a href="../src/views/purchases/purchase_entry.php" class="pipeline-card card-quote" title="Click to add or view purchase entries">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M7 18H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2"></path>
                  <path d="M16 8h5v11a1 1 0 0 1-1 1H16z"></path>
                </svg>
              </div>
              <span class="pipeline-title">Purchase Entries</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $invPurchaseCount ?>">0</span>
            <span class="pipeline-hero-unit">Entries</span>
          </div>
          <div class="pipeline-footer">
            <span>Pending Approval</span>
            <span class="pipeline-amount-value"><?= $invPendingApprovalCount ?> Waiting</span>
          </div>
        </a>

        <a href="../src/views/inventory/warehouse_locations.php" class="pipeline-card card-paid" title="Click to view warehouse grid map">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="3" width="7" height="7"></rect>
                  <rect x="14" y="3" width="7" height="7"></rect>
                  <rect x="14" y="14" width="7" height="7"></rect>
                  <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
              </div>
              <span class="pipeline-title">Warehouse Grids</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $invTotalGrids ?>">0</span>
            <span class="pipeline-hero-unit">Grids</span>
          </div>
          <div class="pipeline-footer">
            <span>Empty Grids Ready</span>
            <span class="pipeline-amount-value"><?= $invEmptyGrids ?> Available</span>
          </div>
        </a>

        <a href="../src/views/inventory/stock_list.php" class="pipeline-card card-pending" title="Click to inspect low stock items">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                  <line x1="12" y1="9" x2="12" y2="13"></line>
                  <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
              </div>
              <span class="pipeline-title">Low Stock Alerts</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $invLowStockCount ?>">0</span>
            <span class="pipeline-hero-unit">SKUs</span>
          </div>
          <div class="pipeline-footer">
            <span>At or below Threshold</span>
            <span class="pipeline-amount-value">Check Stock List</span>
          </div>
        </a>

        <a href="../src/views/inventory/cut_pieces.php" class="pipeline-card card-stock" title="Click to view cut-pieces yard">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="6" cy="6" r="3"></circle>
                  <circle cx="6" cy="18" r="3"></circle>
                  <line x1="20" y1="4" x2="8.12" y2="15.88"></line>
                  <line x1="14.47" y1="14.48" x2="20" y2="20"></line>
                </svg>
              </div>
              <span class="pipeline-title">Cut-Pieces Yard</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $invCutPiecesCount ?>">0</span>
            <span class="pipeline-hero-unit">Pieces</span>
          </div>
          <div class="pipeline-footer">
            <span>Total Physical Stock</span>
            <span class="pipeline-amount-value"><?= number_format($totalStockItems) ?> Units (<?= $totalProductSkus ?> SKUs)</span>
          </div>
        </a>
      </div>
      <?php else: ?>
      <!-- 4 Clickable Pipeline Cards (Operational Number as Hero) -->
      <div class="pipeline-grid">
        
        <!-- Card 1: Quotation -->
        <a href="../src/views/quotations/quotation_list.php" class="pipeline-card card-quote" title="Click to view all quotations">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
              </div>
              <span class="pipeline-title">Quotation</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $totalQuotationCount ?>">0</span>
            <span class="pipeline-hero-unit">Quotes Active</span>
          </div>
          <div class="pipeline-footer">
            <span>Total Value</span>
            <span class="pipeline-amount-value">₹ <?= number_format($totalQuotationAmount, 2) ?></span>
          </div>
        </a>

        <!-- Card 2: Pending order -->
        <a href="../src/views/invoices/invoice_list.php" class="pipeline-card card-pending" title="Click to view unsettled invoices">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
              </div>
              <span class="pipeline-title">Pending order</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $totalPendingCount ?>">0</span>
            <span class="pipeline-hero-unit">Unsettled Orders</span>
          </div>
          <div class="pipeline-footer">
            <span>Pending Value</span>
            <span class="pipeline-amount-value">₹ <?= number_format($totalPendingAmount, 2) ?></span>
          </div>
        </a>

        <!-- Card 3: Payment -->
        <a href="../src/views/invoices/invoice_list.php" class="pipeline-card card-payment" title="Click to view settled invoices">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                  <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
              </div>
              <span class="pipeline-title">Payment</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $totalPaidCount ?>">0</span>
            <span class="pipeline-hero-unit">Settled Invoices</span>
          </div>
          <div class="pipeline-footer">
            <span>Collected Value</span>
            <span class="pipeline-amount-value">₹ <?= number_format($totalPaidAmount, 2) ?></span>
          </div>
        </a>

        <!-- Card 4: Price list & inventory -->
        <a href="../src/views/inventory/stock_list.php" class="pipeline-card card-stock" title="Click to view stock list & prices">
          <div class="pipeline-header">
            <div class="pipeline-badge-group">
              <div class="pipeline-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                  <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                </svg>
              </div>
              <span class="pipeline-title">Price list & inventory</span>
            </div>
            <div class="pipeline-action-arrow">↗</div>
          </div>
          <div class="pipeline-hero-number">
            <span class="counter-int" data-value="<?= $totalCategoriesCount ?>">0</span>
            <span class="pipeline-hero-unit">Categories</span>
          </div>
          <div class="pipeline-footer">
            <span>Total Physical Stock</span>
            <span class="pipeline-amount-value"><?= number_format($totalStockItems) ?> Units (<?= $totalProductSkus ?> SKUs)</span>
          </div>
        </a>

      </div>
      <?php endif; ?>

      <!-- DEDICATED SECTION: CATEGORY-WISE INVENTORY STOCK -->
      <div class="category-section">
        <div class="category-section-header">
          <div>
            <h2>
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                <line x1="12" y1="22.08" x2="12" y2="12"></line>
              </svg>
              Warehouse Inventory by Category
            </h2>
            <p>Live physical stock counts across all <?= $totalCategoriesCount ?> material categories (<?= number_format($totalStockItems) ?> total available units)</p>
          </div>
          <a href="../src/views/inventory/stock_list.php" class="header-action-btn">
            <?= $isInventoryRole ? 'View Full Stock List →' : 'View Full Stock List & Pricing →' ?>
          </a>
        </div>

        <div class="category-grid">
          <?php 
            $maxCategoryStock = !empty($categoriesStock) ? (int)$categoriesStock[0]['total_qty'] : 1;
            if ($maxCategoryStock <= 0) $maxCategoryStock = 1;
          ?>
          <?php foreach ($categoriesStock as $cat): ?>
            <?php 
              $percent = round(($cat['total_qty'] / $maxCategoryStock) * 100);
            ?>
            <a href="../src/views/inventory/stock_list.php" class="category-stock-card" title="Click to filter stock for <?= htmlspecialchars($cat['category_name']) ?>">
              <div class="cat-card-top">
                <span class="cat-name"><?= htmlspecialchars($cat['category_name']) ?></span>
                <span class="cat-sku-badge"><?= $cat['sku_count'] ?> SKUs</span>
              </div>
              <div class="cat-stock-value">
                <span><?= number_format($cat['total_qty']) ?></span>
                <span class="cat-stock-unit">Units</span>
              </div>
              <div class="cat-progress-bg">
                <div class="cat-progress-fill" style="width: <?= max(8, $percent) ?>%;"></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($isInventoryRole): ?>
      <!-- Recent Purchase Entries (Zero Prices) -->
      <div class="dashboard-card" style="margin-bottom: 24px;">
        <div class="card-header-bar">
          <div>
            <h2>Recent Purchase Entries</h2>
            <p>Latest incoming stock shipments &amp; approval status</p>
          </div>
          <a href="../src/views/purchases/purchase_entry.php" class="header-action-btn">+ New Purchase Entry →</a>
        </div>
        <div style="overflow-x: auto;">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Invoice #</th>
                <th>Supplier</th>
                <th>Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($recentPurchases)): ?>
                <?php foreach ($recentPurchases as $rp): ?>
                  <?php
                    $apStatus = strtolower($rp['approval_status'] ?: 'approved');
                    $apClass = ($apStatus === 'approved') ? 'badge-converted' : (($apStatus === 'rejected') ? 'badge-unpaid' : 'badge-pending');
                  ?>
                  <tr>
                    <td class="doc-num"><?= htmlspecialchars($rp['inv_num']) ?></td>
                    <td><div class="customer-cell"><?= htmlspecialchars($rp['supplier']) ?></div></td>
                    <td><?= htmlspecialchars($rp['invoice_date'] ?: ($rp['created_at'] ? date('Y-m-d', strtotime($rp['created_at'])) : '—')) ?></td>
                    <td><span class="badge-status <?= $apClass ?>"><?= htmlspecialchars(ucfirst($apStatus)) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="4" style="text-align: center; color: var(--app-text-muted); padding: 24px;">No purchase entries recorded yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php else: ?>
      <!-- Middle Section: Conversion Analytics & Active Team -->
      <div class="middle-grid" <?= $isSalesRole ? 'style="grid-template-columns: 1fr;"' : '' ?>>
        
        <!-- Quotation to Invoice Conversion Chart -->
        <div class="dashboard-card">
          <div class="card-header-bar">
            <div>
              <h2>Quotation to Invoice Conversion</h2>
              <p>Monthly volume of customer quotes versus finalized billing</p>
            </div>
            <div class="conversion-pill">
              <span>🎯</span>
              <span><?= $conversionRate ?>% Overall Conversion Rate</span>
            </div>
          </div>
          <div style="padding: 18px 20px 10px;">
            <div id="conversion_chart" style="height: 320px;"></div>
          </div>
        </div>

        <?php if ($isManagerRole): ?>
        <!-- Manager Operational & My Approval Requests Panel -->
        <div class="dashboard-card">
          <div class="card-header-bar">
            <div>
              <h2>Operations &amp; My Approval Requests</h2>
              <p>Warehouse, delivery progress &amp; submitted requests</p>
            </div>
            <span class="pipeline-count-pill" style="background:#FEF3C7; color:#B45309;"><?= $mgrPendingPurchases ?> Pending Purchases</span>
          </div>
          <div style="padding: 14px 18px; border-bottom: 1px solid var(--app-border); display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:12.5px;">
            <div style="background:#f8fafc; padding:10px; border-radius:8px; border:1px solid #e2e8f0;">
              <div style="color:#64748b; font-size:11px; font-weight:600;">DELIVERY PROGRESS</div>
              <div style="font-weight:800; color:#0f766e; font-size:15px;"><?= $mgrDeliveredInvoices ?> Delivered &bull; <?= $mgrPendingDelInvoices ?> Pending</div>
            </div>
            <div style="background:#f8fafc; padding:10px; border-radius:8px; border:1px solid #e2e8f0;">
              <div style="color:#64748b; font-size:11px; font-weight:600;">WAREHOUSE LOCATIONS</div>
              <div style="font-weight:800; color:#1E5AA8; font-size:15px;"><?= $mgrWarehouseUsed ?> / <?= $mgrWarehouseTotal ?> Active</div>
            </div>
          </div>
          <div class="team-list">
            <?php if (!empty($mgrMyApprovals)): ?>
              <?php foreach ($mgrMyApprovals as $ma): ?>
                <div class="team-member-item">
                  <div class="member-info">
                    <h4><?= htmlspecialchars($ma['request_number']) ?> &mdash; <?= htmlspecialchars($ma['request_type']) ?></h4>
                    <span><?= htmlspecialchars(ucfirst($ma['module'])) ?> &bull; <?= date('d-m-Y h:i A', strtotime($ma['created_at'])) ?></span>
                  </div>
                  <span class="member-role-badge"><?= htmlspecialchars($ma['status']) ?></span>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div style="padding: 20px; text-align: center; color: var(--app-text-muted); font-size: 13px;">No approval requests submitted yet.</div>
            <?php endif; ?>
          </div>
          <a href="../src/views/products/price_list.php" class="team-footer-link">Open Live Price List &rarr;</a>
        </div>
        <?php elseif (!$isSalesRole): ?>
        <!-- Active Team List -->
        <div class="dashboard-card">
          <div class="card-header-bar">
            <div>
              <h2>Active Team</h2>
              <p>Authorized system operators</p>
            </div>
            <span class="pipeline-count-pill" style="background:#DCFCE7; color:#15803D;">● <?= $activeUsersCount ?> Active</span>
          </div>
          <div class="team-list">
            <?php if (!empty($activeUsersList)): ?>
              <?php foreach ($activeUsersList as $user): ?>
                <?php 
                  $initials = strtoupper(substr($user['name'] ?: 'U', 0, 2));
                  $roleClass = strtolower($user['role'] ?? 'user');
                ?>
                <div class="team-member-item">
                  <div class="member-left">
                    <div class="member-avatar" style="flex-shrink:0;"><?= htmlspecialchars($initials) ?></div>
                    <div class="member-info">
                      <h4><?= htmlspecialchars((string)($user['name'] ?: 'Staff User')) ?></h4>
                      <span><?= !empty($user['user_code']) ? 'Code: ' . htmlspecialchars((string)$user['user_code']) : htmlspecialchars((string)($user['email'] ?? '')) ?></span>
                    </div>
                  </div>
                  <span class="member-role-badge <?= $roleClass ?>" style="flex-shrink:0;"><?= htmlspecialchars((string)($user['role'] ?: 'User')) ?></span>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div style="padding: 24px; text-align: center; color: var(--app-text-muted); font-size: 13px;">No active users found.</div>
            <?php endif; ?>
          </div>
          <a href="../src/views/users/userlists.php" class="team-footer-link">Manage Users & Permissions →</a>
        </div>
        <?php endif; ?>

      </div>

      <!-- Follow-Up Overview Section -->
      <?php
      include_once __DIR__ . '/../src/config/erp_enhancements_helper.php';
      ensureErpEnhancementTables($conn);
      $fuToday = date('Y-m-d');
      $fuStats = ['today' => 0, 'upcoming' => 0, 'overdue' => 0, 'pending' => 0, 'converted' => 0, 'active' => 0];
      $fuRes = @$conn->query("SELECT f.followup_date, COALESCE(f.status, 'Pending') AS fstatus, q.status AS qstatus FROM quotation_followups f INNER JOIN quotations q ON q.id = f.quotation_id");
      if ($fuRes) {
          while ($fr = $fuRes->fetch_assoc()) {
              $st = ($fr['qstatus'] === 'converted') ? 'Converted' : trim($fr['fstatus'] ?: 'Pending');
              $fd = substr((string)$fr['followup_date'], 0, 10);
              if ($st === 'Converted') { $fuStats['converted']++; continue; }
              if ($st === 'Not Interested') continue;
              $fuStats['active']++;
              $fuStats['pending']++;
              if ($fd === $fuToday) $fuStats['today']++;
              elseif ($fd > $fuToday) $fuStats['upcoming']++;
              elseif ($fd !== '' && $fd < $fuToday) $fuStats['overdue']++;
          }
      }
      ?>
      <div class="dashboard-card" style="margin-bottom: 24px;">
        <div class="card-header-bar" style="padding-bottom: 12px;">
          <div>
            <h2>Sales Follow-Up Overview</h2>
            <p style="margin:0; font-size:12px; color:var(--app-text-muted);">Click any metric to open filtered follow-ups &amp; WhatsApp CRM</p>
          </div>
          <a href="../src/views/followups/followup_list.php" class="btn btn-sm btn-outline-primary">Open Follow-Ups →</a>
        </div>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap:12px; padding: 0 20px 20px;">
          <a href="../src/views/followups/followup_list.php?filter=today" style="text-decoration:none; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 14px;">
            <div style="font-size:11px; font-weight:700; color:#b45309; text-transform:uppercase;">Today's Follow-Ups</div>
            <div style="font-size:22px; font-weight:800; color:#92400e; margin-top:4px;"><?= $fuStats['today'] ?></div>
          </a>
          <a href="../src/views/followups/followup_list.php?filter=upcoming" style="text-decoration:none; background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:12px 14px;">
            <div style="font-size:11px; font-weight:700; color:#1d4ed8; text-transform:uppercase;">Upcoming</div>
            <div style="font-size:22px; font-weight:800; color:#1e3a8a; margin-top:4px;"><?= $fuStats['upcoming'] ?></div>
          </a>
          <a href="../src/views/followups/followup_list.php?filter=overdue" style="text-decoration:none; background:#fef2f2; border:1px solid #fecaca; border-radius:10px; padding:12px 14px;">
            <div style="font-size:11px; font-weight:700; color:#b91c1c; text-transform:uppercase;">Overdue</div>
            <div style="font-size:22px; font-weight:800; color:#991b1b; margin-top:4px;"><?= $fuStats['overdue'] ?></div>
          </a>
          <a href="../src/views/followups/followup_list.php?filter=pending" style="text-decoration:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
            <div style="font-size:11px; font-weight:700; color:#475569; text-transform:uppercase;">Pending Responses</div>
            <div style="font-size:22px; font-weight:800; color:#0f172a; margin-top:4px;"><?= $fuStats['pending'] ?></div>
          </a>
          <a href="../src/views/followups/followup_list.php?filter=completed" style="text-decoration:none; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:10px; padding:12px 14px;">
            <div style="font-size:11px; font-weight:700; color:#047857; text-transform:uppercase;">Converted Quotes</div>
            <div style="font-size:22px; font-weight:800; color:#065f46; margin-top:4px;"><?= $fuStats['converted'] ?></div>
          </a>
          <a href="../src/views/followups/followup_list.php?filter=pending" style="text-decoration:none; background:#f5f3ff; border:1px solid #ddd6fe; border-radius:10px; padding:12px 14px;">
            <div style="font-size:11px; font-weight:700; color:#6d28d9; text-transform:uppercase;">Total Active</div>
            <div style="font-size:22px; font-weight:800; color:#4c1d95; margin-top:4px;"><?= $fuStats['active'] ?></div>
          </a>
        </div>
      </div>

      <!-- Bottom Section: Recent Quotations & Recent Invoices -->
      <div class="tables-grid">
        
        <!-- Recent Quotations -->
        <div class="dashboard-card">
          <div class="card-header-bar">
            <div>
              <h2>Recent Quotations</h2>
              <p>Latest customer inquiries & price estimates</p>
            </div>
            <a href="../src/views/quotations/quotation_list.php" class="header-action-btn">View All →</a>
          </div>
          <div style="overflow-x: auto;">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Quote #</th>
                  <th>Customer</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($recentQuotations)): ?>
                  <?php foreach ($recentQuotations as $quote): ?>
                    <tr>
                      <td class="doc-num"><?= htmlspecialchars($quote['quotation_number'] ?: ('QTN-' . $quote['id'])) ?></td>
                      <td>
                        <div class="customer-cell"><?= htmlspecialchars($quote['customer_name'] ?: 'Direct Customer') ?></div>
                        <?php if (!empty($quote['company'])): ?>
                          <div class="customer-subtext"><?= htmlspecialchars($quote['company']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td style="font-weight: 700;">₹ <?= number_format($quote['amount'], 2) ?></td>
                      <td>
                        <?php 
                          $st = strtolower($quote['status'] ?: 'draft');
                          $badgeClass = 'badge-draft';
                          if ($st === 'converted') $badgeClass = 'badge-converted';
                          elseif ($st === 'final') $badgeClass = 'badge-final';
                        ?>
                        <span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($quote['status'] ?: 'Draft') ?></span>
                      </td>
                      <td>
                        <a href="../src/views/quotations/quotation_view.php?id=<?= $quote['id'] ?>" class="btn-view-link" title="View Quotation">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                          </svg>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="5" style="text-align: center; color: var(--app-text-muted); padding: 24px;">No quotations generated yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Recent Invoices & Settlement -->
        <div class="dashboard-card">
          <div class="card-header-bar">
            <div>
              <h2>Recent Invoices & Orders</h2>
              <p>Latest billing and payment collection status</p>
            </div>
            <a href="../src/views/invoices/invoice_list.php" class="header-action-btn">View All →</a>
          </div>
          <div style="overflow-x: auto;">
            <table class="custom-table">
              <thead>
                <tr>
                  <th>Invoice #</th>
                  <th>Customer</th>
                  <th>Amount</th>
                  <th>Payment</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($recentInvoices)): ?>
                  <?php foreach ($recentInvoices as $inv): ?>
                    <tr>
                      <td class="doc-num"><?= htmlspecialchars($inv['invoice_number'] ?: ('INV-' . $inv['id'])) ?></td>
                      <td>
                        <div class="customer-cell"><?= htmlspecialchars($inv['customer_name'] ?: 'Direct Customer') ?></div>
                        <?php if (!empty($inv['company'])): ?>
                          <div class="customer-subtext"><?= htmlspecialchars($inv['company']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td style="font-weight: 700;">₹ <?= number_format($inv['amount'], 2) ?></td>
                      <td>
                        <?php 
                          $pst = strtolower($inv['payment_status'] ?: 'unpaid');
                          $badgeClass = ($pst === 'paid') ? 'badge-paid' : 'badge-unpaid';
                        ?>
                        <span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($inv['payment_status'] ?: 'Unpaid')) ?></span>
                      </td>
                      <td>
                        <a href="../src/views/invoices/invoice_view.php?id=<?= $inv['id'] ?>" class="btn-view-link" title="View Invoice">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                          </svg>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="5" style="text-align: center; color: var(--app-text-muted); padding: 24px;">No invoices generated yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
      <?php endif; ?>

    </div>
  </div>

</div>

<script src="assets/js/jquery-3.6.0.min.js"></script>
<script src="assets/js/feather.min.js"></script>
<script src="assets/js/jquery.slimscroll.min.js"></script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>

<script>
  // Set current date in header
  document.getElementById('current-date').textContent = new Date().toLocaleDateString('en-IN', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  });

  // Animate integer counter values
  function animateCounter(el) {
    const target = parseFloat(el.getAttribute('data-value')) || 0;
    const duration = 1000;
    const start = 0;
    let startTime = null;

    function step(timestamp) {
      if (!startTime) startTime = timestamp;
      const progress = Math.min((timestamp - startTime) / duration, 1);
      const value = start + (target - start) * progress;
      el.textContent = Math.round(value).toLocaleString('en-IN');
      if (progress < 1) {
        requestAnimationFrame(step);
      }
    }

    requestAnimationFrame(step);
  }

  document.querySelectorAll('.counter-int').forEach(el => animateCounter(el));

  // Render Quotation vs Invoice Conversion Chart
  const quoteData = <?= json_encode(array_values($monthlyQuotes)) ?>;
  const invoiceData = <?= json_encode(array_values($monthlyInvoices)) ?>;
  const categories = <?= json_encode($monthLabels) ?>;

  const chartOptions = {
    chart: {
      type: 'area',
      height: 310,
      toolbar: { show: false },
      fontFamily: 'Inter, sans-serif'
    },
    series: [
      { name: 'Quotations Given', data: quoteData },
      { name: 'Invoices Converted', data: invoiceData }
    ],
    colors: ['#F97316', '#1F4A8F'],
    stroke: {
      curve: 'smooth',
      width: 3
    },
    fill: {
      type: 'gradient',
      gradient: {
        shadeIntensity: 1,
        opacityFrom: 0.45,
        opacityTo: 0.05,
        stops: [0, 90, 100]
      }
    },
    markers: {
      size: 4,
      strokeColors: '#ffffff',
      strokeWidth: 2,
      hover: { size: 6 }
    },
    dataLabels: { enabled: false },
    xaxis: {
      categories: categories,
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: { style: { colors: '#64748B', fontSize: '12px' } }
    },
    yaxis: {
      min: 0,
      forceNiceScale: true,
      title: { text: 'Count of Orders', style: { color: '#94A3B8', fontSize: '11px', fontWeight: 500 } },
      labels: {
        style: { colors: '#64748B', fontSize: '12px' },
        formatter: function (val) {
          return Math.round(val);
        }
      }
    },
    grid: {
      borderColor: '#F1F5F9',
      strokeDashArray: 3
    },
    legend: {
      position: 'top',
      horizontalAlign: 'right',
      fontSize: '12px',
      markers: { radius: 12 }
    },
    tooltip: {
      theme: 'light',
      y: {
        formatter: function (val) {
          return val + (val === 1 ? ' order' : ' orders');
        }
      }
    }
  };

  const chartEl = document.querySelector("#conversion_chart");
  if (chartEl) {
    const chart = new ApexCharts(chartEl, chartOptions);
    chart.render();
  }
</script>

</body>
</html>
