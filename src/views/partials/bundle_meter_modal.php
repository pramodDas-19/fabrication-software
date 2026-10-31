<!-- Modal: Bundle, Roll & Meter Stock Breakdown and Smart Allocator -->
<div class="modal fade" id="bundleMeterModal" tabindex="-1" aria-labelledby="bundleMeterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: 1px solid #cbd5e1; box-shadow: 0 15px 35px rgba(15, 23, 42, 0.2);">
            <div class="modal-header" style="background: linear-gradient(135deg, #1E5AA8 0%, #0f766e 100%); color: #fff; padding: 18px 24px;">
                <div>
                    <h5 class="modal-title font-weight-bold" id="bundleMeterModalLabel" style="font-size: 17px; color: #fff; margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-layer-group text-warning"></i> Bundle, Roll & Meter Stock Allocator
                    </h5>
                    <span id="bmModalProdName" style="font-size: 13px; color: rgba(255,255,255,0.85); font-weight: 500;">Product Name</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body" style="padding: 24px; background: #f8fafc;">
                <!-- Loading State -->
                <div id="bmLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-muted mt-2" style="font-size: 13px;">Checking sealed bundles & open pieces in yard...</p>
                </div>

                <!-- Main Content Area -->
                <div id="bmContent" style="display: none;">
                    
                    <!-- 1. Stock Overview KPI Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6 col-12">
                            <div style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 10px; padding: 16px; box-shadow: 0 2px 8px rgba(16,185,129,0.06); height: 100%;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #15803d; letter-spacing: 0.5px;">
                                        <i class="fas fa-box-open me-1"></i> Sealed Bundles / Rolls
                                    </span>
                                    <span class="badge bg-success" style="font-size: 11px;" id="bmStdLenBadge">15m / bundle</span>
                                </div>
                                <div class="d-flex align-items-baseline gap-2">
                                    <h3 style="font-size: 26px; font-weight: 800; color: #166534; margin: 0;" id="bmSealedBundles">0</h3>
                                    <span style="font-size: 13px; color: #4b5563;">bundles in stock</span>
                                </div>
                                <div class="mt-2 text-muted" style="font-size: 12px;">
                                    Total Sealed Length: <strong class="text-dark" id="bmSealedMeters">0 m</strong> 
                                    &middot; Rate: <strong class="text-dark" id="bmBundleRate">₹ 0</strong>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-12">
                            <div style="background: #ffffff; border: 1px solid #fed7aa; border-radius: 10px; padding: 16px; box-shadow: 0 2px 8px rgba(249,115,22,0.06); height: 100%;">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #c2410c; letter-spacing: 0.5px;">
                                        <i class="fas fa-cut me-1"></i> Open Bundles in Yard
                                    </span>
                                    <span class="badge bg-warning text-dark" style="font-size: 11px;" id="bmOpenPiecesCount">0 Open</span>
                                </div>
                                <div class="d-flex align-items-baseline gap-2">
                                    <h3 style="font-size: 26px; font-weight: 800; color: #ea580c; margin: 0;" id="bmTotalOpenMeters">0</h3>
                                    <span style="font-size: 13px; color: #4b5563;">meters available</span>
                                </div>
                                <div class="mt-2 text-muted" style="font-size: 12px;">
                                    Across <strong class="text-dark" id="bmOpenPiecesLabel">0 open pieces</strong> 
                                    &middot; Rate: <strong class="text-dark" id="bmMeterRate">₹ 0 / m</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Existing Open Bundles Detail List -->
                    <div class="card mb-4" style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
                        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                            <strong style="font-size: 13px; color: #1e293b;"><i class="fas fa-list-ul me-1 text-primary"></i> Open Bundle Inventory (Available for Use First)</strong>
                            <span class="text-muted" style="font-size: 11px;">Select pieces to prioritize consuming</span>
                        </div>
                        <div class="table-responsive" style="max-height: 160px;">
                            <table class="table table-sm table-hover mb-0" style="font-size: 12px;">
                                <thead style="background: #f1f5f9;">
                                    <tr>
                                        <th style="width: 40px; text-align: center;">Use</th>
                                        <th>Piece #</th>
                                        <th>Remaining Meters</th>
                                        <th>Yard Location</th>
                                        <th>Original Bundle</th>
                                    </tr>
                                </thead>
                                <tbody id="bmOpenPiecesTableBody">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 3. Smart Allocator Form & Calculator -->
                    <div style="background: #ffffff; border: 2px solid #38bdf8; border-radius: 12px; padding: 18px; box-shadow: 0 4px 14px rgba(56,189,248,0.12);">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <strong style="color: #0369a1; font-size: 14px;">
                                <i class="fas fa-calculator me-1"></i> Smart Allocation Calculator
                            </strong>
                            <div class="btn-group btn-group-sm" role="group">
                                <input type="radio" class="btn-check" name="bmModeRadio" id="bmModeMeters" value="meter" checked>
                                <label class="btn btn-outline-primary py-1" for="bmModeMeters" style="font-size: 11px;">Sell in Meters</label>

                                <input type="radio" class="btn-check" name="bmModeRadio" id="bmModeBundles" value="bundle">
                                <label class="btn btn-outline-primary py-1" for="bmModeBundles" style="font-size: 11px;">Sell Full Bundles</label>
                            </div>
                        </div>

                        <div class="row align-items-center g-3">
                            <div class="col-md-5 col-12">
                                <label class="form-label font-weight-bold mb-1" style="font-size: 12px; color: #334155;">Customer Needs</label>
                                <div class="input-group">
                                    <input type="number" step="any" min="0.1" id="bmInputQty" class="form-control form-control-lg font-weight-bold text-primary" style="font-size: 20px;" placeholder="e.g. 20">
                                    <span class="input-group-text font-weight-bold bg-light" id="bmInputUnit">meters</span>
                                </div>
                            </div>

                            <div class="col-md-7 col-12">
                                <div style="background: #f0fdf4; border: 1px dashed #86efac; border-radius: 8px; padding: 12px; font-size: 12px;">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted">From Open Bundles:</span>
                                        <strong class="text-warning" id="bmAllocFromOpen">0.0 m</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted">From Fresh Sealed Bundle:</span>
                                        <strong class="text-primary" id="bmAllocFromFresh">0.0 m (0 bundles)</strong>
                                    </div>
                                    <div class="d-flex justify-content-between pt-1 border-top" style="border-color: #bbf7d0 !important;">
                                        <span style="font-weight: 700; color: #166534;">Remaining in Yard Stock:</span>
                                        <strong class="text-success font-weight-bold" id="bmAllocRemainder">0.0 m</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Price calculation preview -->
                        <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top" style="font-size: 13px;">
                            <span class="text-muted">Total Calculated Amount:</span>
                            <span style="font-size: 18px; font-weight: 800; color: #0f766e;">₹ <span id="bmCalculatedTotal">0.00</span></span>
                        </div>
                    </div>

                </div>
            </div>

            <div class="modal-footer" style="background: #ffffff; border-top: 1px solid #e2e8f0; padding: 14px 24px;">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="font-weight: 600;">Cancel</button>
                <button type="button" class="btn btn-primary" id="bmApplyBtn" style="font-weight: 700; background: linear-gradient(135deg, #0f766e, #1E5AA8); border: none; padding: 9px 20px;">
                    <i class="fas fa-check me-1"></i> Apply Allocation to Row
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Bundle & Meter Allocator Client Logic
let currentActiveRow = null;
let currentBundleData = null;

