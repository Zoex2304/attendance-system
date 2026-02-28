<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\menu\container\index.php -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="d-sm-flex align-items-center">
            <h1 class="h3 mb-0 text-gray-800 me-4"><i class="fas fa-folder me-2"></i> Container Management</h1>
            <a href="<?= base_url('admin/container/create') ?>" class="btn btn-primary">
                <i class="fas fa-folder-plus me-1"></i> Create New Container
            </a>
        </div>
    </div>
    <div class="col-md-4 d-flex justify-content-md-end mt-3 mt-md-0">
        <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Menu Manager
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter me-1"></i> Filter Containers</h6>
        <a href="<?= base_url('admin/container') ?>" class="btn btn-sm btn-outline-secondary">Reset Filters</a>
    </div>
    <div class="card-body">
        <form action="<?= base_url('admin/container') ?>" method="get" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" value="<?= $filters['search'] ?? '' ?>" placeholder="Container name...">
            </div>
            <div class="col-md-3">
                <label for="area_id" class="form-label">Area</label>
                <?= form_dropdown('area_id', $area_options, $filters['area_id'] ?? '', ['class' => 'form-select', 'id' => 'area_id']) ?>
            </div>
            <div class="col-md-3">
                <label for="is_active" class="form-label">Status</label>
                <?= form_dropdown('is_active', $status_options, $filters['is_active'] ?? '', ['class' => 'form-select', 'id' => 'is_active']) ?>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-1"></i> Search
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Container List with their menu items -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-list me-1"></i> Containers (<?= $total ?>)</h6>
        <div id="order-actions" class="d-none">
            <div class="alert alert-warning py-1 px-2 mb-0 d-none" id="order-changed-notice">
                <small><i class="fas fa-exclamation-triangle me-1"></i> Order changed. Please save your changes.</small>
            </div>
            <button type="button" id="save-menu-order" class="btn btn-sm btn-outline-primary ms-2" disabled>
                <i class="fas fa-save me-1"></i> <span class="save-text">Save Order</span>
            </button>
            <div class="btn-group ms-2" role="group">
                <button type="button" id="expand-all" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-expand me-1"></i> Expand All
                </button>
                <button type="button" id="collapse-all" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-compress me-1"></i> Collapse All
                </button>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($containers)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i> No containers found. 
                <a href="<?= base_url('admin/container/create') ?>" class="alert-link">Create your first container</a>.
            </div>
        <?php else: ?>
            <div id="menu-tree-container">
                <ul class="list-unstyled containers-list">
                    <?php foreach ($containers as $container): ?>
                        <li class="container-item mb-3" data-id="<?= $container->id ?>">
                            <div class="card">
                                <div class="card-header bg-light d-flex align-items-center">
                                    <span class="container-handle me-2"><i class="fas fa-grip-vertical text-muted"></i></span>
                                    <div class="me-auto d-flex align-items-center">
                                        <a href="#" class="toggle-container me-2">
                                            <i class="fas fa-chevron-down toggle-icon"></i>
                                        </a>
                                        <i class="fas <?= $container->icon ?> me-2"></i>
                                        <span class="fw-bold"><?= $container->name ?></span>
                                        
                                        <?php if ($container->area_name): ?>
                                            <span class="badge bg-info ms-2"><?= $container->area_name ?></span>
                                        <?php endif; ?>
                                        
                                        <?php if (!$container->is_active): ?>
                                            <span class="badge bg-danger ms-2">Inactive</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="btn-group">
                                        <a href="<?= base_url('admin/menu/create?container_id=' . $container->id) ?>" class="btn btn-sm btn-outline-primary" title="Add Menu Item">
                                            <i class="fas fa-plus"></i>
                                        </a>
                                        <a href="<?= base_url('admin/container/edit/' . $container->id) ?>" class="btn btn-sm btn-outline-info" title="Edit Container">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="<?= base_url('admin/container/toggle_status/' . $container->id) ?>" class="btn btn-sm btn-outline-<?= $container->is_active ? 'warning' : 'success' ?>" title="<?= $container->is_active ? 'Deactivate' : 'Activate' ?>">
                                            <i class="fas fa-<?= $container->is_active ? 'eye-slash' : 'eye' ?>"></i>
                                        </a>
                                        <a href="<?= base_url('admin/container/delete/' . $container->id) ?>" class="btn btn-sm btn-outline-danger delete-confirm" title="Delete" data-name="<?= $container->name ?>" data-type="container">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                                <ul class="list-group list-group-flush menu-items-list d-none" data-container-id="<?= $container->id ?>">
                                    <?php if (empty($container->menu_items)): ?>
                                        <li class="list-group-item text-muted text-center py-3">
                                            <i class="fas fa-info-circle me-1"></i> No menu items in this container.
                                            <a href="<?= base_url('admin/menu/create?container_id=' . $container->id) ?>" class="btn btn-sm btn-primary ms-2">
                                                <i class="fas fa-plus-circle me-1"></i> Add Menu Item
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <?php foreach ($container->menu_items as $index => $item): ?>
                                            <li class="list-group-item menu-item" data-id="<?= $item->id ?>" data-container-id="<?= $container->id ?>" data-position="<?= $index ?>">
                                                <div class="d-flex align-items-center">
                                                    <span class="menu-handle me-2"><i class="fas fa-grip-vertical text-muted"></i></span>
                                                    <div class="me-auto">
                                                        <i class="fas <?= $item->icon ?> me-2 text-muted"></i>
                                                        <a href="<?= base_url($item->url) ?>" target="_blank" class="text-decoration-none"><?= $item->name ?></a>
                                                        <code class="ms-2 small"><?= $item->url ?></code>
                                                        
                                                        <?php if (!$item->is_active): ?>
                                                            <span class="badge bg-danger ms-2">Inactive</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="<?= base_url('admin/menu/edit/' . $item->id) ?>" class="btn btn-outline-info" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="<?= base_url('admin/menu/toggle_status/' . $item->id) ?>" class="btn btn-outline-<?= $item->is_active ? 'warning' : 'success' ?>" title="<?= $item->is_active ? 'Deactivate' : 'Activate' ?>">
                                                            <i class="fas fa-<?= $item->is_active ? 'eye-slash' : 'eye' ?>"></i>
                                                        </a>
                                                        <a href="<?= base_url('admin/menu/delete/' . $item->id) ?>" class="btn btn-outline-danger delete-confirm" title="Delete" data-name="<?= $item->name ?>" data-type="menu item">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <div class="mt-4">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $pagination['page'] == $i ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= base_url('admin/container?page=' . $i 
                                        . (isset($filters['search']) && $filters['search'] ? '&search=' . $filters['search'] : '')
                                        . (isset($filters['area_id']) && $filters['area_id'] ? '&area_id=' . $filters['area_id'] : '')
                                        . (isset($filters['is_active']) && $filters['is_active'] !== '' ? '&is_active=' . $filters['is_active'] : '')
                                    ) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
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
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete <strong id="deleteItemName">this item</strong>?
                <div id="container-warning" class="alert alert-warning mt-2 d-none">
                    <i class="fas fa-exclamation-triangle me-1"></i> This container has menu items. The items will be moved to top level.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDelete" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>