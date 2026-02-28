<!-- Location: application/views/admin/menu/create.php -->
<div class="row">
    <div class="col-lg-8 col-md-10 mx-auto">
        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-plus-circle me-2"></i> Create Menu Item
                </h5>
                <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Menus
                </a>
            </div>
            <div class="card-body">
                <?= form_open('admin/menu/create', ['class' => 'needs-validation menu-form', 'novalidate' => true]) ?>

                <!-- Basic Information -->
                <div class="card mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i> Basic Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?= form_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= set_value('name') ?>" required>
                                <div class="invalid-feedback"><?= form_error('name') ?: 'Please enter a name.' ?></div>
                            </div>

                            <div class="col-md-6">
                                <label for="icon" class="form-label">Icon <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i id="icon-preview" class="fas fa-link"></i></span>
                                    <input type="text" class="form-control icon-input <?= form_error('icon') ? 'is-invalid' : '' ?>" id="icon" name="icon" value="<?= set_value('icon', 'fa-link') ?>" required>
                                    <a href="<?= base_url('admin/menu/icons') ?>" class="btn btn-outline-secondary" target="_blank">Browse</a>
                                    <div class="invalid-feedback"><?= form_error('icon') ?: 'Please select an icon.' ?></div>
                                </div>
                                <small class="text-muted">Enter icon class (e.g. fa-folder, fa-link)</small>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label for="url" class="form-label">URL <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?= form_error('url') ? 'is-invalid' : '' ?>" id="url" name="url" value="<?= set_value('url') ?>" required>
                                <div class="invalid-feedback"><?= form_error('url') ?: 'Please enter a URL.' ?></div>
                                <small class="text-muted">Enter relative URL (e.g. admin/dashboard)</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <label for="order_position" class="form-label">Order Position <span class="text-danger">*</span></label>
                                <input type="number" class="form-control <?= form_error('order_position') ? 'is-invalid' : '' ?>" id="order_position" name="order_position" value="<?= set_value('order_position', 0) ?>" required>
                                <div class="invalid-feedback"><?= form_error('order_position') ?: 'Please enter an order position.' ?></div>
                                <small class="text-muted">Lower numbers appear first</small>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mt-4 pt-2">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= set_value('is_active', '1') ? 'checked' : '' ?>>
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
                        <div class="row mb-3">
                            <!-- Container Column -->
                            <div class="col-md-12">
                                <label for="container_id" class="form-label">Container</label>
                                <select class="form-select" id="container_id" name="container_id">
                                    <option value="">-- None --</option>
                                    <?php foreach ($container_options as $id => $name): ?>
                                        <?php if ($id !== ''): ?>
                                            <option value="<?= $id ?>" <?= ($container_id == $id) ? 'selected' : '' ?>><?= $name ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text mt-2">
                                    <small class="text-muted">Select container for this menu item (optional)</small>
                                </div>
                            </div>


                        </div>

                        <!-- Menu Area Row -->
                        <div class="row">
                            <div class="col-md-6">
                                <label for="area_id" class="form-label">Menu Area</label>
                                <select class="form-select" id="area_id" name="area_id">
                                    <option value="">-- None --</option>
                                    <?php foreach ($areas as $area): ?>
                                        <?php $selected = ($area_id == $area->id) ? 'selected' : ''; ?>
                                        <option value="<?= $area->id ?>" <?= $selected ?>>
                                            <?= $area->name ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text mt-2">
                                    <small class="text-muted">Select where in the application menu item will appear</small>
                                </div>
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
                                            <input class="form-check-input" type="checkbox" id="admin_view" name="admin_view" value="1" <?= set_value('admin_view', '1') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="admin_view">Can View</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="admin_add" name="admin_add" value="1" <?= set_value('admin_add', '1') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="admin_add">Can Add</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="admin_edit" name="admin_edit" value="1" <?= set_value('admin_edit', '1') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="admin_edit">Can Edit</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="admin_delete" name="admin_delete" value="1" <?= set_value('admin_delete', '1') ? 'checked' : '' ?>>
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
                                            <input class="form-check-input" type="checkbox" id="student_view" name="student_view" value="1" <?= set_value('student_view', '0') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="student_view">Can View</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="student_add" name="student_add" value="1" <?= set_value('student_add', '0') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="student_add">Can Add</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="student_edit" name="student_edit" value="1" <?= set_value('student_edit', '0') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="student_edit">Can Edit</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="student_delete" name="student_delete" value="1" <?= set_value('student_delete', '0') ? 'checked' : '' ?>>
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
                                            <input class="form-check-input" type="checkbox" id="teacher_view" name="teacher_view" value="1" <?= set_value('teacher_view', '0') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="teacher_view">Can View</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="teacher_add" name="teacher_add" value="1" <?= set_value('teacher_add', '0') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="teacher_add">Can Add</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="teacher_edit" name="teacher_edit" value="1" <?= set_value('teacher_edit', '0') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="teacher_edit">Can Edit</label>
                                        </div>
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="teacher_delete" name="teacher_delete" value="1" <?= set_value('teacher_delete', '0') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="teacher_delete">Can Delete</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-1"></i> Create Menu Item
                    </button>
                </div>

                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Container/Parent toggle logic
        const containerSelect = document.getElementById('container_id');
        const parentSelect = document.getElementById('parent_id');
        const parentSelection = document.getElementById('parent-selection');

        if (containerSelect && parentSelect && parentSelection) {
            // Initial state
            if (containerSelect.value) {
                parentSelect.value = '';
                parentSelect.disabled = true;
                parentSelection.classList.add('opacity-50');
            }

            // On container change
            containerSelect.addEventListener('change', function() {
                if (this.value) {
                    parentSelect.value = '';
                    parentSelect.disabled = true;
                    parentSelection.classList.add('opacity-50');
                } else {
                    parentSelect.disabled = false;
                    parentSelection.classList.remove('opacity-50');
                }
            });

            // On parent change
            parentSelect.addEventListener('change', function() {
                if (this.value && !parentSelect.disabled) {
                    containerSelect.value = '';
                    containerSelect.disabled = true;
                } else if (!parentSelect.disabled) {
                    containerSelect.disabled = false;
                }
            });
        }

    });
</script>