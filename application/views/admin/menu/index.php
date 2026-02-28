<!-- Location: application/views/admin/menu/index.php -->
<div class="container-fluid px-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 text-gray-800"><i class="fas fa-bars me-2"></i> Menu Management</h1>
        <div class="d-flex">
            <div id="order-actions" class="d-flex align-items-center">
                <div class="alert alert-warning py-1 px-2 mb-0 d-none" id="order-changed-notice">
                    <small><i class="fas fa-exclamation-triangle me-1"></i> Order changing. Please wait...</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Content Area -->
        <div class="col-md-9">
            <!-- Folder-style Tabs -->
            <div class="folder-tabs">
                <ul class="nav nav-tabs" id="menuManagerTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link folder-tab <?= $filters['tab'] === 'containers' ? 'active' : '' ?>"
                            id="containers-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#containers"
                            type="button"
                            role="tab"
                            aria-controls="containers"
                            aria-selected="<?= $filters['tab'] === 'containers' ? 'true' : 'false' ?>">
                            <i class="fas fa-folder<?= $filters['tab'] === 'containers' ? '-open' : '' ?> me-2"></i>
                            Containers
                            <span class="badge bg-primary ms-1"><?= $total_containers ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link folder-tab <?= $filters['tab'] === 'independent' ? 'active' : '' ?>"
                            id="independent-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#independent"
                            type="button"
                            role="tab"
                            aria-controls="independent"
                            aria-selected="<?= $filters['tab'] === 'independent' ? 'true' : 'false' ?>">
                            <i class="fas fa-link me-2"></i>
                            Independent Links
                            <span class="badge bg-success ms-1"><?= $total_menus ?></span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content p-0" id="menuManagerTabContent">
                    <!-- Containers Tab -->
                    <div class="tab-pane fade <?= $filters['tab'] === 'containers' ? 'show active' : '' ?>"
                        id="containers"
                        role="tabpanel"
                        aria-labelledby="containers-tab">

                        <div class="card shadow-sm border-top-0 rounded-0 rounded-bottom">
                            <div class="card-body">
                                <div id="menu-tree-container">
                                    <?php if (empty($containers)): ?>
                                        <div class="empty-state-container d-flex flex-column justify-content-center align-items-center text-center" style="min-height: 60vh;">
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

                                        <!-- Pagination for containers -->
                                        <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
                                            <div class="d-flex justify-content-center mt-4">
                                                <nav>
                                                    <ul class="pagination">
                                                        <?php if ($pagination['page'] > 1): ?>
                                                            <li class="page-item">
                                                                <a class="page-link" href="<?= base_url('admin/menu?tab=containers&page=' . ($pagination['page'] - 1) . '&' . http_build_query(array_filter($filters, function ($key) {
                                                                                                return $key !== 'tab';
                                                                                            }, ARRAY_FILTER_USE_KEY))) ?>">
                                                                    <i class="fas fa-chevron-left"></i>
                                                                </a>
                                                            </li>
                                                        <?php endif; ?>

                                                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                                            <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
                                                                <a class="page-link" href="<?= base_url('admin/menu?tab=containers&page=' . $i . '&' . http_build_query(array_filter($filters, function ($key) {
                                                                                                return $key !== 'tab';
                                                                                            }, ARRAY_FILTER_USE_KEY))) ?>">
                                                                    <?= $i ?>
                                                                </a>
                                                            </li>
                                                        <?php endfor; ?>

                                                        <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                                            <li class="page-item">
                                                                <a class="page-link" href="<?= base_url('admin/menu?tab=containers&page=' . ($pagination['page'] + 1) . '&' . http_build_query(array_filter($filters, function ($key) {
                                                                                                return $key !== 'tab';
                                                                                            }, ARRAY_FILTER_USE_KEY))) ?>">
                                                                    <i class="fas fa-chevron-right"></i>
                                                                </a>
                                                            </li>
                                                        <?php endif; ?>
                                                    </ul>
                                                </nav>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Independent Links Tab -->
                    <div class="tab-pane fade <?= $filters['tab'] === 'independent' ? 'show active' : '' ?>"
                        id="independent"
                        role="tabpanel"
                        aria-labelledby="independent-tab">

                        <div class="card shadow-sm border-top-0 rounded-0 rounded-bottom">
                            <div class="card-body">
                                <?php if (empty($independent_menus)): ?>
                                    <div class="empty-state-container d-flex flex-column justify-content-center align-items-center text-center" style="min-height: 60vh;">
                                        <div class="empty-state-icon mb-4">
                                            <i class="fas fa-link text-muted" style="font-size: 5rem; opacity: 0.6;"></i>
                                        </div>
                                        <h4 class="text-muted mb-3">No Independent Links Found</h4>
                                        <p class="text-muted mb-4">You haven't created any independent menu links yet. Independent links exist outside of containers.</p>
                                        <a href="<?= base_url('admin/menu/create?is_independent=1') ?>" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>Create Independent Link
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <ul class="list-group independent-menus-list">
                                        <?php foreach ($independent_menus as $index => $menu): ?>
                                            <li class="list-group-item menu-item d-flex align-items-center" data-id="<?= $menu->id ?>" data-container-id="" data-position="<?= $index ?>">
                                                <span class="menu-handle me-2"><i class="fas fa-grip-vertical text-muted"></i></span>
                                                <div class="me-auto">
                                                    <i class="fas <?= $menu->icon ?> me-2 text-muted"></i>
                                                    <a href="<?= base_url($menu->url) ?>" target="_blank" class="text-decoration-none"><?= $menu->name ?></a>
                                                    <code class="ms-2 small"><?= $menu->url ?></code>

                                                    <?php if (!$menu->is_active): ?>
                                                        <span class="badge bg-danger ms-2">Inactive</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="<?= base_url('admin/menu/edit/' . $menu->id) ?>" class="btn btn-outline-info" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="<?= base_url('admin/menu/toggle_status/' . $menu->id) ?>" class="btn btn-outline-<?= $menu->is_active ? 'warning' : 'success' ?>" title="<?= $menu->is_active ? 'Deactivate' : 'Activate' ?>">
                                                        <i class="fas fa-<?= $menu->is_active ? 'eye-slash' : 'eye' ?>"></i>
                                                    </a>
                                                    <a href="<?= base_url('admin/menu/delete/' . $menu->id) ?>" class="btn btn-outline-danger delete-confirm" title="Delete" data-name="<?= $menu->name ?>" data-type="menu">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>

                                    <!-- Pagination for independent menus -->
                                    <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
                                        <div class="d-flex justify-content-center mt-4">
                                            <nav>
                                                <ul class="pagination">
                                                    <?php if ($pagination['page'] > 1): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="<?= base_url('admin/menu?tab=independent&page=' . ($pagination['page'] - 1) . '&' . http_build_query(array_filter($filters, function ($key) {
                                                                                            return $key !== 'tab';
                                                                                        }, ARRAY_FILTER_USE_KEY))) ?>">
                                                                <i class="fas fa-chevron-left"></i>
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>

                                                    <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                                        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
                                                            <a class="page-link" href="<?= base_url('admin/menu?tab=independent&page=' . $i . '&' . http_build_query(array_filter($filters, function ($key) {
                                                                                            return $key !== 'tab';
                                                                                        }, ARRAY_FILTER_USE_KEY))) ?>">
                                                                <?= $i ?>
                                                            </a>
                                                        </li>
                                                    <?php endfor; ?>

                                                    <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="<?= base_url('admin/menu?tab=independent&page=' . ($pagination['page'] + 1) . '&' . http_build_query(array_filter($filters, function ($key) {
                                                                                            return $key !== 'tab';
                                                                                        }, ARRAY_FILTER_USE_KEY))) ?>">
                                                                <i class="fas fa-chevron-right"></i>
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </nav>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Left Sidebar - Quick Access & Filters -->
        <div class="col-md-3">
            <!-- Quick Access -->
            <div class="card shadow-sm mb-4">
                <div class="card-header py-3 bg-white">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-bolt me-1"></i> Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="<?= base_url('admin/container/create') ?>" class="btn btn-primary">
                            <i class="fas fa-folder-plus me-1"></i> Create Container
                        </a>
                        <a href="<?= base_url('admin/menu/create') ?>" class="btn btn-success">
                            <i class="fas fa-plus-circle me-1"></i> Create Menu
                        </a>
                        <a href="<?= base_url('admin/menu/areas') ?>" class="btn btn-info text-white">
                            <i class="fas fa-sitemap me-1"></i> Menu Areas
                        </a>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card shadow-sm mb-4">
                <div class="card-header py-3 bg-white">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-filter me-1"></i> Filter Menus</h6>
                </div>
                <div class="card-body">
                    <form action="<?= base_url('admin/menu') ?>" method="get" class="row g-3" id="filter-form">
                        <!-- Hidden tab input to remember active tab -->
                        <input type="hidden" name="tab" value="<?= $filters['tab'] ?>" id="active-tab-input">

                        <div class="mb-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" value="<?= $filters['search'] ?? '' ?>" placeholder="Menu name, URL...">
                        </div>
                        
                        <!-- Advanced Options Toggle -->
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="advancedOptions" 
                                   <?= (isset($filters['container_id']) && $filters['container_id'] !== '') || 
                                       (isset($filters['area_id']) && $filters['area_id'] !== '') || 
                                       (isset($filters['is_active']) && $filters['is_active'] !== '') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="advancedOptions">Advanced Options</label>
                        </div>
                        
                        <!-- Advanced Options Container (Accordion style) -->
                        <div id="advancedOptionsContainer" class="mb-3" style="display: <?= (isset($filters['container_id']) && $filters['container_id'] !== '') || 
                                                                                             (isset($filters['area_id']) && $filters['area_id'] !== '') || 
                                                                                             (isset($filters['is_active']) && $filters['is_active'] !== '') ? 'block' : 'none' ?>;">
                            <div class="mb-3">
                                <label for="container_id" class="form-label">Container</label>
                                <?= form_dropdown('container_id', $container_options, $filters['container_id'] ?? '', ['class' => 'form-select', 'id' => 'container_id']) ?>
                            </div>
                            <div class="mb-3">
                                <label for="area_id" class="form-label">Area</label>
                                <?= form_dropdown('area_id', $area_options, $filters['area_id'] ?? '', ['class' => 'form-select', 'id' => 'area_id']) ?>
                            </div>
                            <div class="mb-3">
                                <label for="is_active" class="form-label">Status</label>
                                <?= form_dropdown('is_active', $status_options, $filters['is_active'] ?? '', ['class' => 'form-select', 'id' => 'is_active']) ?>
                            </div>
                            <div class="alert alert-info">
                                <small><i class="fas fa-info-circle me-1"></i> These options are for container filtering. If left empty, system will search for independent links.</small>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Filter
                            </button>
                            <a href="<?= base_url('admin/menu') ?>" class="btn btn-outline-secondary">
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
                    <i class="fas fa-exclamation-triangle me-1"></i> This container has menu items. All items in this container will also be deleted.
                </div>
                <div id="menu-warning" class="alert alert-warning mt-2 d-none">
                    <i class="fas fa-exclamation-triangle me-1"></i> This menu has sub-items. The sub-items will be moved to top level.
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
        
        // Advanced options toggle
        const advancedOptionsToggle = document.getElementById('advancedOptions');
        const advancedOptionsContainer = document.getElementById('advancedOptionsContainer');
        
        if (advancedOptionsToggle && advancedOptionsContainer) {
            advancedOptionsToggle.addEventListener('change', function() {
                if (this.checked) {
                    advancedOptionsContainer.style.display = 'block';
                } else {
                    advancedOptionsContainer.style.display = 'none';
                    // Clear advanced options when toggle is turned off
                    document.getElementById('container_id').value = '';
                    document.getElementById('area_id').value = '';
                    document.getElementById('is_active').value = '';
                }
            });
        }
        
        // Listen for tab changes and update the hidden input
        const menuTabs = document.querySelectorAll('.nav-link[data-bs-toggle="tab"]');
        menuTabs.forEach(tab => {
            tab.addEventListener('shown.bs.tab', function(event) {
                const activeTabInput = document.getElementById('active-tab-input');
                if (event.target.id === 'containers-tab') {
                    activeTabInput.value = 'containers';
                    // If containers tab is active, show advanced options
                    if (advancedOptionsToggle && !advancedOptionsToggle.checked) {
                        advancedOptionsToggle.checked = true;
                        if (advancedOptionsContainer) {
                            advancedOptionsContainer.style.display = 'block';
                        }
                    }
                } else if (event.target.id === 'independent-tab') {
                    activeTabInput.value = 'independent';
                    // If independent tab is active, hide advanced options
                    if (advancedOptionsToggle && advancedOptionsToggle.checked) {
                        advancedOptionsToggle.checked = false;
                        if (advancedOptionsContainer) {
                            advancedOptionsContainer.style.display = 'none';
                            // Clear advanced options
                            document.getElementById('container_id').value = '';
                            document.getElementById('area_id').value = '';
                            document.getElementById('is_active').value = '';
                        }
                    }
                }
            });
        });
        
        // Ensure modal backdrop is removed when closed
        const deleteModal = document.getElementById('deleteModal');
        if (deleteModal) {
            deleteModal.addEventListener('hidden.bs.modal', function () {
                const modalBackdrops = document.querySelectorAll('.modal-backdrop');
                modalBackdrops.forEach(backdrop => {
                    backdrop.parentNode.removeChild(backdrop);
                });
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            });
        }
        
        // Fix for filter form submission
        const filterForm = document.getElementById('filter-form');
        if (filterForm) {
            filterForm.addEventListener('submit', function(e) {
                // Get current active tab
                const containers = document.getElementById('containers');
                const independent = document.getElementById('independent');
                
                // Set tab value based on active tab
                const activeTabInput = document.getElementById('active-tab-input');
                
                if (containers && containers.classList.contains('active')) {
                    activeTabInput.value = 'containers';
                } else if (independent && independent.classList.contains('active')) {
                    activeTabInput.value = 'independent';
                    
                    // If advanced options are not checked and we're in the independent tab
                    // we need to make sure container_id is set to 'null' to properly filter
                    if (!advancedOptionsToggle.checked) {
                        const containerIdInput = document.getElementById('container_id');
                        // Create a hidden input for container_id if it doesn't exist
                        let hiddenContainerId = document.querySelector('input[name="container_id"]');
                        if (!hiddenContainerId) {
                            hiddenContainerId = document.createElement('input');
                            hiddenContainerId.type = 'hidden';
                            hiddenContainerId.name = 'container_id';
                            filterForm.appendChild(hiddenContainerId);
                        }
                        hiddenContainerId.value = 'null'; // Special value for independent links
                    }
                }
            });
        }
        
        // Delete confirmation
        const deleteButtons = document.querySelectorAll('.delete-confirm');
        const confirmDeleteBtn = document.getElementById('confirmDelete');
        const containerWarning = document.getElementById('container-warning');
        const menuWarning = document.getElementById('menu-warning');
        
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
                    
                    if (menuWarning) {
                        menuWarning.classList.add('d-none');
                        if (type === 'menu' && this.dataset.hasChildren) {
                            menuWarning.classList.remove('d-none');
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