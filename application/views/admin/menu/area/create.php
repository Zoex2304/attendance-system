<!-- Location: application/views/admin/menu/area/create.php -->
<div class="container-fluid px-4">
    <div class="row">
        <div class="col-lg-8 col-md-10 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-plus-circle me-2"></i> Create New Menu Area
                    </h5>
                    <a href="<?= base_url('admin/menu/areas') ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Areas
                    </a>
                </div>
                <div class="card-body">
                    <!-- Area description -->
                    <div class="alert alert-info mb-4">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle fa-2x me-3"></i>
                            </div>
                            <div>
                                <h5 class="alert-heading">What is a Menu Area?</h5>
                                <p class="mb-0">Menu areas represent different sections of your application (admin, student, teacher areas). They help organize your menus by grouping them into logical sections.</p>
                            </div>
                        </div>
                    </div>

                    <?= form_open('admin/menu/create_area', ['class' => 'needs-validation', 'novalidate' => true]) ?>

                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i> Basic Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Area Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= form_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= set_value('name') ?>" required>
                                    <div class="invalid-feedback"><?= form_error('name') ?: 'Please enter an area name.' ?></div>
                                    <small class="text-muted">E.g., Admin Area, Student Area, Teacher Area</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="prefix" class="form-label">URL Prefix <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= form_error('prefix') ? 'is-invalid' : '' ?>" id="prefix" name="prefix" value="<?= set_value('prefix') ?>" required>
                                    <div class="invalid-feedback"><?= form_error('prefix') ?: 'Please enter a URL prefix.' ?></div>
                                    <small class="text-muted">E.g., admin, student, teacher</small>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="icon" class="form-label">Icon <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i id="icon-preview" class="fas fa-th-large"></i></span>
                                        <input type="text" class="form-control icon-input <?= form_error('icon') ? 'is-invalid' : '' ?>" id="icon" name="icon" value="<?= set_value('icon', 'fa-th-large') ?>" required>
                                        <a href="<?= base_url('admin/menu/icons') ?>" class="btn btn-outline-secondary" target="_blank">Browse</a>
                                        <div class="invalid-feedback"><?= form_error('icon') ?: 'Please select an icon.' ?></div>
                                    </div>
                                    <small class="text-muted">Enter icon class (e.g. fa-th-large, fa-user-shield, fa-user-graduate)</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="order_position" class="form-label">Order Position <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control <?= form_error('order_position') ? 'is-invalid' : '' ?>" id="order_position" name="order_position" value="<?= set_value('order_position', 0) ?>" required>
                                    <div class="invalid-feedback"><?= form_error('order_position') ?: 'Please enter an order position.' ?></div>
                                    <small class="text-muted">Lower numbers appear first in navigation</small>
                                </div>
                            </div>

                            <div class="form-check form-switch mb-4">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= set_value('is_active', '1') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">Active</label>
                                <small class="d-block text-muted">Enable this area to be visible in navigation</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-1"></i> Create Menu Area
                        </button>
                    </div>

                    <?= form_close() ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script for icon and auto-suggestion -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form validation
        var forms = document.querySelectorAll('.needs-validation');
        Array.prototype.slice.call(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });

        // Icon preview
        const iconInput = document.getElementById('icon');
        const iconPreview = document.getElementById('icon-preview');

        iconInput.addEventListener('input', function() {
            // Remove any existing icon classes
            iconPreview.className = '';
            // Add the fas prefix and the new icon class
            iconPreview.classList.add('fas');
            // Handle if input value already includes fa- or not
            const iconClass = this.value.startsWith('fa-') ? this.value : 'fa-' + this.value;
            iconPreview.classList.add(iconClass);
        });

        // Suggest icon based on name
        const nameInput = document.getElementById('name');

        nameInput.addEventListener('blur', function() {
            const name = this.value.toLowerCase();

            // Only suggest if icon field is empty or has the default value
            if (iconInput.value === '' || iconInput.value === 'fa-th-large') {
                let suggestedIcon = 'fa-th-large';

                if (name.includes('admin')) {
                    suggestedIcon = 'fa-user-shield';
                } else if (name.includes('student')) {
                    suggestedIcon = 'fa-user-graduate';
                } else if (name.includes('teacher')) {
                    suggestedIcon = 'fa-chalkboard-teacher';
                } else if (name.includes('setting')) {
                    suggestedIcon = 'fa-cogs';
                } else if (name.includes('report')) {
                    suggestedIcon = 'fa-chart-bar';
                }

                iconInput.value = suggestedIcon;

                // Update preview
                iconPreview.className = '';
                iconPreview.classList.add('fas');
                iconPreview.classList.add(suggestedIcon);
            }
        });

        // Also suggest URL prefix based on name
        const prefixInput = document.getElementById('prefix');

        nameInput.addEventListener('blur', function() {
            const name = this.value.toLowerCase();

            // Only suggest if prefix field is empty
            if (prefixInput.value === '') {
                let suggestedPrefix = '';

                if (name.includes('admin')) {
                    suggestedPrefix = 'admin';
                } else if (name.includes('student')) {
                    suggestedPrefix = 'student';
                } else if (name.includes('teacher')) {
                    suggestedPrefix = 'teacher';
                } else {
                    // Extract first word and convert to lowercase
                    suggestedPrefix = name.split(' ')[0].toLowerCase();
                }

                prefixInput.value = suggestedPrefix;
            }
        });
    });
</script>