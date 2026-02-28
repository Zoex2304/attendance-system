<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\teachers\index.php -->
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Manage Teachers</h5>
                <a href="<?= base_url('admin/teachers/create') ?>" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-1"></i> Add New Teacher
                </a>
            </div>
            
            <div class="card-body">
                <!-- Filters -->
                <form method="get" action="<?= base_url('admin/teachers') ?>" class="mb-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search" value="<?= $filters['search'] ?? '' ?>" placeholder="Search by name, NIG, email...">
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="specialization" class="form-label">Specialization</label>
                                <?= form_dropdown('specialization', $specialization_options, $filters['specialization'] ?? '', ['class' => 'form-select', 'id' => 'specialization']) ?>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="gender" class="form-label">Gender</label>
                                <?= form_dropdown('gender', ['' => '-- All Genders --', 'male' => 'Male', 'female' => 'Female', 'other' => 'Other'], $filters['gender'] ?? '', ['class' => 'form-select', 'id' => 'gender']) ?>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="is_active" class="form-label">Status</label>
                                <?= form_dropdown('is_active', ['' => '-- All Statuses --', '1' => 'Active', '0' => 'Inactive'], $filters['is_active'] ?? '', ['class' => 'form-select', 'id' => 'is_active']) ?>
                            </div>
                        </div>
                        
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="d-block">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
                
                <!-- Teachers Table -->
                <?php if (empty($teachers)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i> No teachers found matching your filters. Try adjusting your search criteria or <a href="<?= base_url('admin/teachers/create') ?>" class="alert-link">add a new teacher</a>.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>NIG</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Specialization</th>
                                    <th>Experience</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teachers as $teacher): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary"><?= $teacher->nig ?></span>
                                        </td>
                                        <td>
                                            <?= $teacher->full_name ?>
                                            <small class="d-block text-muted"><?= $teacher->gender ?></small>
                                        </td>
                                        <td><?= $teacher->email ?></td>
                                        <td><?= $teacher->specialization ?></td>
                                        <td><?= $teacher->experience_years ?> years</td>
                                        <td>
                                            <?php if ($teacher->is_active): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <a href="<?= base_url('admin/teachers/view/' . $teacher->id) ?>" class="btn btn-info" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="<?= base_url('admin/teachers/edit/' . $teacher->id) ?>" class="btn btn-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="<?= base_url('admin/teachers/assign_course/' . $teacher->id) ?>" class="btn btn-success" title="Assign Course">
                                                    <i class="fas fa-book"></i>
                                                </a>
                                                <a href="javascript:void(0);" onclick="confirmDelete(<?= $teacher->id ?>)" class="btn btn-danger" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div>
                                <p class="text-muted mb-0">Showing <?= ($pagination['page'] - 1) * $pagination['limit'] + 1 ?> to <?= min($pagination['page'] * $pagination['limit'], $pagination['total_records']) ?> of <?= $pagination['total_records'] ?> teachers</p>
                            </div>
                            
                            <nav aria-label="Page navigation">
                                <ul class="pagination">
                                    <!-- Previous page link -->
                                    <?php if ($pagination['page'] > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="<?= site_url('admin/teachers?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Previous">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="page-item disabled">
                                            <a class="page-link" href="#" aria-label="Previous">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <!-- Page number links -->
                                    <?php
                                    $start_page = max(1, $pagination['page'] - 2);
                                    $end_page = min($pagination['total_pages'], $pagination['page'] + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++):
                                    ?>
                                        <li class="page-item <?= ($i == $pagination['page']) ? 'active' : '' ?>">
                                            <a class="page-link" href="<?= site_url('admin/teachers?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                                <?= $i ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <!-- Next page link -->
                                    <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="<?= site_url('admin/teachers?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Next">
                                                <span aria-hidden="true">&raquo;</span>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="page-item disabled">
                                            <a class="page-link" href="#" aria-label="Next">
                                                <span aria-hidden="true">&raquo;</span>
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

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this teacher? This action cannot be undone.</p>
                <p class="text-danger"><strong>Warning:</strong> Deleting this teacher will also remove all associated data, including attendance records.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="javascript:void(0);" id="deleteButton" class="btn btn-danger">Delete Teacher</a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Delete Confirmation -->
<script>
    function confirmDelete(id) {
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        const deleteButton = document.getElementById('deleteButton');
        deleteButton.href = '<?= base_url('admin/teachers/delete/') ?>' + id;
        deleteModal.show();
    }
</script>