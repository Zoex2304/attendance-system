<!-- Location: application/views/admin/menu/area/index.php -->
<div class="container-fluid px-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="d-flex align-items-center">
                <h1 class="h3 mb-0 text-gray-800 me-4"><i class="fas fa-sitemap me-2"></i> Menu Areas</h1>
                <a href="<?= base_url('admin/menu/create_area') ?>" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-1"></i> Create New Area
                </a>
            </div>
        </div>
        <div class="col-md-4 d-flex justify-content-md-end mt-3 mt-md-0">
            <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Menu Manager
            </a>
        </div>
    </div>

    <!-- Area Description Card -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle fa-2x text-info me-3"></i>
                </div>
                <div>
                    <h5 class="card-title">What are Menu Areas?</h5>
                    <p class="card-text">Menu areas represent different sections of your application such as Admin, Student, or Teacher areas. They help organize your menus by grouping them into logical sections.</p>
                    <p class="card-text mb-0">Each area has a name, URL prefix, and an icon. The URL prefix will be automatically prepended to menu URLs in that area.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Areas List -->
    <div class="card shadow-sm mb-4">
        <div class="card-header py-3 bg-white">
            <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-list me-1"></i> Menu Areas</h6>
        </div>
        <div class="card-body">
            <?php if (empty($areas)): ?>
                <div class="empty-state-container">
                    <div class="empty-state-icon">
                        <i class="fas fa-sitemap"></i>
                    </div>
                    <h4 class="text-muted mb-3">No Menu Areas Found</h4>
                    <p class="text-muted mb-4">You haven't created any menu areas yet. Areas help organize your menus into logical sections.</p>
                    <a href="<?= base_url('admin/menu/create_area') ?>" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Create Your First Menu Area
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="50">#</th>
                                <th>Name</th>
                                <th>Prefix</th>
                                <th>Icon</th>
                                <th width="80">Order</th>
                                <th width="100">Status</th>
                                <th width="150">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($areas as $index => $area): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <i class="fas <?= $area->icon ?> me-2 text-muted"></i>
                                        <?= $area->name ?>
                                    </td>
                                    <td><code><?= $area->prefix ?></code></td>
                                    <td><code><?= $area->icon ?></code></td>
                                    <td><?= $area->order_position ?></td>
                                    <td>
                                        <?php if ($area->is_active): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/menu/edit_area/' . $area->id) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/menu/toggle_area_status/' . $area->id) ?>" class="btn btn-sm btn-outline-<?= $area->is_active ? 'warning' : 'success' ?>" title="<?= $area->is_active ? 'Deactivate' : 'Activate' ?>">
                                                <i class="fas fa-<?= $area->is_active ? 'eye-slash' : 'eye' ?>"></i>
                                            </a>
                                            <a href="<?= base_url('admin/menu/delete_area/' . $area->id) ?>" class="btn btn-sm btn-outline-danger delete-confirm" title="Delete" data-name="<?= $area->name ?>" data-type="area">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i> Confirm Delete
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete the area "<strong id="deleteItemName">this area</strong>"?
                <div class="alert alert-warning mt-2">
                    <i class="fas fa-exclamation-triangle me-1"></i> Deleting an area is only possible if there are no menus or containers assigned to it.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDelete" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Delete confirmation
        const deleteButtons = document.querySelectorAll('.delete-confirm');
        const confirmDeleteBtn = document.getElementById('confirmDelete');

        if (deleteButtons.length && confirmDeleteBtn) {
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const url = this.getAttribute('href');
                    const name = this.dataset.name || 'this area';
                    
                    // Set area name in modal
                    document.getElementById('deleteItemName').textContent = name;
                    
                    // Set confirm button URL
                    confirmDeleteBtn.setAttribute('href', url);
                    
                    // Show modal
                    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
                    deleteModal.show();
                });
            });
        }
    });
</script>