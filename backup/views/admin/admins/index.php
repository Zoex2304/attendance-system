<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\admins\index.php -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Admin Users</h5>
            <div>
                <a href="<?= base_url('admin/admins/create') ?>" class="btn btn-primary">
                    <i class="fas fa-user-plus me-1"></i> Add New Admin
                </a>
            </div>
        </div>
        <div class="card-body">
            <!-- Filters -->
            <div class="row mb-4">
                <?= form_open('admin/admins', ['method' => 'get', 'class' => 'filter-form']) ?>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" name="search" class="form-control" placeholder="Search by name or email" value="<?= $filters['search'] ?? '' ?>">
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-briefcase"></i></span>
                                <select name="position" class="form-select">
                                    <?php foreach ($position_options as $key => $value): ?>
                                        <option value="<?= $key ?>" <?= isset($filters['position']) && $filters['position'] === $key ? 'selected' : '' ?>><?= $value ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-check-circle"></i></span>
                                <select name="is_active" class="form-select">
                                    <?php foreach ($status_options as $key => $value): ?>
                                        <option value="<?= $key ?>" <?= isset($filters['is_active']) && $filters['is_active'] === $key ? 'selected' : '' ?>><?= $value ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 mb-3">
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                            </div>
                        </div>
                    </div>
                <?= form_close() ?>
            </div>

            <!-- Admin Users Table -->
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($admins)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="fas fa-user-shield fa-3x mb-3"></i>
                                        <p>No admin users found</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($admins as $admin): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-2 bg-primary rounded-circle text-white">
                                                <?= strtoupper(substr($admin->full_name, 0, 1)) ?>
                                            </div>
                                            <?= $admin->full_name ?>
                                            <?php if ($admin->user_id == $user->id): ?>
                                                <span class="badge bg-info ms-2">You</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= $admin->position ?></td>
                                    <td><?= $admin->email ?></td>
                                    <td><?= $admin->username ?></td>
                                    <td>
                                        <span class="badge bg-<?= $admin->is_active ? 'success' : 'danger' ?>">
                                            <?= $admin->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="<?= base_url('admin/admins/view/' . $admin->id) ?>" class="btn btn-sm btn-info" data-bs-toggle="tooltip" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/admins/edit/' . $admin->id) ?>" class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($admin->user_id != $user->id): ?>
                                                <a href="<?= base_url('admin/admins/toggle_status/' . $admin->id) ?>" class="btn btn-sm <?= $admin->is_active ? 'btn-warning' : 'btn-success' ?>" data-bs-toggle="tooltip" title="<?= $admin->is_active ? 'Deactivate' : 'Activate' ?>">
                                                    <i class="fas fa-<?= $admin->is_active ? 'ban' : 'check' ?>"></i>
                                                </a>
                                                <a href="<?= base_url('admin/admins/delete/' . $admin->id) ?>" class="btn btn-sm btn-danger delete-admin" data-bs-toggle="tooltip" title="Delete" data-name="<?= $admin->full_name ?>">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total > $pagination['limit']): ?>
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div>
                        Showing <?= ($pagination['page'] - 1) * $pagination['limit'] + 1 ?> to 
                        <?= min($pagination['page'] * $pagination['limit'], $total) ?> of <?= $total ?> entries
                    </div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination">
                            <?php
                            $query_string = http_build_query(array_filter([
                                'search' => $filters['search'] ?? null,
                                'position' => $filters['position'] ?? null,
                                'is_active' => $filters['is_active'] ?? null
                            ]));
                            $url = base_url('admin/admins') . ($query_string ? '?' . $query_string . '&' : '?');
                            ?>
                            <li class="page-item <?= $pagination['page'] <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $url ?>page=<?= $pagination['page'] - 1 ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $pagination['page'] == $i ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= $url ?>page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $pagination['page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $url ?>page=<?= $pagination['page'] + 1 ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteAdminModal" tabindex="-1" aria-labelledby="deleteAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteAdminModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the admin user <strong id="adminName"></strong>?</p>
                <p class="text-danger">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDelete" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<!-- Page specific scripts -->
<?php
$footer_scripts = '
<script>
    // Initialize delete confirmation
    document.addEventListener("DOMContentLoaded", function() {
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll(\'[data-bs-toggle="tooltip"]\'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Delete admin confirmation
        const deleteButtons = document.querySelectorAll(".delete-admin");
        const adminNameElement = document.getElementById("adminName");
        const confirmDeleteButton = document.getElementById("confirmDelete");
        const deleteModal = new bootstrap.Modal(document.getElementById("deleteAdminModal"));
        
        deleteButtons.forEach(button => {
            button.addEventListener("click", function(e) {
                e.preventDefault();
                
                const adminName = this.getAttribute("data-name");
                const deleteUrl = this.getAttribute("href");
                
                adminNameElement.textContent = adminName;
                confirmDeleteButton.setAttribute("href", deleteUrl);
                
                deleteModal.show();
            });
        });
    });
</script>
';
?>