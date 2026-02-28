<!-- Location: application/views/admin/menu/container/create.php -->
<div class="row">
    <div class="col-lg-8 col-md-10 mx-auto">
        <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-folder-plus me-2"></i> Create Container
                </h5>
                <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Menu Manager
                </a>
            </div>
            <div class="card-body">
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

                <?= form_open('admin/container/create', ['class' => 'needs-validation', 'novalidate' => true]) ?>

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

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-1"></i> Create Container
                    </button>
                </div>

                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>