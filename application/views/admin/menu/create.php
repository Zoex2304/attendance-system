<!-- Location: application/views/admin/menu/create.php -->
<div class="container-fluid px-4">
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
                                <div class="col-md-12">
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
                            <?php
                            // Check if this is explicitly set to be an independent menu item
                            $is_independent = isset($_GET['is_independent']) && $_GET['is_independent'] == 1;
                            ?>

                            <?php if (!$is_independent): ?>
                                <div class="row mb-3">
                                    <!-- Container Column -->
                                    <div class="col-md-12">
                                        <label for="container_id" class="form-label">Container</label>
                                        <?php if (empty($container_options) || count($container_options) <= 1): ?>
                                            <div class="empty-state-container p-4 text-center border rounded mb-3">
                                                <i class="fas fa-folder text-muted mb-2" style="font-size: 2.5rem; opacity: 0.6;"></i>
                                                <p class="mb-3">No containers available yet.</p>
                                                <a href="<?= base_url('admin/container/create') ?>" class="btn btn-primary">
                                                    <i class="fas fa-folder-plus me-1"></i> Create Container
                                                </a>
                                            </div>
                                            <input type="hidden" name="container_id" value="">
                                        <?php else: ?>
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
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i> This menu item will be created as an independent link (not part of any container).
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
                                            <p class="mb-3">No menu areas available yet.</p>
                                            <a href="<?= base_url('admin/menu/create_area') ?>" class="btn btn-primary">
                                                <i class="fas fa-plus-circle me-1"></i> Create Menu Area
                                            </a>
                                        </div>
                                    <?php else: ?>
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
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-set permissions based on area selection
        const areaSelect = document.getElementById('area_id');
        const adminViewCheck = document.getElementById('admin_view');
        const studentViewCheck = document.getElementById('student_view');
        const teacherViewCheck = document.getElementById('teacher_view');

        // Function to set permissions based on area name
        function setPermissionsBasedOnArea(areaName) {
            // Reset all permissions
            const adminChecks = document.querySelectorAll('input[id^="admin_"]');
            const studentChecks = document.querySelectorAll('input[id^="student_"]');
            const teacherChecks = document.querySelectorAll('input[id^="teacher_"]');

            // Uncheck all by default
            adminChecks.forEach(check => check.checked = false);
            studentChecks.forEach(check => check.checked = false);
            teacherChecks.forEach(check => check.checked = false);

            // Set permissions based on area prefix
            if (areaName && areaName.toLowerCase().includes('admin')) {
                // Admin area - only admins have access
                adminChecks.forEach(check => check.checked = true);
            } else if (areaName && areaName.toLowerCase().includes('teacher')) {
                // Teacher area - teachers and admins have access
                adminChecks.forEach(check => check.checked = true);
                teacherChecks.forEach(check => check.checked = true);
            } else if (areaName && areaName.toLowerCase().includes('student')) {
                // Student area - students and admins have access
                adminChecks.forEach(check => check.checked = true);
                studentChecks.forEach(check => check.checked = true);
            } else {
                // Default to admin only
                adminViewCheck.checked = true;
                document.getElementById('admin_add').checked = true;
                document.getElementById('admin_edit').checked = true;
                document.getElementById('admin_delete').checked = true;
            }
        }

        // Listen for area changes
        if (areaSelect) {
            areaSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption) {
                    setPermissionsBasedOnArea(selectedOption.textContent);
                }
            });

            // Set initial permissions based on preselected area
            if (areaSelect.value) {
                const selectedOption = areaSelect.options[areaSelect.selectedIndex];
                setPermissionsBasedOnArea(selectedOption.textContent);
            }
        }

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
    });
</script>