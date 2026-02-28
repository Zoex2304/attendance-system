<!-- Location: application/views/admin/menu/edit.php -->
<div class="container-fluid px-4">
    <div class="row">
        <div class="col-lg-8 col-md-10 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i> Edit Menu Item: <?= $menu->name ?>
                    </h5>
                    <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Menu Manager
                    </a>
                </div>
                <div class="card-body">
                    <?= form_open('admin/menu/edit/' . $menu->id, ['class' => 'needs-validation menu-form', 'novalidate' => true]) ?>

                    <!-- Basic Information -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i> Basic Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= form_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= set_value('name', $menu->name) ?>" required>
                                    <div class="invalid-feedback"><?= form_error('name') ?: 'Please enter a name.' ?></div>
                                </div>

                                <div class="col-md-6">
                                    <label for="icon" class="form-label">Icon <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i id="icon-preview" class="fas <?= $menu->icon ?>"></i></span>
                                        <input type="text" class="form-control icon-input <?= form_error('icon') ? 'is-invalid' : '' ?>" id="icon" name="icon" value="<?= set_value('icon', $menu->icon) ?>" required>
                                        <a href="<?= base_url('admin/menu/icons') ?>" class="btn btn-outline-secondary" target="_blank">Browse</a>
                                        <div class="invalid-feedback"><?= form_error('icon') ?: 'Please select an icon.' ?></div>
                                    </div>
                                    <small class="text-muted">Enter icon class (e.g. fa-folder, fa-link)</small>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="url" class="form-label">URL <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= form_error('url') ? 'is-invalid' : '' ?>" id="url" name="url" value="<?= set_value('url', $menu->url) ?>" required>
                                    <div class="invalid-feedback"><?= form_error('url') ?: 'Please enter a URL.' ?></div>
                                    <small class="text-muted">Enter relative URL (e.g. admin/dashboard)</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <label for="order_position" class="form-label">Order Position <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control <?= form_error('order_position') ? 'is-invalid' : '' ?>" id="order_position" name="order_position" value="<?= set_value('order_position', $menu->order_position) ?>" required>
                                    <div class="invalid-feedback"><?= form_error('order_position') ?: 'Please enter an order position.' ?></div>
                                    <small class="text-muted">Lower numbers appear first</small>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mt-4 pt-2">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= set_value('is_active', $menu->is_active) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="is_active">Active</label>
                                        <small class="d-block text-muted">Enable this item to be visible</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Organization -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-sitemap me-2"></i> Organization</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            // Check if this is an independent menu (not in a container)
                            $is_independent = empty($menu->container_id);
                            ?>

                            <?php if (!$is_independent): ?>
                                <!-- Container dropdown only shown for non-independent menu items -->
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label for="container_id" class="form-label">Container</label>
                                        <select class="form-select" id="container_id" name="container_id">
                                            <option value="">-- None --</option>
                                            <?php foreach ($container_options as $id => $name): ?>
                                                <?php if ($id !== ''): ?>
                                                    <?php
                                                    // Convert both to string to avoid type comparison issues
                                                    $container_id_string = (string)$menu->container_id;
                                                    $option_id_string = (string)$id;
                                                    $selected = ($container_id_string === $option_id_string) ? 'selected' : '';
                                                    ?>
                                                    <option value="<?= $id ?>" <?= $selected ?>><?= $name ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text mt-2">
                                            <small class="text-muted">Select container for this menu item (optional)</small>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i> This is an independent menu item that's not part of any container.
                                    <input type="hidden" name="container_id" value="">
                                </div>
                            <?php endif; ?>

                            <!-- Menu Area Row -->
                            <div class="row">
                                <div class="col-md-12">
                                    <label for="area_id" class="form-label">Menu Area</label>
                                    <?php if (empty($areas)): ?>
                                        <div class="empty-state-container p-4 text-center border rounded mb-3">
                                            <i class="fas fa-sitemap text-muted mb-2" style="font-size: 2.5rem; opacity: 0.6;"></i>
                                            <p class="mb-3">No Menu Areas available yet.</p>
                                            <a href="<?= base_url('admin/menu/create_area') ?>" class="btn btn-primary">
                                                <i class="fas fa-plus-circle me-1"></i> Create Menu Area
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <select class="form-select" id="area_id" name="area_id">
                                            <option value="">-- None --</option>
                                            <?php foreach ($areas as $area): ?>
                                                <?php $selected = (set_value('area_id', $menu->area_id) == $area->id) ? 'selected' : ''; ?>
                                                <option value="<?= $area->id ?>" <?= $selected ?>>
                                                    <?= $area->name ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text mt-2">
                                            <small class="text-muted">Select where in the application menu item will appear</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Permissions -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-shield-alt me-2"></i> Permissions</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card h-100 border-primary">
                                        <div class="card-header bg-primary text-white">
                                            <h6 class="card-title mb-0"><i class="fas fa-user-shield me-2"></i> Admin</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="admin_view" name="admin_view" value="1" <?= isset($menu->permissions['admin']['view']) && $menu->permissions['admin']['view'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="admin_view">Can View</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="admin_add" name="admin_add" value="1" <?= isset($menu->permissions['admin']['add']) && $menu->permissions['admin']['add'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="admin_add">Can Add</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="admin_edit" name="admin_edit" value="1" <?= isset($menu->permissions['admin']['edit']) && $menu->permissions['admin']['edit'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="admin_edit">Can Edit</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="admin_delete" name="admin_delete" value="1" <?= isset($menu->permissions['admin']['delete']) && $menu->permissions['admin']['delete'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="admin_delete">Can Delete</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="card h-100 border-success">
                                        <div class="card-header bg-success text-white">
                                            <h6 class="card-title mb-0"><i class="fas fa-user-graduate me-2"></i> Student</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="student_view" name="student_view" value="1" <?= isset($menu->permissions['student']['view']) && $menu->permissions['student']['view'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="student_view">Can View</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="student_add" name="student_add" value="1" <?= isset($menu->permissions['student']['add']) && $menu->permissions['student']['add'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="student_add">Can Add</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="student_edit" name="student_edit" value="1" <?= isset($menu->permissions['student']['edit']) && $menu->permissions['student']['edit'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="student_edit">Can Edit</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="student_delete" name="student_delete" value="1" <?= isset($menu->permissions['student']['delete']) && $menu->permissions['student']['delete'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="student_delete">Can Delete</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="card h-100 border-info">
                                        <div class="card-header bg-info text-white">
                                            <h6 class="card-title mb-0"><i class="fas fa-chalkboard-teacher me-2"></i> Teacher</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="teacher_view" name="teacher_view" value="1" <?= isset($menu->permissions['teacher']['view']) && $menu->permissions['teacher']['view'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="teacher_view">Can View</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="teacher_add" name="teacher_add" value="1" <?= isset($menu->permissions['teacher']['add']) && $menu->permissions['teacher']['add'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="teacher_add">Can Add</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="teacher_edit" name="teacher_edit" value="1" <?= isset($menu->permissions['teacher']['edit']) && $menu->permissions['teacher']['edit'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="teacher_edit">Can Edit</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="teacher_delete" name="teacher_delete" value="1" <?= isset($menu->permissions['teacher']['delete']) && $menu->permissions['teacher']['delete'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="teacher_delete">Can Delete</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($menu->menu_items)): ?>
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-list me-2"></i> Menu Items</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Name</th>
                                                <th>URL</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($menu->menu_items as $child): ?>
                                                <tr>
                                                    <td><i class="fas <?= $child->icon ?> me-2 text-muted"></i> <?= $child->name ?></td>
                                                    <td><code><?= $child->url ?></code></td>
                                                    <td>
                                                        <?php if ($child->is_active): ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Inactive</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="<?= base_url('admin/menu/edit/' . $child->id) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="<?= base_url('admin/menu/delete/' . $child->id) ?>" class="btn btn-sm btn-outline-danger delete-confirm" title="Delete" data-name="<?= $child->name ?>">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-3">
                                    <a href="<?= base_url('admin/menu/create?container_id=' . $menu->id) ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-plus-circle me-1"></i> Add More Menu Items
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-1"></i> Update Menu Item
                        </button>
                    </div>

                    <?= form_close() ?>
                </div>
            </div>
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
                Are you sure you want to delete <strong id="deleteItemName">this menu item</strong>? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDelete" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<!-- Script for icon preview -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Icon preview
        const iconInput = document.getElementById('icon');
        const iconPreview = document.getElementById('icon-preview');

        if (iconInput && iconPreview) {
            iconInput.addEventListener('input', function() {
                // Remove any existing icon classes
                iconPreview.className = '';
                // Add the fas prefix and the new icon class
                iconPreview.classList.add('fas');
                // Handle if input value already includes fa- or not
                const iconClass = this.value.startsWith('fa-') ? this.value : 'fa-' + this.value;
                iconPreview.classList.add(iconClass);
            });
        }

        // Delete confirmation
        const deleteButtons = document.querySelectorAll('.delete-confirm');
        const confirmDeleteBtn = document.getElementById('confirmDelete');

        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();

                const url = this.getAttribute('href');
                const name = this.dataset.name || 'this item';

                // Set item name in modal
                document.getElementById('deleteItemName').textContent = name;

                // Set confirm button URL
                confirmDeleteBtn.setAttribute('href', url);

                // Show modal
                const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
                deleteModal.show();
            });
        });
    });
</script>