function checkAndShowBundleButton(row) {
    const selected = row.find('.product_select option:selected');
    const pid = selected.val();
    if (!pid) {
        row.find('.bundle-alloc-btn').remove();
        row.find('.bundle-alloc-badge').remove();
        return;
    }

    const mode = (selected.data('mode') || '').toLowerCase();
    const name = selected.text().toLowerCase();
    const size = (selected.data('size') || '').toLowerCase();

    // Check if product is bundle/meter/roll related
    const isCandidate = mode.includes('bundle') || mode.includes('meter') || 
                        name.includes('bundle') || name.includes('meter') || name.includes('roll') || name.includes('mesh') || name.includes('chainlink') ||
                        size.includes('bundle') || size.includes('roll') || size.includes('meter');

    row.find('.bundle-alloc-btn').remove();

    if (isCandidate) {
        const btnHtml = `
            <button type="button" class="btn btn-outline-info bundle-alloc-btn mt-1" style="font-size: 11px; padding: 2px 8px; border-radius: 5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;" title="Check sealed bundles, open bundles, and allocate meters">
                <i class="fas fa-layer-group"></i> Bundle & Meter Allocator
            </button>
        `;
        row.find('.meta-row').append(btnHtml);
    }
}

// Click on the bundle allocator button
$(document).on('click', '.bundle-alloc-btn', function(e) {
    e.preventDefault();
    currentActiveRow = $(this).closest('.product_row');
    const pid = currentActiveRow.find('.product_select').val();
    if (!pid) return;

    // Show modal in loading state
    $('#bmLoading').show();
    $('#bmContent').hide();
    $('#bundleMeterModal').modal('show');

    $.getJSON('/api/get_bundle_meter_info.php', { product_id: pid }, function(res) {
        $('#bmLoading').hide();
        if (res.status !== 'success') {
            alert('Failed to load bundle details: ' + (res.message || 'Unknown error'));
            $('#bundleMeterModal').modal('hide');
            return;
        }

        currentBundleData = res;

        // Cross-row live tracking on the current page (before form submission)
        $('.product_row').each(function() {
            if ($(this).is(currentActiveRow)) return; // skip active row
            const allocInput = $(this).find('input[name="bundle_allocation[]"]');
            if (allocInput.length === 0 || !allocInput.val()) return;

            let otherAlloc = null;
            try {
                otherAlloc = JSON.parse(allocInput.val());
            } catch (e) { return; }

            if (!otherAlloc || !otherAlloc.applied) return;

            // Check if it's the same product family
            const matchPid = (otherAlloc.bundle_product_id == (res.bundle_product ? res.bundle_product.id : null) || 
                              otherAlloc.meter_product_id == (res.meter_product ? res.meter_product.id : null) ||
                              otherAlloc.bundle_product_id == res.current_product.id ||
                              otherAlloc.meter_product_id == res.current_product.id);

            if (!matchPid) return;

            // 1. If another row consumed open pieces, deduct/remove them from available list
            if (otherAlloc.used_pieces && otherAlloc.used_pieces.length > 0) {
                otherAlloc.used_pieces.forEach(function(up) {
                    res.open_pieces = res.open_pieces.filter(function(op) {
                        if (op.id == up.id) {
                            op.remaining_length = Math.max(0, op.remaining_length - up.meters_used);
                            res.total_open_meters = Math.max(0, res.total_open_meters - up.meters_used);
                            return op.remaining_length > 0.001;
                        }
                        return true;
                    });
                });
            }

            // 2. If another row opened fresh bundles, reduce available sealed bundles
            if (otherAlloc.fresh_bundles_opened > 0) {
                res.sealed_bundles = Math.max(0, res.sealed_bundles - otherAlloc.fresh_bundles_opened);
                res.sealed_meters = res.sealed_bundles * res.std_length;
            }

            // 3. If another row created a new remainder in the yard, add it as an open piece!
            if (otherAlloc.new_remainder_meters > 0.001) {
                const rowIndex = $(this).index() + 1;
                res.open_pieces.unshift({
                    id: 'Line ' + rowIndex,
                    original_length: res.std_length,
                    remaining_length: otherAlloc.new_remainder_meters,
                    quantity: 1,
                    location_code: 'From Line ' + rowIndex,
                    notes: 'Open remainder from Line ' + rowIndex
                });
                res.total_open_meters += otherAlloc.new_remainder_meters;
            }
        });

        res.total_open_pieces = res.open_pieces.length;
        $('#bmContent').show();

        // Fill basic header & stats
        $('#bmModalProdName').text(res.current_product.clean_name || res.current_product.name);
        $('#bmStdLenBadge').text(res.std_length + 'm / bundle');

        $('#bmSealedBundles').text(res.sealed_bundles);
        $('#bmSealedMeters').text(res.sealed_meters.toLocaleString('en-IN') + ' m');
        $('#bmBundleRate').text('₹ ' + res.bundle_rate.toLocaleString('en-IN'));

        $('#bmTotalOpenMeters').text(res.total_open_meters);
        $('#bmOpenPiecesCount').text(res.total_open_pieces + ' Open');
        $('#bmOpenPiecesLabel').text(res.total_open_pieces + ' open piece' + (res.total_open_pieces === 1 ? '' : 's'));
        $('#bmMeterRate').text('₹ ' + res.meter_rate.toLocaleString('en-IN') + ' / m');

        // Populate Open Pieces Table
        const tbody = $('#bmOpenPiecesTableBody');
        tbody.empty();

        if (res.open_pieces && res.open_pieces.length > 0) {
            res.open_pieces.forEach(function(p, i) {
                const tr = `
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="bm-piece-check" data-id="${p.id}" data-meters="${p.remaining_length}" checked>
                        </td>
                        <td><strong>#${p.id}</strong></td>
                        <td><span class="badge bg-warning text-dark font-weight-bold" style="font-size: 11px;">${p.remaining_length} m</span></td>
                        <td><i class="fas fa-map-marker-alt text-muted me-1"></i> ${p.location_code || 'Yard / Unassigned'}</td>
                        <td class="text-muted">${p.original_length}m standard</td>
                    </tr>
                `;
                tbody.append(tr);
            });
        } else {
            tbody.html('<tr><td colspan="5" class="text-center text-muted py-2">No open bundles in yard. All stock is currently sealed.</td></tr>');
        }

        // Pre-fill required qty from current row
        let curQty = parseFloat(currentActiveRow.find('.qty').val()) || res.std_length;
        $('#bmInputQty').val(curQty);

        recalcBundleAllocation();
    }).fail(function() {
        $('#bmLoading').hide();
        alert('Could not connect to server to fetch bundle stock.');
        $('#bundleMeterModal').modal('hide');
    });
});

