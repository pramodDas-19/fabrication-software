<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
require_once __DIR__ . '/../../config/approval_challan_helper.php';
require_once __DIR__ . '/../../config/length_stock_helper.php';

requireRoles(['admin', 'manager', 'sales']);
ensureApprovalAndChallanSchema($conn);
ensureLengthStockSchema($conn);

$isAdmin = isAdminRole();

// Fetch categories for filter
$categories = [];
$catRes = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
if ($catRes) {
    while ($c = $catRes->fetch_assoc()) {
        $categories[] = $c;
    }
}

// Fetch length variants keyed by product_id (with weight_per_piece and rate)
$lengthVariantsMap = [];
$lenRes = $conn->query("SELECT product_id, length_label, length_ft, weight_per_piece, rate FROM product_length_stock WHERE length_ft > 0 ORDER BY length_ft ASC");
if ($lenRes) {
    while ($lr = $lenRes->fetch_assoc()) {
        $pid = (int)$lr['product_id'];
        $lengthVariantsMap[$pid][] = $lr;
    }
}

// Fetch all active products from product master
$productsRes = $conn->query("
    SELECT p.*, c.category_name, s.subcategory_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
    WHERE COALESCE(p.is_active, 1) = 1
    ORDER BY c.category_name ASC, s.subcategory_name ASC, p.product_name ASC
");

$products = [];
$groupedProducts = [];
if ($productsRes) {
    while ($p = $productsRes->fetch_assoc()) {
        $pid = (int)$p['product_id'];
        $mode = strtolower(trim((string)($p['calculation_mode'] ?? 'per_piece')));
        if ($mode === 'per_weight' || $mode === 'weight') $mode = 'weight_x_cost';
        if ($mode === 'per_length' || $mode === 'per_feet') $mode = 'per_foot';

        $variants = $lengthVariantsMap[$pid] ?? [];
        $fallbackLen = 0.0;
        if (empty($variants) && !empty($p['standard_size']) && preg_match('/(\d+(?:\.\d+)?)\s*(?:ft|feet)/i', (string)$p['standard_size'], $m)) {
            $fallbackLen = (float)$m[1];
        }

        // Compute final selling rate(s) for all length variants (weight_x_cost, per_foot, per_piece)
        $variantPrices = getProductLengthPriceVariants($p, $variants);
        $primaryCalc = calculateProductSellingRate($p, $fallbackLen);
        if (!empty($variantPrices)) {
            $primaryCalc['unit_rate'] = $variantPrices[0]['final_price'];
        }

        $p['_calc'] = $primaryCalc;
        $p['_mode'] = $primaryCalc['mode'];
        $p['_variants'] = $variantPrices;
        $p['_variant_search'] = implode(' ', array_map(static fn($v) => $v['label'], $variantPrices));

        $products[] = $p;
        $catKey = $p['category_name'] ?: 'Uncategorized';
        $subKey = $p['subcategory_name'] ?: 'General';
        $groupedProducts[$catKey][$subKey][] = $p;
    }
}

$modeLabels = [
    'per_piece'     => 'Per Piece',
    'weight_x_cost' => 'Weight Based',
    'per_foot'      => 'Per Foot',
    'per_bundle'    => 'Per Bundle',
    'per_meter'     => 'Per Meter',
];
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
  .view-toggle-btn {
    padding: 8px 14px; border: 1px solid #cbd5e1; background: #fff; color: #475569;
    font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;
  }
  .view-toggle-btn.active {
    background: #1E5AA8; color: #fff; border-color: #1E5AA8;
  }
  .catalog-filter-bar {
    display: flex; flex-wrap: wrap; gap: 12px; align-items: center;
    background: #fff; padding: 14px 18px; border-radius: 12px;
    border: 1px solid #e2e8f0; margin-bottom: 20px;
  }
  .catalog-filter-bar .search-box { flex: 1; min-width: 240px; }
  .product-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px;
  }
  .prod-card {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px;
    display: flex; flex-direction: column; justify-content: space-between;
    box-shadow: 0 2px 8px rgba(15,23,42,0.04); transition: transform 0.15s, box-shadow 0.15s;
  }
  .prod-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15,23,42,0.08); }
  .prod-card-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; }
  .brand-tag { background: #eff6ff; color: #1e40af; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
  .cat-tag { background: #f1f5f9; color: #475569; font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 999px; max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .prod-card-title { font-size: 15.5px; font-weight: 700; color: #0f172a; margin-bottom: 10px; }
  .prod-specs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; background: #f8fafc; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
  .spec-label { display: block; font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 600; }
  .spec-val { font-size: 12.5px; font-weight: 600; color: #1e293b; }
  .prod-card-pricing { border-top: 1px dashed #e2e8f0; padding-top: 10px; }
  .price-value { font-size: 20px; font-weight: 800; color: #0f766e; }
  .price-unit { font-size: 12px; color: #64748b; font-weight: 600; }
  .category-block { background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; margin-bottom: 18px; }
  .category-block-header { background: linear-gradient(135deg, #1E5AA8 0%, #0f766e 100%); color: #fff; padding: 11px 16px; font-weight: 700; font-size: 14px; display: flex; justify-content: space-between; align-items: center; }
  .subcategory-header { background: #f8fafc; padding: 8px 16px; font-weight: 700; font-size: 12.5px; color: #334155; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1; }
  .price-list-table th,
  .price-list-table td { border-bottom: 1px solid #cbd5e1 !important; }
  .price-list-table tbody tr:hover { background-color: #f1f5f9 !important; }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>&#128176; Price List</h4>
        <h6>Final calculated selling prices across all <?= count($products) ?> products <?= !$isAdmin ? '(View Only)' : '' ?></h6>
      </div>
      <div class="page-btn d-flex align-items-center gap-2">
        <div class="btn-group" role="group">
          <button type="button" class="view-toggle-btn active" id="btnTableView" onclick="switchPriceView('table')">
            <i class="fas fa-list"></i> Table
          </button>
          <button type="button" class="view-toggle-btn" id="btnGridView" onclick="switchPriceView('grid')">
            <i class="fas fa-th-large"></i> Grid
          </button>
        </div>
        <?php if ($isAdmin): ?>
        <a href="productlist.php" class="btn btn-outline-primary fw-semibold">
          <i class="fas fa-edit me-1"></i> Edit Product List
        </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Filter & Search Toolbar (same clean layout as Edit Product List) -->
    <div class="catalog-filter-bar">
      <div class="search-box">
        <input type="text" id="priceSearch" class="form-control" placeholder="Search by product name, dimension (e.g. 1x1x2), category, brand...">
      </div>
      <select id="priceCategoryFilter" class="form-select" style="max-width: 220px;">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= strtolower(htmlspecialchars($cat['category_name'])) ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="priceModeFilter" class="form-select" style="max-width: 190px;">
        <option value="">All Calculation Modes</option>
        <option value="per_piece">Per Piece</option>
        <option value="weight_x_cost">Weight Based</option>
        <option value="per_foot">Per Foot</option>
        <option value="per_bundle">Per Bundle</option>
        <option value="per_meter">Per Meter</option>
      </select>
      <button type="button" class="btn btn-outline-secondary" onclick="resetPriceFilters()">
        <i class="fas fa-sync-alt"></i> Reset
      </button>
    </div>

    <!-- 1. Grid View -->
    <div class="product-grid" id="priceCardGrid" style="display:none;">
      <?php foreach ($products as $row):
        $mode = $row['_mode'];
        $calc = $row['_calc'];
        $modeLabel = $modeLabels[$mode] ?? 'Per Piece';
        $searchText = strtolower(trim(($row['product_name'] ?? '') . ' ' . ($row['category_name'] ?? '') . ' ' . ($row['subcategory_name'] ?? '') . ' ' . ($row['brand_name'] ?? '') . ' ' . ($row['size'] ?? '') . ' ' . ($row['standard_size'] ?? '') . ' ' . ($row['_variant_search'] ?? '')));
      ?>
      <div class="prod-card price-item"
           data-search="<?= htmlspecialchars($searchText) ?>"
           data-cat="<?= strtolower(htmlspecialchars($row['category_name'] ?? '')) ?>"
           data-mode="<?= htmlspecialchars($mode) ?>">
        <div>
          <div class="prod-card-top">
            <span class="brand-tag"><?= htmlspecialchars($row['brand_name'] ?: 'Standard') ?></span>
            <span class="cat-tag" title="<?= htmlspecialchars($row['category_name'] ?? '') ?>">
              <?= htmlspecialchars($row['category_name'] ?? 'General') ?><?= !empty($row['subcategory_name']) ? ' / ' . htmlspecialchars($row['subcategory_name']) : '' ?>
            </span>
          </div>
          <div class="prod-card-title"><?= htmlspecialchars($row['product_name']) ?></div>
          <div class="prod-specs-grid">
            <div>
              <span class="spec-label">Size / Dimension</span>
              <span class="spec-val"><?= htmlspecialchars($row['size'] ?: ($row['standard_size'] ?: 'Standard')) ?></span>
            </div>
            <div>
              <span class="spec-label">Unit Weight</span>
              <span class="spec-val"><?= (float)($row['weight'] ?? 0) > 0 ? rtrim(rtrim(number_format((float)$row['weight'], 3), '0'), '.') . ' kg' : '-' ?></span>
            </div>
            <div>
              <span class="spec-label">Calc Mode</span>
              <span class="spec-val"><?= htmlspecialchars($modeLabel) ?></span>
            </div>
            <div>
              <span class="spec-label">Base Rate</span>
              <span class="spec-val">&#8377;<?= number_format((float)$row['rate'], 2) ?></span>
            </div>
          </div>
        </div>
        <div class="prod-card-pricing">
          <?php if (!empty($row['_variants'])): ?>
            <div class="small fw-bold text-muted mb-1">Final Price by Length:</div>
            <div class="d-flex flex-wrap gap-1">
              <?php foreach ($row['_variants'] as $vp): ?>
              <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1" title="<?= htmlspecialchars($vp['formula']) ?>">
                <?= htmlspecialchars($vp['label']) ?>: <strong>&#8377;<?= number_format((float)$vp['final_price'], 2) ?></strong>
              </span>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <span class="price-value">&#8377;<?= number_format((float)$calc['unit_rate'], 2) ?></span>
            <span class="price-unit">/ <?= htmlspecialchars($calc['unit_label']) ?></span>
            <?php if ($mode === 'per_meter' && $calc['bundle_rate'] !== null): ?>
              <div class="small fw-bold text-primary mt-1">Full Bundle / Roll: &#8377;<?= number_format((float)$calc['bundle_rate'], 2) ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- 2. Table View (Default) -->
    <div id="priceTableView">
      <?php foreach ($groupedProducts as $catName => $subGroups): ?>
      <div class="category-block">
        <div class="category-block-header">
          <span><i class="fas fa-layer-group me-2"></i><?= htmlspecialchars($catName) ?></span>
          <span class="badge bg-light text-dark"><?= array_sum(array_map('count', $subGroups)) ?> Products</span>
        </div>
        <?php foreach ($subGroups as $subName => $subProds): ?>
        <div class="subcategory-block">
          <div class="subcategory-header"><i class="fas fa-folder me-1"></i> <?= htmlspecialchars($subName) ?> (<?= count($subProds) ?>)</div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 price-list-table">
              <thead class="table-light">
                <tr>
                  <th>Product Name</th>
                  <th>Brand</th>
                  <th>Size / Dimension</th>
                  <th>Mode</th>
                  <th>Weight</th>
                  <th class="text-end">Final Selling Price</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($subProds as $row):
                  $mode = $row['_mode'];
                  $calc = $row['_calc'];
                  $modeLabel = $modeLabels[$mode] ?? 'Per Piece';
                  $searchText = strtolower(trim(($row['product_name'] ?? '') . ' ' . ($row['category_name'] ?? '') . ' ' . ($row['subcategory_name'] ?? '') . ' ' . ($row['brand_name'] ?? '') . ' ' . ($row['size'] ?? '') . ' ' . ($row['standard_size'] ?? '') . ' ' . ($row['_variant_search'] ?? '')));
                ?>
                <tr class="price-row"
                    data-search="<?= htmlspecialchars($searchText) ?>"
                    data-cat="<?= strtolower(htmlspecialchars($row['category_name'] ?? '')) ?>"
                    data-mode="<?= htmlspecialchars($mode) ?>">
                  <td class="fw-bold text-dark"><?= htmlspecialchars($row['product_name']) ?></td>
                  <td><?= htmlspecialchars($row['brand_name'] ?: 'Standard') ?></td>
                  <td><?= htmlspecialchars($row['size'] ?: ($row['standard_size'] ?: '-')) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($modeLabel) ?></span></td>
                  <td><?= (float)($row['weight'] ?? 0) > 0 ? rtrim(rtrim(number_format((float)$row['weight'], 3), '0'), '.') . ' kg' : '-' ?></td>
                  <td class="text-end">
                    <?php if (!empty($row['_variants'])): ?>
                      <?php foreach ($row['_variants'] as $vp): ?>
                        <span class="badge bg-success bg-opacity-10 text-success border me-1 mb-1" title="<?= htmlspecialchars($vp['formula']) ?>">
                          <?= htmlspecialchars($vp['label']) ?>: <strong>&#8377;<?= number_format((float)$vp['final_price'], 2) ?></strong>
                        </span>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <strong class="text-success" style="font-size:15px;">&#8377;<?= number_format((float)$calc['unit_rate'], 2) ?></strong>
                      <div class="text-muted" style="font-size:11px;"><?= htmlspecialchars($calc['unit_label']) ?></div>
                      <?php if ($mode === 'per_meter' && $calc['bundle_rate'] !== null): ?>
                        <div class="text-primary fw-bold" style="font-size:11.5px;">Bundle/Roll: &#8377;<?= number_format((float)$calc['bundle_rate'], 2) ?></div>
                      <?php endif; ?>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<script>
function switchPriceView(view) {
  if (view === 'table') {
    $('#priceCardGrid').hide();
    $('#priceTableView').show();
    $('#btnTableView').addClass('active');
    $('#btnGridView').removeClass('active');
  } else {
    $('#priceTableView').hide();
    $('#priceCardGrid').show();
    $('#btnGridView').addClass('active');
    $('#btnTableView').removeClass('active');
  }
}

function resetPriceFilters() {
  $('#priceSearch').val('');
  $('#priceCategoryFilter').val('');
  $('#priceModeFilter').val('');
  $('#priceSearch').trigger('input');
}

$('#priceSearch, #priceCategoryFilter, #priceModeFilter').on('input change', function() {
  const search = $('#priceSearch').val().toLowerCase().trim();
  const cat = $('#priceCategoryFilter').val().trim();
  const mode = $('#priceModeFilter').val().trim();

  function matches(el) {
    const hay = $(el).attr('data-search') || '';
    const rCat = $(el).attr('data-cat') || '';
    const rMode = $(el).attr('data-mode') || '';
    const mSearch = !search || (typeof window.smartProductMatch === 'function'
      ? window.smartProductMatch(hay, search)
      : hay.includes(search));
    const mCat = !cat || rCat === cat;
    const mMode = !mode || rMode === mode;
    return mSearch && mCat && mMode;
  }

  $('#priceCardGrid .price-item').each(function() {
    $(this).toggle(matches(this));
  });

  $('.price-list-table tbody tr.price-row').each(function() {
    const m = matches(this);
    $(this).toggleClass('filter-match', m).toggle(m);
  });

  $('.subcategory-block').each(function() {
    $(this).toggle($(this).find('tr.price-row.filter-match').length > 0);
  });

  $('.category-block').each(function() {
    $(this).toggle($(this).find('tr.price-row.filter-match').length > 0);
  });
});
</script>
</body>
</html>
