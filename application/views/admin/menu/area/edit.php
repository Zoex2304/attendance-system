<!-- Location: application/views/admin/menu/area/edit.php -->
<div class="container-fluid px-4">
    <div class="row">
        <div class="col-lg-8 col-md-10 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i> Edit Menu Area: <?= $area->name ?>
                    </h5>
                    <a href="<?= base_url('admin/menu/areas') ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Areas
                    </a>
                </div>
                <div class="card-body">
                    <?= form_open('admin/menu/edit_area/' . $area->id, ['class' => 'needs-validation', 'novalidate' => true]) ?>

                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Basic Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Area Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= form_error('name') ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= set_value('name', $area->name) ?>" required>
                                    <div class="invalid-feedback"><?= form_error('name') ?: 'Please enter an area name.' ?></div>
                                    <small class="text-muted">E.g., Admin Area, Student Area, Teacher Area</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="prefix" class="form-label">URL Prefix <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control <?= form_error('prefix') ? 'is-invalid' : '' ?>" id="prefix" name="prefix" value="<?= set_value('prefix', $area->prefix) ?>" required>
                                    <div class="invalid-feedback"><?= form_error('prefix') ?: 'Please enter a URL prefix.' ?></div>
                                    <small class="text-muted">E.g., admin, student, teacher</small>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="icon" class="form-label">Icon <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i id="icon-preview" class="fas <?= $area->icon ?>"></i></span>
                                        <input type="text" class="form-control icon-input <?= form_error('icon') ? 'is-invalid' : '' ?>" id="icon" name="icon" value="<?= set_value('icon', $area->icon) ?>" required>
                                        <a href="<?= base_url('admin/menu/icons') ?>" class="btn btn-outline-secondary" target="_blank">Browse</a>
                                        <div class="invalid-feedback"><?= form_error('icon') ?: 'Please select an icon.' ?></div>
                                    </div>
                                    <small class="text-muted">Enter icon class (e.g. fa-th-large, fa-user-shield, fa-user-graduate)</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="order_position" class="form-label">Order Position <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control <?= form_error('order_position') ? 'is-invalid' : '' ?>" id="order_position" name="order_position" value="<?= set_value('order_position', $area->order_position) ?>" required>
                                    <div class="invalid-feedback"><?= form_error('order_position') ?: 'Please enter an order position.' ?></div>
                                    <small class="text-muted">Lower numbers appear first in navigation</small>
                                </div>
                            </div>

                            <div class="form-check form-switch mb-4">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" <?= set_value('is_active', $area->is_active) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">Active</label>
                                <small class="d-block text-muted">Enable this area to be visible in navigation</small>
                            </div>
                        </div>
                    </div>

                    <!-- Menus and Containers in this area -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-list me-2"></i> Contents in this Area</h6>
                        </div>
                        <div class="card-body">
                            <?php
                            $has_items = (!empty($menus) || !empty($containers));

                            if (!$has_items) :
                            ?>
                                <div class="empty-state-container d-flex flex-column justify-content-center align-items-center text-center py-4">
                                    <div class="empty-state-icon mb-3">
                                        <i class="fas fa-info-circle text-muted" style="font-size: 3rem; opacity: 0.6;"></i>
                                    </div>
                                    <p class="text-muted mb-3">No items assigned to this area yet.</p>
                                    <div class="d-flex gap-2">
                                        <a href="<?= base_url('admin/menu/create?area_id=' . $area->id) ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-plus-circle me-1"></i> Add Menu Item
                                        </a>
                                        <a href="<?= base_url('admin/container/create?area_id=' . $area->id) ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-folder-plus me-1"></i> Add Container
                                        </a>
                                    </div>
                                </div>
                            <?php else : ?>
                                <!-- Containers in this area -->
                                <?php if (!empty($containers)) : ?>
                                    <h6 class="mb-3"><i class="fas fa-folder me-1"></i> Containers</h6>
                                    <div class="table-responsive mb-4">
                                        <table class="table table-sm table-bordered">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Name</th>
                                                    <th width="100">Status</th>
                                                    <th width="120">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($containers as $container) : ?>
                                                    <tr>
                                                        <td>
                                                            <i class="fas <?= $container->icon ?? 'fa-folder' ?> me-2 text-muted"></i>
                                                            <?= $container->name ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($container->is_active) : ?>
                                                                <span class="badge bg-success">Active</span>
                                                            <?php else : ?>
                                                                <span class="badge bg-danger">Inactive</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <a href="<?= base_url('admin/container/edit/' . $container->id) ?>" class="btn btn-sm btn-outline-info" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>

                                <!-- Menu items in this area -->
                                <?php if (!empty($menus)) : ?>
                                    <h6 class="mb-3"><i class="fas fa-link me-1"></i> Menu Items</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Name</th>
                                                    <th>URL</th>
                                                    <th width="100">Status</th>
                                                    <th width="120">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($menus as $menu) : ?>
                                                    <tr>
                                                        <td>
                                                            <i class="fas <?= $menu->icon ?? 'fa-link' ?> me-2 text-muted"></i>
                                                            <?= $menu->name ?>
                                                        </td>
                                                        <td><code><?= $menu->url ?></code></td>
                                                        <td>
                                                            <?php if ($menu->is_active) : ?>
                                                                <span class="badge bg-success">Active</span>
                                                            <?php else : ?>
                                                                <span class="badge bg-danger">Inactive</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <a href="<?= base_url('admin/menu/edit/' . $menu->id) ?>" class="btn btn-sm btn-outline-info" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-3 d-flex gap-2">
                                    <a href="<?= base_url('admin/menu/create?area_id=' . $area->id) ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-plus-circle me-1"></i> Add Menu Item
                                    </a>
                                    <a href="<?= base_url('admin/container/create?area_id=' . $area->id) ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-folder-plus me-1"></i> Add Container
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-1"></i> Update Menu Area
                        </button>
                    </div>

                    <?= form_close() ?>
                </div>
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
    });
</script>