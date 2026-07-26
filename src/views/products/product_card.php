<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

// Get product ID from URL parameter
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .product-card-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 20px;
    }

    .product-card {
        background: white;
        border-radius: 16px;
        border: 2px solid #e9ecef;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
    }

    .product-card-header {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
        padding: 24px 32px;
        position: relative;
    }

    .product-card-header h1 {
        font-size: 28px;
        font-weight: 700;
        margin: 0 0 8px 0;
    }

    .product-breadcrumb {
        font-size: 14px;
        opacity: 0.9;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .product-breadcrumb span {
        color: rgba(255,255,255,0.7);
    }

    .product-breadcrumb a {
        color: white;
        text-decoration: none;
        font-weight: 600;
    }

    .product-breadcrumb a:hover {
        text-decoration: underline;
    }

    .product-card-body {
        padding: 32px;
    }

    .product-info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
        margin-bottom: 24px;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .info-label {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6c757d;
    }

    .info-value {
        font-size: 16px;
        font-weight: 600;
        color: #2c3e50;
    }

    .info-value.highlight {
        color: #1E5AA8;
        font-size: 18px;
    }

    .info-value.price {
        color: #27ae60;
        font-size: 20px;
    }

    .product-description {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 24px;
        border-left: 4px solid #1E5AA8;
    }

    .product-description h3 {
        font-size: 16px;
        font-weight: 700;
        color: #1E5AA8;
        margin: 0 0 12px 0;
    }

    .product-description p {
        font-size: 14px;
        color: #495057;
        line-height: 1.6;
        margin: 0;
    }

    .specifications-box {
        background: #ebf5fb;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 24px;
        border: 1px solid #5dade2;
    }

    .specifications-box h3 {
        font-size: 16px;
        font-weight: 700;
        color: #1a5276;
        margin: 0 0 12px 0;
    }

    .specifications-box p {
        font-size: 14px;
        color: #2c3e50;
        line-height: 1.6;
        margin: 0;
    }

    .instructions-box {
        background: #fcf3cf;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 24px;
        border: 1px solid #f39c12;
    }

    .instructions-box h3 {
        font-size: 16px;
        font-weight: 700;
        color: #856404;
        margin: 0 0 12px 0;
    }

    .instructions-box p {
        font-size: 14px;
        color: #856404;
        line-height: 1.6;
        margin: 0;
    }

    .inventory-status {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #d4efdf;
        border-radius: 8px;
        padding: 16px 20px;
        margin-bottom: 24px;
        border: 1px solid #27ae60;
    }

    .inventory-status-icon {
        width: 48px;
        height: 48px;
        background: #27ae60;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
    }

    .inventory-status-info {
        flex: 1;
    }

    .inventory-status-info h3 {
        font-size: 16px;
        font-weight: 700;
        color: #27ae60;
        margin: 0 0 4px 0;
    }

    .inventory-status-info p {
        font-size: 13px;
        color: #1e8449;
        margin: 0;
    }

    .location-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: 600;
    }

    .location-badge svg {
        width: 16px;
        height: 16px;
    }

    .action-buttons {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        padding-top: 24px;
        border-top: 1px solid #e9ecef;
    }

    .btn {
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-primary {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 90, 168, 0.3);
    }

    .btn-secondary {
        background: white;
        color: #666;
        border: 1px solid #dee2e6;
    }

    .btn-secondary:hover {
        background: #f8f9fa;
        border-color: #adb5bd;
    }

    .product-image {
        width: 100%;
        max-width: 300px;
        height: auto;
        border-radius: 8px;
        border: 2px solid #e9ecef;
        margin-bottom: 20px;
    }

    @media (max-width: 768px) {
        .product-info-grid {
            grid-template-columns: 1fr;
        }
        .product-card-header {
            padding: 20px 24px;
        }
        .product-card-body {
            padding: 24px;
        }
    }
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
        <h4>Product Card</h4>
        <h6>View complete product information</h6>
    </div>
    <div class="page-btn">
        <a href="productlist.php" class="btn btn-secondary">
            <img src="<?= $assets_path ?>img/icons/arrow-left.svg" alt="img" class="me-1">Back to List
        </a>
    </div>
