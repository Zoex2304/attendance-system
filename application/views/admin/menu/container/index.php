<!-- Location: application/views/admin/menu/container/index.php -->
<div class="container-fluid px-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800"><i class="fas fa-folder me-2"></i> Container Management</h1>
        <div class="d-flex">
            <a href="<?= base_url('admin/container/create') ?>" class="btn btn-primary">
                <i class="fas fa-folder-plus me-1"></i> Create New Container
            </a>
            <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary ms-2">
                <i class="fas fa-arrow-left me-1"></i> Back to Menu Manager
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Main Content Area -->
        <div class="col-md-9">
            <div class="card shadow-sm mb-4">
                <div class="card-header py-3 bg-white">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-list me-1"></i> Containers (<?= $total ?>)</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($containers)): ?>
                        <div class="empty-state-container d-flex flex-column justify-content-center align-items-center text-center" style="min-height: 40vh;">
                            <div class="empty-state-icon mb-4">
                                <i class="fas fa-folder-open text-muted" style="font-size: 5rem; opacity: 0.6;"></i>
                            </div>
                            <h4 class="text-muted mb-3">No Containers Found</h4>
                            <p class="text-muted mb-4">You haven't created any containers yet. Containers help you organize your menu items.</p>
                            <a href="<?= base_url('admin/container/create') ?>" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Create Your First Container
                            </a>
                        </div>
                    <?php else: ?>
                        <div id="menu-tree-container">
                            <ul class="list-unstyled containers-list">
                                <?php foreach ($containers as $container): ?>
                                    <li class="container-item mb-3" data-id="<?= $container->id ?>">
                                        <div class="card">
                                            <div class="card-header d-flex justify-content-between align-items-center bg-white border-left-primary">
                                                <!-- Left: Handle, toggle, icon, name, badges -->
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="container-handle d-flex align-items-center"><i class="fas fa-grip-vertical text-muted"></i></span>

                                                    <!-- Make chevron clickable to toggle menu items -->
                                                    <a href="#" class="toggle-container d-flex align-items-center">
                                                        <i class="fas fa-chevron-right toggle-icon"></i>
                                                    </a>

                                                    <i class="fas <?= $container->icon ?> text-muted"></i>
                                                    <span class="fw-bold d-flex align-items-center">
                                                        <?= $container->name ?>
                                                    </span>

                                                    <?php if ($container->area_name): ?>
                                                        <span class="badge bg-info d-flex align-items-center" style="height: 1.5rem;">
                                                            <?= $container->area_name ?>
                                                        </span>
                                                    <?php endif; ?>

                                                    <?php if (!$container->is_active): ?>
                                                        <span class="badge bg-danger d-flex align-items-center" style="height: 1.5rem;">
                                                            Inactive
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Right: Action buttons -->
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

                                            <!-- Hidden by default -->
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
                                                            <div class="d-flex align-items-center w-100">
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
                            <div class="d-flex justify-content-center mt-4">
                                <nav aria-label="Page navigation">
                                    <ul class="pagination">
                                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                            <li class="page-item <?= $pagination['page'] == $i ? 'active' : '' ?>">
                                                <a class="page-link" href="<?= base_url(
                                                                                'admin/container?page=' . $i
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
        </div>

        <!-- Left Sidebar - Filters -->
        <div class="col-md-3">
            <!-- Filters -->
            <div class="card shadow-sm mb-4">
                <div class="card-header py-3 bg-white">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter me-1"></i> Filter Containers</h6>
                </div>
                <div class="card-body">
                    <form action="<?= base_url('admin/container') ?>" method="get" class="row g-3">
                        <div class="mb-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" value="<?= $filters['search'] ?? '' ?>" placeholder="Container name...">
                        </div>
                        <div class="mb-3">
                            <label for="area_id" class="form-label">Area</label>
                            <?= form_dropdown('area_id', $area_options, $filters['area_id'] ?? '', ['class' => 'form-select', 'id' => 'area_id']) ?>
                        </div>
                        <div class="mb-3">
                            <label for="is_active" class="form-label">Status</label>
                            <?= form_dropdown('is_active', $status_options, $filters['is_active'] ?? '', ['class' => 'form-select', 'id' => 'is_active']) ?>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Filter
                            </button>
                            <a href="<?= base_url('admin/container') ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i> Reset Filters
                            </a>
                        </div>
                    </form>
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
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete <strong id="deleteItemName">this item</strong>?
                <div id="container-warning" class="alert alert-warning mt-2 d-none">
                    <i class="fas fa-exclamation-triangle me-1"></i> This container has menu items. All these items will also be deleted.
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
    // Define BASE_URL for JavaScript use
    const BASE_URL = '<?= base_url() ?>';

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize toggle container functionality
        initializeToggleContainers();

        // Ensure modal backdrop is removed when closed
        const deleteModal = document.getElementById('deleteModal');
        if (deleteModal) {
            deleteModal.addEventListener('hidden.bs.modal', function() {
                const modalBackdrops = document.querySelectorAll('.modal-backdrop');
                modalBackdrops.forEach(backdrop => {
                    backdrop.parentNode.removeChild(backdrop);
                });
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            });
        }

        // Delete confirmation
        const deleteButtons = document.querySelectorAll('.delete-confirm');
        const confirmDeleteBtn = document.getElementById('confirmDelete');
        const containerWarning = document.getElementById('container-warning');

        if (deleteButtons.length && confirmDeleteBtn) {
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();

                    const url = this.getAttribute('href');
                    const name = this.dataset.name || 'this item';
                    const type = this.dataset.type || 'item';

                    // Set item name in modal
                    document.getElementById('deleteItemName').textContent = name;

                    // Show appropriate warnings based on item type
                    if (containerWarning) {
                        containerWarning.classList.add('d-none');
                        if (type === 'container') {
                            const hasItems = this.closest('.container-item').querySelector('.menu-items-list').children.length > 0;
                            if (hasItems) {
                                containerWarning.classList.remove('d-none');
                            }
                        }
                    }

                    // Set confirm button URL
                    confirmDeleteBtn.setAttribute('href', url);

                    // Show modal
                    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
                    deleteModal.show();
                });
            });
        }
    });

    /**
     * Initialize toggle container functionality
     */
    function initializeToggleContainers() {
        const toggleButtons = document.querySelectorAll('.toggle-container');

        toggleButtons.forEach(function(button) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation(); // Prevent event bubbling

                const container = this.closest('.container-item');
                const menuList = container.querySelector('.menu-items-list');
                const toggleIcon = this.querySelector('.toggle-icon');

                // Toggle menu list visibility
                if (menuList) {
                    if (menuList.classList.contains('d-none')) {
                        menuList.classList.remove('d-none');
                        toggleIcon.classList.remove('fa-chevron-right');
                        toggleIcon.classList.add('fa-chevron-down');
                    } else {
                        menuList.classList.add('d-none');
                        toggleIcon.classList.remove('fa-chevron-down');
                        toggleIcon.classList.add('fa-chevron-right');
                    }
                }
            });
        });
    }
</script>