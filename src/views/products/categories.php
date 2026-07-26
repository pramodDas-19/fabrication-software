<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .category-tree {
        border-left: 2px solid #e0e0e0;
        margin-left: 20px;
        padding-left: 20px;
    }
    .category-item {
        padding: 12px 16px;
        margin: 8px 0;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
    }
    .category-item:hover {
        background: #e9ecef;
        border-color: #dee2e6;
    }
    .category-name {
        font-weight: 600;
        color: #1a5276;
        font-size: 14px;
    }
    .subcategory-item {
        margin-left: 24px;
        padding: 8px 12px;
        background: #ffffff;
        border-radius: 6px;
        border: 1px solid #dee2e6;
        margin-top: 6px;
    }
    .subcategory-name {
        font-weight: 500;
        color: #5dade2;
        font-size: 13px;
    }
    .action-buttons {
        display: flex;
        gap: 8px;
        margin-top: 8px;
    }
    .btn-sm {
        padding: 4px 10px;
        font-size: 12px;
    }
    .modal-header {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
    }
    .modal-title {
        color: white;
    }
    .close {
        color: white;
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
        <h4>Categories & Sub-Categories</h4>
        <h6>Manage your product hierarchy</h6>
    </div>
    <div class="page-btn">
        <button class="btn btn-added" data-bs-toggle="modal" data-bs-target="#categoryModal">
            <img src="<?= $assets_path ?>img/icons/plus.svg" alt="img" class="me-1">Add Category
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div id="categoryTree">
            <!-- Categories will be loaded here -->
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
</div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Category</h5>
                <button type="button" class="btn-close close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="categoryForm">
                    <div class="form-group">
                        <label>Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="category_name" class="form-control" required>
                    </div>
                    <div class="form-group mt-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-submit" onclick="saveCategory()">Save Category</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Sub-Category Modal -->
<div class="modal fade" id="subcategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Sub-Category</h5>
                <button type="button" class="btn-close close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="subcategoryForm">
                    <input type="hidden" name="category_id" id="subcategoryCategoryId">
                    <div class="form-group">
                        <label>Parent Category</label>
                        <input type="text" id="parentCategoryName" class="form-control" readonly>
                    </div>
                    <div class="form-group mt-3">
                        <label>Sub-Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="subcategory_name" class="form-control" required>
                    </div>
                    <div class="form-group mt-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-submit" onclick="saveSubcategory()">Save Sub-Category</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="btn-close close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editCategoryForm">
                    <input type="hidden" name="category_id" id="editCategoryId">
                    <div class="form-group">
                        <label>Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="category_name" id="editCategoryName" class="form-control" required>
                    </div>
                    <div class="form-group mt-3">
                        <label>Description</label>
                        <textarea name="description" id="editCategoryDescription" class="form-control" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-submit" onclick="updateCategory()">Update Category</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Sub-Category Modal -->
<div class="modal fade" id="editSubcategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Sub-Category</h5>
                <button type="button" class="btn-close close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editSubcategoryForm">
                    <input type="hidden" name="subcategory_id" id="editSubcategoryId">
                    <div class="form-group">
                        <label>Parent Category</label>
                        <input type="text" id="editParentCategoryName" class="form-control" readonly>
                    </div>
                    <div class="form-group mt-3">
                        <label>Sub-Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="subcategory_name" id="editSubcategoryName" class="form-control" required>
                    </div>
                    <div class="form-group mt-3">
                        <label>Description</label>
                        <textarea name="description" id="editSubcategoryDescription" class="form-control" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-submit" onclick="updateSubcategory()">Update Sub-Category</button>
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
    loadCategories();
});