</div>

<div class="product-card-container">
    <div class="product-card">
        
        <!-- Header -->
        <div class="product-card-header">
            <h1>MS CHANNEL 100x50mm</h1>
            <div class="product-breadcrumb">
                <a href="#">Structural Steel</a>
                <span>›</span>
                <a href="#">Channels</a>
                <span>›</span>
                <span>MS CHANNEL 100x50mm</span>
            </div>
        </div>

        <!-- Body -->
        <div class="product-card-body">
            
            <!-- Inventory Status -->
            <div class="inventory-status">
                <div class="inventory-status-icon">📦</div>
                <div class="inventory-status-info">
                    <h3>In Stock: 120 Pieces</h3>
                    <p>Total: 720 meters available</p>
                </div>
                <div class="location-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    A3 (Steel Yard East)
                </div>
            </div>

            <!-- Product Information Grid -->
            <div class="product-info-grid">
                <div class="info-item">
                    <span class="info-label">Measurement Method</span>
                    <span class="info-value highlight">Per Running Meter</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Standard Size</span>
                    <span class="info-value">6.0 Meters</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Weight per Piece</span>
                    <span class="info-value">57.0 kg</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Current Price</span>
                    <span class="info-value price">₹4,500 per Piece</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Brand</span>
                    <span class="info-value">Tata Steel</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Quality / Grade</span>
                    <span class="info-value">IS 2062 Grade E250</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Colour</span>
                    <span class="info-value">Black (Hot Rolled)</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Product Size</span>
                    <span class="info-value">100x50mm</span>
                </div>
            </div>

            <!-- Description -->
            <div class="product-description">
                <h3>Description</h3>
                <p>Premium hot-rolled structural steel channel suitable for construction, fabrication, and industrial applications. Manufactured to IS 2062 standards ensuring high quality and durability. Ideal for building frames, supports, and structural frameworks.</p>
            </div>

            <!-- Specifications -->
            <div class="specifications-box">
                <h3>Specifications</h3>
                <p>IS 2062 Grade E250, Hot Rolled, Surface: Black, Tolerance: As per IS 1852, Length: 6.0 meters ± 10mm, Web Thickness: 5mm, Flange Thickness: 8mm</p>
            </div>

            <!-- Ordering Instructions -->
            <div class="instructions-box">
                <h3>Ordering Instructions</h3>
                <p>Must order in bundles of 5 pieces. Minimum order quantity: 10 pieces. Custom lengths available on request (subject to minimum quantity requirements).</p>
            </div>

            <!-- Delivery Instructions -->
            <div class="instructions-box" style="background: #d4efdf; border-color: #27ae60;">
                <h3 style="color: #1e8449;">Delivery Instructions</h3>
                <p style="color: #1e8449;">Requires crane unloading for full truckloads. Handle with appropriate lifting equipment. Store in dry conditions to prevent corrosion. Stack horizontally with proper support.</p>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="update_product.php?id=<?= $product_id ?>" class="btn btn-secondary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    Edit Product
                </a>
                <a href="#" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 5v14M5 12h14"></path>
                    </svg>
                    Add Stock
                </a>
            </div>

        </div>
    </div>
</div>

</div>
</div>
</div>

<script src="<?= $assets_path ?>js/jquery-3.6.0.min.js"></script>
<script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script>
<script src="<?= $assets_path ?>js/feather.min.js"></script>
<script src="<?= $assets_path ?>js/jquery.slimscroll.min.js"></script>
<script src="<?= $assets_path ?>js/script.js"></script>

<script>
$(document).ready(function() {
    feather.replace();
});
</script>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
