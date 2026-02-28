<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\teachers\view.php -->
    <!-- Teacher Information Column -->
    <div class="col-lg-4 mb-4">
        <!-- Teacher Info Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Teacher Information</h5>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="teacherActionsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-cog me-1"></i> Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="teacherActionsDropdown">
                        <li>
                            <a class="dropdown-item" href="<?= base_url('admin/teachers/edit/' . $teacher->id) ?>">
                                <i class="fas fa-edit me-2"></i> Edit Teacher
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= base_url('admin/teachers/assign_course/' . $teacher->id) ?>">
                                <i class="fas fa-book me-2"></i> Assign Course
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="javascript:void(0);" onclick="confirmResetPassword(<?= $teacher->id ?>)">
                                <i class="fas fa-key me-2"></i> Reset Password
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="confirmDelete(<?= $teacher->id ?>)">
                                <i class="fas fa-trash me-2"></i> Delete Teacher
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="<?= $teacher->full_name ?>" class="img-fluid rounded-circle teacher-avatar" style="width:120px; height:120px; object-fit:cover;">
                    <h4 class="mt-3 mb-1"><?= $teacher->full_name ?></h4>
                    <div>
                        <span class="badge bg-primary"><?= $teacher->nig ?></span>
                        <span class="badge bg-<?= $teacher->user->is_active ? 'success' : 'danger' ?> ms-2">
                            <?= $teacher->user->is_active ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                </div>
                
                <hr>
                
                <div class="teacher-info-list">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-envelope me-2"></i> Email</div>
                        <div class="info-value"><?= $teacher->user->email ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-venus-mars me-2"></i> Gender</div>
                        <div class="info-value"><?= ucfirst($teacher->gender) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-phone me-2"></i> Phone</div>
                        <div class="info-value"><?= $teacher->phone_number ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-graduation-cap me-2"></i> Qualification</div>
                        <div class="info-value"><?= $teacher->qualification ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-chalkboard-teacher me-2"></i> Specialization</div>
                        <div class="info-value"><?= $teacher->specialization ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-briefcase me-2"></i> Experience</div>
                        <div class="info-value"><?= $teacher->experience_years ?> years</div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-user-plus me-2"></i> Registered</div>
                        <div class="info-value"><?= date('d M Y', strtotime($teacher->created_at)) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Assigned Courses Column -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Assigned Courses</h5>
                <a href="<?= base_url('admin/teachers/assign_course/' . $teacher->id) ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle me-1"></i> Assign New Course
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($assigned_courses)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                        <p class="mb-0">No courses have been assigned to this teacher yet.</p>
                        <button class="btn btn-primary btn-sm mt-3" onclick="window.location.href='<?= base_url('admin/teachers/assign_course/' . $teacher->id) ?>'">
                            <i class="fas fa-plus-circle me-1"></i> Assign Course
                        </button>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Code</th>
                                    <th>Academic Year</th>
                                    <th>Semester</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assigned_courses as $course): ?>
                                    <tr>
                                        <td><?= $course->course_name ?></td>
                                        <td><span class="badge bg-info"><?= $course->course_code ?></span></td>
                                        <td><?= $course->academic_year ?></td>
                                        <td>
                                            <?php 
                                                switch($course->semester) {
                                                    case '1':
                                                        echo 'First';
                                                        break;
                                                    case '2':
                                                        echo 'Second';
                                                        break;
                                                    case 'summer':
                                                        echo 'Summer';
                                                        break;
                                                    default:
                                                        echo $course->semester;
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($course->status === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($course->status === 'active'): ?>
                                                <a href="javascript:void(0);" onclick="confirmUnassign(<?= $course->id ?>)" class="btn btn-sm btn-warning" title="Unassign Course">
                                                    <i class="fas fa-times-circle"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled title="Already Unassigned">
                                                    <i class="fas fa-times-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="text-muted mt-3">
                        <small><i class="fas fa-info-circle me-1"></i> Showing all assigned courses for <?= $teacher->full_name ?> (<?= count($assigned_courses) ?> courses). Current academic year is <strong><?= $current_year ?></strong> and semester is <strong><?= ucfirst($current_semester) ?></strong>.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Reset Password Confirmation Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="resetPasswordModalLabel">Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to reset the password for <strong><?= $teacher->full_name ?></strong>?</p>
                <p>A new password will be generated and sent to the teacher's email: <strong><?= $teacher->user->email ?></strong>.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="javascript:void(0);" id="resetPasswordButton" class="btn btn-warning">Reset Password</a>
            </div>
        </div>
    </div>
</div>

<!-- Unassign Course Confirmation Modal -->
<div class="modal fade" id="unassignModal" tabindex="-1" aria-labelledby="unassignModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="unassignModalLabel">Unassign Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to unassign this course from <strong><?= $teacher->full_name ?></strong>?</p>
                <p class="text-warning"><i class="fas fa-exclamation-triangle me-2"></i> This will set the course status to inactive for this teacher.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="javascript:void(0);" id="unassignButton" class="btn btn-warning">Unassign Course</a>
            </div>
        </div>
    </div>
</div>

<!-- Delete Teacher Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong><?= $teacher->full_name ?></strong>? This action cannot be undone.</p>
                <p class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i> Deleting this teacher will also remove all associated data, including attendance records.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="javascript:void(0);" id="deleteButton" class="btn btn-danger">Delete Teacher</a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Modals -->
<script>
    function confirmResetPassword(id) {
        const resetPasswordModal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
        const resetPasswordButton = document.getElementById('resetPasswordButton');
        resetPasswordButton.href = '<?= base_url('admin/teachers/reset_password/') ?>' + id;
        resetPasswordModal.show();
    }
    
    function confirmUnassign(id) {
        const unassignModal = new bootstrap.Modal(document.getElementById('unassignModal'));
        const unassignButton = document.getElementById('unassignButton');
        unassignButton.href = '<?= base_url('admin/teachers/unassign_course/') ?>' + id;
        unassignModal.show();
    }
    
    function confirmDelete(id) {
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        const deleteButton = document.getElementById('deleteButton');
        deleteButton.href = '<?= base_url('admin/teachers/delete/') ?>' + id;
        deleteModal.show();
    }
</script>

<!-- Custom CSS for Teacher Info -->
<style>
    .teacher-avatar {
        border: 5px solid rgba(0, 0, 0, 0.1);
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }
    
    .teacher-info-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .info-item {
        padding-bottom: 0.75rem;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }
    
    .info-label {
        color: #6c757d;
        font-size: 0.875rem;
        margin-bottom: 0.25rem;
    }
    
    .info-value {
        font-weight: 500;
        word-break: break-word;
    }
</style>