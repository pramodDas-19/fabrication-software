<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

if (isset($_POST['add'])) {
    $product_id  = (int)$_POST['product_id'];
    $stock_type  = $conn->real_escape_string($_POST['stock_type']);
    $quantity    = (int)$_POST['quantity'];
    $remarks     = $conn->real_escape_string($_POST['remarks']);

    if ($product_id <= 0) {
        echo "<script>alert('Please select a valid product.');</script>";
    } elseif ($quantity <= 0) {
        echo "<script>alert('Quantity must be greater than zero.');</script>";
    } elseif (!in_array($stock_type, ['IN', 'OUT'])) {
        echo "<script>alert('Invalid stock action.');</script>";
    } else {

        // If it's an OUT entry, make sure enough stock is available
        if ($stock_type === 'OUT') {
            $stock_check = $conn->query("
                SELECT current_stock
                FROM products
                WHERE product_id = $product_id
            ");
            
            $row = $stock_check ? $stock_check->fetch_assoc() : null;
            $current_stock = $row ? (int)$row['current_stock'] : 0;

            if ($quantity > $current_stock) {
                echo "<script>alert('Insufficient stock. Available stock: $current_stock');</script>";
                goto render_form; // skip insert, still show form below
            }
        }

        $now = date('Y-m-d H:i:s');
        $sql = "INSERT INTO stock (product_id, stock_type, quantity, remarks, created_at)
                VALUES ($product_id, '$stock_type', $quantity, '$remarks', '$now')";

        if ($conn->query($sql)) {

            if($stock_type=="IN"){
        
                $conn->query("
                    UPDATE products
                    SET current_stock = current_stock + $quantity
                    WHERE product_id=$product_id
                ");
        
            }else{
        
                $conn->query("
                    UPDATE products
                    SET current_stock = current_stock - $quantity
                    WHERE product_id=$product_id
                ");
        
            }
        
            echo "<script>
            alert('Stock entry added successfully.');
            window.location.href='categorylist.php';
            </script>";
        
        } else {
            echo "<script>alert('Error: " . $conn->error() . "');</script>";
        }
    }
}
render_form:
?>

<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root{
            --as-ink:        #12141c;
            --as-ink-soft:   #5c6170;
            --as-line:       #e7e8ee;
            --as-surface:    #ffffff;
            --as-bg:         #f4f5f9;
            --as-primary:    #4338ca;
            --as-primary-2:  #6d5df6;
            --as-primary-soft:#efedff;
            --as-success:    #0f9d58;
            --as-success-soft:#e7f8ee;
            --as-danger:     #e0304a;
            --as-danger-soft:#fdeaed;
            --as-warn:       #b8790a;
            --as-warn-soft:  #fff4e0;
            --as-radius:     16px;
            --as-radius-sm:  10px;
            --as-shadow:     0 1px 2px rgba(18,20,28,.04), 0 12px 32px -16px rgba(18,20,28,.18);
        }

        .add-stock-page{
            font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
            color:var(--as-ink);
            
            min-height:100%;
            padding:32px 24px 64px;
        }

        .as-container{ max-width:960px; margin:0 auto; }

        .as-header{
            display:flex; align-items:flex-end; justify-content:space-between;
            margin-bottom:24px; flex-wrap:wrap; gap:12px;
        }
        .as-header .eyebrow{
            font-size:12px; font-weight:700; letter-spacing:.08em; text-transform:uppercase;
            color:var(--as-primary); margin:0 0 6px;
        }
        .as-header h1{
            font-size:26px; font-weight:800; margin:0; letter-spacing:-.01em; color:var(--as-ink);
        }
        .as-header p{ margin:4px 0 0; color:var(--as-ink-soft); font-size:14px; }

        .as-back{
            display:inline-flex; align-items:center; gap:6px;
            font-size:14px; font-weight:600; color:var(--as-ink-soft);
            text-decoration:none; padding:9px 16px; border-radius:10px;
            border:1px solid var(--as-line); background:var(--as-surface);
            transition:.15s ease;
        }
        .as-back:hover{ color:var(--as-ink); border-color:#d5d7e2; text-decoration:none; }

        .as-alert{
            display:flex; align-items:center; gap:10px;
            padding:13px 16px; border-radius:12px; font-size:14px; font-weight:500;
            margin-bottom:20px; border:1px solid transparent;
        }
        .as-alert.warning{ background:var(--as-warn-soft); color:#8a5a06; border-color:#f4dfa8; }
        .as-alert.error{ background:var(--as-danger-soft); color:#a3172c; border-color:#f4c3cb; }
        .as-alert svg{ flex-shrink:0; }

        .as-card{
            background:var(--as-surface);
            border:1px solid var(--as-line);
            border-radius:var(--as-radius);
            box-shadow:var(--as-shadow);
            overflow:hidden;
        }

        .as-card-head{
            padding:22px 28px;
            border-bottom:1px solid var(--as-line);
            background:linear-gradient(135deg, var(--as-primary-soft), #fbfbff);
        }
        .as-card-head h2{ font-size:16px; font-weight:700; margin:0 0 2px; }
        .as-card-head span{ font-size:13px; color:var(--as-ink-soft); }

        .as-card-body{ padding:28px; }

        .as-grid{
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:20px;
        }
        .as-grid .span-2{ grid-column:1 / -1; }

        .as-field label{
            display:block; font-size:12.5px; font-weight:600; color:var(--as-ink-soft);
            margin-bottom:7px; letter-spacing:.01em;
        }
        .as-field label .req{ color:var(--as-danger); margin-left:2px; }

        .as-field .form-control,
        .as-field textarea,
        .as-field .select2-container--default .select2-selection--single{
            border:1.5px solid var(--as-line) !important;
            border-radius:var(--as-radius-sm) !important;
            font-size:14px;
            background:#fbfbfd !important;
            color:var(--as-ink);
            height:44px;
            transition:border-color .15s ease, box-shadow .15s ease, background .15s ease;
        }
        .as-field textarea{ height:auto; padding:11px 14px; }
        .as-field .form-control:focus,
        .as-field textarea:focus{
            outline:none;
            border-color:var(--as-primary) !important;
            box-shadow:0 0 0 4px var(--as-primary-soft);
            background:#fff !important;
        }
        .as-field .form-control[readonly]{ color:var(--as-ink-soft); cursor:default; }

        .select2-container--default .select2-selection--single .select2-selection__rendered{
            line-height:44px !important; padding-left:14px !important; color:var(--as-ink);
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow{ height:42px !important; }
        .select2-container--open .select2-dropdown{ border-color:var(--as-primary) !important; }
        .select2-container--default .select2-results__option--highlighted[aria-selected]{
            background:var(--as-primary) !important;
        }

        /* Live product snapshot */
        .as-snapshot{
            grid-column:1/-1;
            display:grid;
            grid-template-columns:repeat(4, 1fr);
            gap:14px;
            padding:16px;
            background:var(--as-bg);
            border:1px dashed var(--as-line);
            border-radius:var(--as-radius-sm);
        }
        .as-snapshot .stat{ display:flex; flex-direction:column; gap:2px; }
        .as-snapshot .stat .k{ font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--as-ink-soft); }
        .as-snapshot .stat .v{ font-size:15px; font-weight:700; color:var(--as-ink); }
        .as-snapshot .stat .v.empty{ color:#b6b9c6; font-weight:500; }

        /* Segmented stock-action control */
        .as-segment{
            display:flex; border:1.5px solid var(--as-line); border-radius:var(--as-radius-sm);
            overflow:hidden; background:#fbfbfd;
        }
        .as-segment input{ display:none; }
        .as-segment label{
            flex:1; text-align:center; padding:11px 10px; margin:0;
            font-size:13.5px; font-weight:600; color:var(--as-ink-soft);
            cursor:pointer; transition:.15s ease; display:flex; align-items:center; justify-content:center; gap:7px;
        }
        .as-segment label:first-of-type{ border-right:1.5px solid var(--as-line); }
        .as-segment input#type_in:checked ~ label[for="type_in"]{
            background:var(--as-success-soft); color:var(--as-success);
        }
        .as-segment input#type_out:checked ~ label[for="type_out"]{
            background:var(--as-danger-soft); color:var(--as-danger);
        }

        /* Quantity stepper */
        .as-stepper{
            display:flex; align-items:stretch; border:1.5px solid var(--as-line);
            border-radius:var(--as-radius-sm); overflow:hidden; background:#fbfbfd; height:44px;
        }
        .as-stepper button{
            width:44px; border:none; background:transparent; font-size:18px; font-weight:700;
            color:var(--as-ink-soft); cursor:pointer; transition:.15s ease;
        }
        .as-stepper button:hover{ background:var(--as-primary-soft); color:var(--as-primary); }
        .as-stepper input{
            flex:1; border:none; border-left:1.5px solid var(--as-line); border-right:1.5px solid var(--as-line);
            text-align:center; font-size:15px; font-weight:700; background:#fff; color:var(--as-ink);
        }
        .as-stepper input:focus{ outline:none; }

        .as-footer{
            display:flex; align-items:center; justify-content:flex-end; gap:12px;
            padding:20px 28px; border-top:1px solid var(--as-line); background:#fbfbfd;
        }
        .as-btn{
            padding:11px 22px; border-radius:10px; font-size:14px; font-weight:700;
            border:1.5px solid transparent; cursor:pointer; transition:.15s ease;
            display:inline-flex; align-items:center; gap:8px;
        }
        .as-btn-cancel{
            background:#fff; color:var(--as-ink-soft); border-color:var(--as-line); text-decoration:none;
        }
        .as-btn-cancel:hover{ color:var(--as-ink); border-color:#c9cbd8; text-decoration:none; }
        .as-btn-submit{
            background:linear-gradient(135deg, #185A9E 0%, #ED812F 100%);
            color:#fff; box-shadow:0 10px 24px -10px rgba(67,56,202,.55);
        }
        .as-btn-submit:hover{ filter:brightness(1.05); transform:translateY(-1px); }

        @media (max-width: 760px){
            .as-grid{ grid-template-columns:1fr; }
            .as-snapshot{ grid-template-columns:repeat(2, 1fr); }
        }
    </style>
</head>
<body>
<div id="global-loader"><div class="whirly-loader"> </div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content">

<div class="add-stock-page">
<div class="as-container">

    <div class="as-header">
        <div>
            <p class="eyebrow">Inventory</p>
            <h1>Add Stock Entry</h1>
            <p>Record incoming or outgoing stock for a product.</p>
        </div>
        <a href="categorylist.php" class="as-back">← Back to list</a>
    </div>

    <div class="as-card">
        <div class="as-card-head">
            <h2>Stock Details</h2>
            <span>Fields marked with * are required</span>
        </div>

        <form method="post">
        <div class="as-card-body">
        <div class="as-grid">

            <div class="as-field span-2">
                <label>Product<span class="req">*</span></label>
                <select name="product_id" id="product_select" class="form-control" required style="width:100%">
                    <option value="">Select a product…</option>
                    <?php
                    $res = $conn->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
                    while ($row = $res ? $res->fetch_assoc() : null) {
                        $pid = (int)$row['product_id'];
                        $pname = htmlspecialchars($row['product_name']);
                        echo "<option value='{$pid}'>{$pname}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="as-snapshot">
                <div class="stat">
                    <span class="k">Calculation Mode</span>
                    <span class="v empty" id="calculation_mode">—</span>
                </div>
                <div class="stat">
                    <span class="k">Weight</span>
                    <span class="v empty" id="weight">—</span>
                </div>
                <div class="stat">
                    <span class="k">Size</span>
                    <span class="v empty" id="size">—</span>
                </div>
                <div class="stat">
                    <span class="k">Current Stock</span>
                    <span class="v empty" id="current_stock">—</span>
                </div>
            </div>

            <div class="as-field">
                <label>Stock Action<span class="req">*</span></label>
                <div class="as-segment">
                    <input type="radio" name="stock_type" id="type_in" value="IN" required>
                    <input type="radio" name="stock_type" id="type_out" value="OUT">
                    <label for="type_in">↓ Add Stock</label>
                    <label for="type_out">↑ Remove Stock</label>
                </div>
            </div>

            <div class="as-field">
                <label>Quantity<span class="req">*</span></label>
                <div class="as-stepper">
                    <button type="button" class="btn-minus" aria-label="Decrease">−</button>
                    <input type="text" name="quantity" value="0" readonly>
                    <button type="button" class="btn-plus" aria-label="Increase">+</button>
                </div>
            </div>

            <div class="as-field span-2">
                <label>Remarks</label>
                <textarea name="remarks" rows="3" class="form-control" placeholder="Optional note (e.g. supplier name, reason for stock out)"></textarea>
            </div>

        </div>
        </div>

        <div class="as-footer">
            <a href="categorylist.php" class="as-btn as-btn-cancel">Cancel</a>
            <button type="submit" name="add" class="as-btn as-btn-submit">Save Stock Entry</button>
        </div>
        </form>
    </div>

</div>
</div>

</div>
</div>
</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/jquery.slimscroll.min.js"></script>
<script src="../../../public/assets/js/dataTables.bootstrap4.min.js"></script>
<script src="../../../public/assets/plugins/select2/js/select2.min.js"></script>
<script src="../../../public/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>
<script>
$(document).ready(function () {

    $('#product_select').select2({
        placeholder: "Select a product…",
        allowClear: true,
        width: '100%'
    });

    function setStat(id, value) {
        var $el = $('#' + id);
        if (value === '' || value === null || typeof value === 'undefined') {
            $el.text('—').addClass('empty');
        } else {
            $el.text(value).removeClass('empty');
        }
    }

    $('#product_select').on('change', function () {
        var product_id = $(this).val();

        if (product_id) {
            $.ajax({
                url: 'get_prod_details_instock.php',
                type: 'POST',
                data: { product_id: product_id },
                dataType: 'json',
                success: function (data) {
                    setStat('calculation_mode', data.calculation_mode);
                    setStat('weight', data.weight);
                    setStat('size', data.size);
                    setStat('current_stock', data.current_stock);
                }
            });
        } else {
            setStat('calculation_mode', '');
            setStat('weight', '');
            setStat('size', '');
            setStat('current_stock', '');
        }
    });

    // Quantity stepper
    $('.as-stepper').each(function () {
        var $group = $(this);
        var $input = $group.find('input');

        $group.find('.btn-minus').on('click', function () {
            var value = parseInt($input.val()) || 0;
            if (value > 0) $input.val(value - 1);
        });

        $group.find('.btn-plus').on('click', function () {
            var value = parseInt($input.val()) || 0;
            $input.val(value + 1);
        });
    });

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