function recalcBundleAllocation() {
    if (!currentBundleData) return;

    const mode = $('input[name="bmModeRadio"]:checked').val();
    let requestedVal = parseFloat($('#bmInputQty').val()) || 0;
    const stdLen = currentBundleData.std_length || 15.0;

    if (mode === 'bundle') {
        $('#bmInputUnit').text('bundles');
        // Selling full sealed bundles
        const totalMeters = requestedVal * stdLen;
        const totalAmt = requestedVal * currentBundleData.bundle_rate;

        $('#bmAllocFromOpen').text('0.0 m (Selling sealed bundles)');
        $('#bmAllocFromFresh').text(requestedVal + ' full bundle(s) (' + totalMeters + ' m)');
        $('#bmAllocRemainder').text('0.0 m');
        $('#bmCalculatedTotal').text(totalAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        return;
    }

    // Selling in meters
    $('#bmInputUnit').text('meters');
    const requestedMeters = requestedVal;

    // 1. Sum selected open pieces
    let selectedOpenMeters = 0;
    let usedOpenPieces = [];

    $('.bm-piece-check:checked').each(function() {
        const id = $(this).data('id');
        const m = parseFloat($(this).data('meters')) || 0;
        selectedOpenMeters += m;
        usedOpenPieces.push({ id: id, remaining: m });
    });

    let takenFromOpen = 0;
    let remainingNeeded = requestedMeters;
    let pieceBreakdown = [];

    for (let p of usedOpenPieces) {
        if (remainingNeeded <= 0) break;
        if (p.remaining <= remainingNeeded) {
            takenFromOpen += p.remaining;
            remainingNeeded -= p.remaining;
            pieceBreakdown.push({ id: p.id, meters_used: p.remaining, remaining_length: p.remaining });
        } else {
            takenFromOpen += remainingNeeded;
            pieceBreakdown.push({ id: p.id, meters_used: remainingNeeded, remaining_length: p.remaining });
            remainingNeeded = 0;
        }
    }

    // 2. Fulfill rest from fresh sealed bundles
    let freshBundlesOpened = 0;
    let takenFromFresh = 0;
    let remainderInYard = 0;

    if (remainingNeeded > 0) {
        freshBundlesOpened = Math.ceil(remainingNeeded / stdLen);
        const totalFreshMetersOpened = freshBundlesOpened * stdLen;
        takenFromFresh = remainingNeeded;
        remainderInYard = totalFreshMetersOpened - takenFromFresh;
    }

    const totalAmt = requestedMeters * currentBundleData.meter_rate;

    $('#bmAllocFromOpen').text(takenFromOpen.toFixed(1) + ' m (' + pieceBreakdown.length + ' open piece(s))');
    $('#bmAllocFromFresh').text(takenFromFresh.toFixed(1) + ' m (' + freshBundlesOpened + ' fresh bundle(s) opened)');
    $('#bmAllocRemainder').text(remainderInYard.toFixed(1) + ' m left in yard');
    $('#bmCalculatedTotal').text(totalAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

    // Store in window for applying
    window._lastBundleAlloc = {
        applied: true,
        mode: mode,
        requested_meters: requestedMeters,
        requested_bundles: (mode === 'bundle' ? requestedVal : (requestedMeters / stdLen)),
        used_pieces: pieceBreakdown,
        fresh_bundles_opened: freshBundlesOpened,
        meters_taken_from_fresh: takenFromFresh,
        new_remainder_meters: remainderInYard,
        std_length: stdLen,
        bundle_product_id: currentBundleData.bundle_product ? currentBundleData.bundle_product.id : currentBundleData.current_product.id,
        meter_product_id: currentBundleData.meter_product ? currentBundleData.meter_product.id : currentBundleData.current_product.id,
        rate: (mode === 'bundle' ? currentBundleData.bundle_rate : currentBundleData.meter_rate),
        subtotal: totalAmt
    };
}

// Watch inputs
$(document).on('input', '#bmInputQty', recalcBundleAllocation);
$(document).on('change', 'input[name="bmModeRadio"]', recalcBundleAllocation);
$(document).on('change', '.bm-piece-check', recalcBundleAllocation);

// Apply button clicked
$('#bmApplyBtn').click(function() {
    if (!currentActiveRow || !window._lastBundleAlloc) return;
    const alloc = window._lastBundleAlloc;

    const row = currentActiveRow;

    if (alloc.mode === 'bundle') {
        // Switch product select to bundle product if available first
        if (alloc.bundle_product_id && row.find(`.product_select option[value="${alloc.bundle_product_id}"]`).length > 0) {
            row.find('.product_select').val(alloc.bundle_product_id).trigger('change.select2');
        }

        row.find('.qty').val(alloc.requested_bundles);
        row.find('.calc_mode').val('Per Bundle');
        row.data('mode', 'per_bundle');
        row.find('.base_price').val(alloc.rate.toFixed(2));
        row.find('.final_price').val(alloc.rate.toFixed(2));
        row.find('.subtotal').val(alloc.subtotal.toFixed(2));
    } else {
        // Switch product select to meter product if available first
        if (alloc.meter_product_id && row.find(`.product_select option[value="${alloc.meter_product_id}"]`).length > 0) {
            row.find('.product_select').val(alloc.meter_product_id).trigger('change.select2');
        }

        row.find('.qty').val(alloc.requested_meters);
        row.find('.calc_mode').val('Per Meter');
        row.data('mode', 'per_meter');
        row.find('.base_price').val(alloc.rate.toFixed(2));
        row.find('.final_price').val(alloc.rate.toFixed(2));
        row.find('.subtotal').val(alloc.subtotal.toFixed(2));
    }

    // Attach or update hidden bundle_allocation input on this row
    let allocInput = row.find('input[name="bundle_allocation[]"]');
    if (allocInput.length === 0) {
        allocInput = $('<input type="hidden" name="bundle_allocation[]">');
        row.append(allocInput);
    }
    allocInput.val(JSON.stringify(alloc));

    // Display visual confirmation badge on row
    row.find('.bundle-alloc-badge').remove();
    let badgeText = '';
    if (alloc.mode === 'bundle') {
        badgeText = `<i class="fas fa-boxes me-1"></i> ${alloc.requested_bundles} Full Bundle(s)`;
    } else {
        badgeText = `<i class="fas fa-check-circle me-1"></i> ${alloc.used_pieces.length > 0 ? (alloc.requested_meters - alloc.meters_taken_from_fresh).toFixed(1) + 'm from open bundle + ' : ''}${alloc.meters_taken_from_fresh > 0 ? alloc.meters_taken_from_fresh.toFixed(1) + 'm from fresh bundle ' : ''}(${alloc.new_remainder_meters.toFixed(1)}m left in yard)`;
    }

    const badgeHtml = `
        <div class="bundle-alloc-badge mt-1" style="font-size: 11px; color: #0284c7; background: #e0f2fe; padding: 2px 8px; border-radius: 4px; border: 1px solid #bae6fd; font-weight: 600;">
            ${badgeText}
        </div>
    `;
    row.find('.meta-row').append(badgeHtml);

    // Close modal
    $('#bundleMeterModal').modal('hide');

    if (typeof recalcRow === 'function') {
        recalcRow(row);
    } else if (typeof recalcAll === 'function') {
        recalcAll();
    }
});

// Auto-check on product change
$(document).on('change', '.product_select', function() {
    checkAndShowBundleButton($(this).closest('.product_row'));
});

// Run once on existing rows
$(document).ready(function() {
    $('.product_row').each(function() {
        checkAndShowBundleButton($(this));
    });
});
</script>

