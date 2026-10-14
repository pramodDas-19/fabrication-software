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

<div id="categoryFeedback" aria-live="polite"></div>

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

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>

<script>
$(document).ready(function() {
    loadCategories();
});

function escapeAttr(str) {
    return String(str ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function loadCategories() {
    $.getJSON('/api/get_categories.php', function(res) {
        if (res.status !== 'success') {
            $('#categoryTree').html('<div class="alert alert-danger">' + (res.message || 'Failed to load categories.') + '</div>');
            return;
        }

        const categories = res.data || [];
        if (categories.length === 0) {
            $('#categoryTree').html('<div class="alert alert-info">No categories yet. Click \'Add Category\' to create your first one.</div>');
            return;
        }

        let html = '';
        categories.forEach(category => {
            let subHtml = '';
            (category.subcategories || []).forEach(sub => {
                subHtml += `
                    <div class="subcategory-item">
                        <div class="subcategory-name">${escapeHtml(sub.name)}</div>
                        <div style="font-size: 11px; color: #666; margin: 4px 0;">${escapeHtml(sub.description)}</div>
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-secondary" onclick="openEditSubcategoryModal(${sub.id}, '${escapeAttr(sub.name)}', '${escapeAttr(sub.description)}', '${escapeAttr(category.name)}')">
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
                <div class="category-item">
                    <div class="category-name">${escapeHtml(category.name)}</div>
                    <div style="font-size: 12px; color: #666; margin: 4px 0;">${escapeHtml(category.description)}</div>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-info" onclick="openSubcategoryModal(${category.id}, '${escapeAttr(category.name)}')">
                            <i class="fas fa-plus"></i> Add Sub-Category
                        </button>
                        <button class="btn btn-sm btn-secondary" onclick="openEditCategoryModal(${category.id}, '${escapeAttr(category.name)}', '${escapeAttr(category.description)}')">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteCategory(${category.id})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                    <div class="category-tree">${subHtml}</div>
                </div>
            `;
        });

        $('#categoryTree').html(html);
        feather.replace();
    }).fail(function() {
        $('#categoryTree').html('<div class="alert alert-danger">Network error loading categories.</div>');
    });
}

function openSubcategoryModal(categoryId, categoryName) {
    $('#subcategoryCategoryId').val(categoryId);
    $('#parentCategoryName').val(categoryName);
    $('#subcategoryForm')[0].reset();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('subcategoryModal')).show();
}

function openEditCategoryModal(categoryId, categoryName, description) {
    $('#editCategoryId').val(categoryId);
    $('#editCategoryName').val(categoryName);
    $('#editCategoryDescription').val(description);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('editCategoryModal')).show();
}

function openEditSubcategoryModal(subcategoryId, subcategoryName, description, parentCategoryName) {
    $('#editSubcategoryId').val(subcategoryId);
    $('#editSubcategoryName').val(subcategoryName);
    $('#editSubcategoryDescription').val(description);
    $('#editParentCategoryName').val(parentCategoryName);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('editSubcategoryModal')).show();
}

function saveCategory() {
    if (!$('#categoryForm')[0].reportValidity()) {
        return;
    }
    const formData = $('#categoryForm').serialize();
    $.post('/api/save_category.php', formData, function(res) {
        if (res.status === 'success') {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('categoryModal')).hide();
            $('#categoryForm')[0].reset();
            loadCategories();
            const feedback = $('<div class="alert alert-success alert-dismissible fade show" role="alert"></div>')
                .text(res.message || 'Category added successfully.');
            feedback.append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');
            $('#categoryFeedback').empty().append(feedback);
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to save category.');
    });
}

function saveSubcategory() {
    if (!$('#subcategoryForm')[0].reportValidity()) {
        return;
    }
    const formData = $('#subcategoryForm').serialize();
    $.post('/api/save_subcategory.php', formData, function(res) {
        if (res.status === 'success') {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('subcategoryModal')).hide();
            loadCategories();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to save sub-category.');
    });
}

function updateCategory() {
    if (!$('#editCategoryForm')[0].reportValidity()) {
        return;
    }
    const formData = $('#editCategoryForm').serialize();
    $.post('/api/update_category.php', formData, function(res) {
        if (res.status === 'success') {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editCategoryModal')).hide();
            loadCategories();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to update category.');
    });
}

function updateSubcategory() {
    if (!$('#editSubcategoryForm')[0].reportValidity()) {
        return;
    }
    const formData = $('#editSubcategoryForm').serialize();
    $.post('/api/update_subcategory.php', formData, function(res) {
        if (res.status === 'success') {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editSubcategoryModal')).hide();
            loadCategories();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to update sub-category.');
    });
}

function deleteCategory(categoryId) {
    if (!confirm('Are you sure you want to delete this category? All sub-categories will also be deleted.')) {
        return;
    }
    $.post('/api/delete_category.php', { category_id: categoryId }, function(res) {
        if (res.status === 'success') {
            loadCategories();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to delete category.');
    });
}

function deleteSubcategory(subcategoryId) {
    if (!confirm('Are you sure you want to delete this sub-category?')) {
        return;
    }
    $.post('/api/delete_subcategory.php', { subcategory_id: subcategoryId }, function(res) {
        if (res.status === 'success') {
            loadCategories();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to delete sub-category.');
    });
}
</script>
</body>
</html>