function loadCategories() {
    // For frontend demo, show static data
    // In production, this would be an AJAX call to fetch categories from backend
    const categories = [
        {
            id: 1,
            name: 'Structural Steel',
            description: 'Steel beams, channels, angles, and structural sections',
            subcategories: [
                { id: 11, name: 'Channels', description: 'C-channels and U-channels' },
                { id: 12, name: 'Angles', description: 'Equal and unequal angles' },
                { id: 13, name: 'Beams', description: 'I-beams and H-beams' }
            ]
        },
        {
            id: 2,
            name: 'Pipes & Tubes',
            description: 'Steel pipes, tubes, and hollow sections',
            subcategories: [
                { id: 21, name: 'Mild Steel Pipes', description: 'MS pipes for general purpose' },
                { id: 22, name: 'Seamless Pipes', description: 'High-pressure seamless pipes' },
                { id: 23, name: 'Hollow Sections', description: 'Square and rectangular hollow sections' }
            ]
        },
        {
            id: 3,
            name: 'Fasteners',
            description: 'Bolts, nuts, screws, and other fastening hardware',
            subcategories: [
                { id: 31, name: 'Bolts', description: 'Hex bolts, carriage bolts, etc.' },
                { id: 32, name: 'Nuts', description: 'Hex nuts, lock nuts, wing nuts' },
                { id: 33, name: 'Screws', description: 'Machine screws, self-tapping screws' }
            ]
        },
        {
            id: 4,
            name: 'Flat Sheets',
            description: 'Steel sheets, plates, and coils',
            subcategories: [
                { id: 41, name: 'Chequered Plates', description: 'Patterned steel plates' },
                { id: 42, name: 'Galvanized Sheets', description: 'GI sheets for roofing' },
                { id: 43, name: 'Cold Rolled Sheets', description: 'CR sheets and coils' }
            ]
        }
    ];

    let html = '';
    categories.forEach(category => {
        html += `
            <div class="category-item">
                <div class="category-name">${category.name}</div>
                <div style="font-size: 12px; color: #666; margin: 4px 0;">${category.description}</div>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-info" onclick="openSubcategoryModal(${category.id}, '${category.name}')">
                        <i class="fas fa-plus"></i> Add Sub-Category
                    </button>
                    <button class="btn btn-sm btn-secondary" onclick="openEditCategoryModal(${category.id}, '${category.name}', '${category.description}')">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteCategory(${category.id})">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
                <div class="category-tree">
        `;
        
        category.subcategories.forEach(sub => {
            html += `
                <div class="subcategory-item">
                    <div class="subcategory-name">${sub.name}</div>
                    <div style="font-size: 11px; color: #666; margin: 4px 0;">${sub.description}</div>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-secondary" onclick="openEditSubcategoryModal(${sub.id}, '${sub.name}', '${sub.description}', '${category.name}')">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteSubcategory(${sub.id})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            `;
        });
        
        html += `
                </div>
            </div>
        `;
    });

    $('#categoryTree').html(html);
    feather.replace();
}

function openSubcategoryModal(categoryId, categoryName) {
    $('#subcategoryCategoryId').val(categoryId);
    $('#parentCategoryName').val(categoryName);
    $('#subcategoryForm')[0].reset();
    $('#subcategoryModal').modal('show');
}

function openEditCategoryModal(categoryId, categoryName, description) {
    $('#editCategoryId').val(categoryId);
    $('#editCategoryName').val(categoryName);
    $('#editCategoryDescription').val(description);
    $('#editCategoryModal').modal('show');
}

function openEditSubcategoryModal(subcategoryId, subcategoryName, description, parentCategoryName) {
    $('#editSubcategoryId').val(subcategoryId);
    $('#editSubcategoryName').val(subcategoryName);
    $('#editSubcategoryDescription').val(description);
    $('#editParentCategoryName').val(parentCategoryName);
    $('#editSubcategoryModal').modal('show');
}

function saveCategory() {
    // Frontend demo - in production, this would be an AJAX call
    const formData = $('#categoryForm').serialize();
    console.log('Saving category:', formData);
    alert('Category saved successfully (frontend demo)');
    $('#categoryModal').modal('hide');
    loadCategories();
}

function saveSubcategory() {
    // Frontend demo - in production, this would be an AJAX call
    const formData = $('#subcategoryForm').serialize();
    console.log('Saving subcategory:', formData);
    alert('Sub-Category saved successfully (frontend demo)');
    $('#subcategoryModal').modal('hide');
    loadCategories();
}

function updateCategory() {
    // Frontend demo - in production, this would be an AJAX call
    const formData = $('#editCategoryForm').serialize();
    console.log('Updating category:', formData);
    alert('Category updated successfully (frontend demo)');
    $('#editCategoryModal').modal('hide');
    loadCategories();
}

function updateSubcategory() {
    // Frontend demo - in production, this would be an AJAX call
    const formData = $('#editSubcategoryForm').serialize();
    console.log('Updating subcategory:', formData);
    alert('Sub-Category updated successfully (frontend demo)');
    $('#editSubcategoryModal').modal('hide');
    loadCategories();
}

function deleteCategory(categoryId) {
    if (confirm('Are you sure you want to delete this category? All sub-categories will also be deleted.')) {
        console.log('Deleting category:', categoryId);
        alert('Category deleted successfully (frontend demo)');
        loadCategories();
    }
}

function deleteSubcategory(subcategoryId) {
    if (confirm('Are you sure you want to delete this sub-category?')) {
        console.log('Deleting subcategory:', subcategoryId);
        alert('Sub-Category deleted successfully (frontend demo)');
        loadCategories();
    }
}
</script>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
