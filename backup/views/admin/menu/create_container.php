<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\menu\create_container.php -->
<div class="row">
    <div class="col-lg-8 col-md-10 mx-auto">
        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-folder-plus me-2"></i> Create Container
                </h5>
                <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Menus
                </a>
            </div>
            <div class="card-body">
                <?php if (!$this->db->table_exists('menu_containers')): ?>
                    <!-- Display setup required message -->
                    <div class="alert alert-warning">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i> Database Setup Required</h5>
                        <p>The required database tables for menu management haven't been created yet. Please set up the tables first.</p>
                        <a href="<?= base_url('admin/menu') ?>" class="btn btn-primary mt-2">
                            <i class="fas fa-arrow-left me-1"></i> Back to Menu List
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Container description -->
                    <div class="alert alert-info mb-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-folder fa-2x me-3"></i>
                            </div>
                            <div>
                                <h5 class="alert-heading">What is a Container?</h5>
                                <p class="mb-0">Containers are used to group menu items into dropdowns. They don't link to specific pages but serve as parent elements for organizing your menu structure.</p>
                            </div>
                        </div>
                    </div>

                    <?= form_open('admin/menu/create_container', ['class' => 'needs-validation', 'novalidate' => true]) ?>

                    <!-- Basic Information -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i> Basic Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Container Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= form_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= set_value('name') ?>" required>
                                    <div class="invalid-feedback"><?= form_error('name') ?: 'Please enter a name.' ?></div>
                                </div>

                                <div class="col-md-6">
                                    <label for="icon" class="form-label">Icon <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i id="icon-preview" class="fas fa-folder"></i></span>
                                        <input type="text" class="form-control icon-input <?= form_error('icon') ? 'is-invalid' : '' ?>" id="icon" name="icon" value="<?= set_value('icon', 'fa-folder') ?>" required>
                                        <a href="<?= base_url('admin/menu/icons') ?>" class="btn btn-outline-secondary" target="_blank">Browse</a>
                                        <div class="invalid-feedback"><?= form_error('icon') ?: 'Please select an icon.' ?></div>
                                    </div>
                                    <small class="text-muted">Enter icon class (e.g. fa-folder, fa-users, fa-cogs)</small>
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
                                        <small class="d-block text-muted">Enable this container to be visible</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Area Selection -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-sitemap me-2"></i> Menu Area</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <label for="area_id" class="form-label">Select Menu Area</label>
                                    <?php if (empty($areas)): ?>
                                        <div class="d-grid">
                                            <a href="<?= base_url('admin/menu/create_area') ?>" class="btn btn-primary">
                                                <i class="fas fa-plus-circle me-1"></i> Create Menu Area
                                            </a>
                                            <small class="text-muted mt-2">
                                                There are no Menu Areas available yet. You need to create a Menu Area first.
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <select class="form-select" id="area_id" name="area_id">
                                            <option value="">-- None --</option>
                                            <?php foreach ($areas as $area): ?>
                                                <?php $selected = (isset($area_id) && $area_id == $area->id) ? 'selected' : ''; ?>
                                                <option value="<?= $area->id ?>" <?= $selected ?>>
                                                    <?= $area->name ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text mt-2">
                                            <small class="text-muted">Select where in the application this container will appear</small>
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
                            <i class="fas fa-save me-1"></i> Create Container
                        </button>
                    </div>

                    <?= form_close() ?>
                <?php endif; ?>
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

    if (areaSelect && adminViewCheck && studentViewCheck && teacherViewCheck) {
        areaSelect.addEventListener('change', function() {
            const areaId = this.value;
            const selectedOption = this.options[this.selectedIndex];
            const areaName = selectedOption.text.toLowerCase();

            // Reset all view permissions
            adminViewCheck.checked = false;
            studentViewCheck.checked = false;
            teacherViewCheck.checked = false;

            // Set permissions based on area selection
            if (areaName.includes('admin')) {
                adminViewCheck.checked = true;
            } else if (areaName.includes('student')) {
                studentViewCheck.checked = true;
            } else if (areaName.includes('teacher')) {
                teacherViewCheck.checked = true;
            }
        });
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