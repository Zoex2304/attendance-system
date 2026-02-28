<!-- Views/admin/courses/enrollments.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Course Enrollments: <?= $course->name ?> (<?= $course->code ?>)</h1>
        <div>
            <a href="<?= base_url('admin/courses/add_student/' . $course->id) ?>" class="d-none d-sm-inline-block btn btn-success shadow-sm mr-2">
                <i class="fas fa-user-plus fa-sm text-white-50"></i> Add Student
            </a>
            <a href="<?= base_url('admin/courses/view/' . $course->id) ?>" class="d-none d-sm-inline-block btn btn-info shadow-sm mr-2">
                <i class="fas fa-eye fa-sm text-white-50"></i> View Course
            </a>
            <a href="<?= base_url('admin/courses') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Courses
            </a>
        </div>
    </div>

    <!-- Course Info Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Course Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <p><strong>Course:</strong> <?= $course->name ?> (<?= $course->code ?>)</p>
                    <p><strong>Program:</strong> <?= $course->program->name ?></p>
                </div>
                <div class="col-md-4">
                    <p><strong>Credits:</strong> <?= $course->credits ?> SKS</p>
                    <p><strong>Status:</strong> 
                        <span class="badge badge-<?= $course->is_active ? 'success' : 'secondary' ?>">
                            <?= $course->is_active ? 'Active' : 'Inactive' ?>
                        </span>
                    </p>
                </div>
                <div class="col-md-4">
                    <p><strong>Academic Year:</strong> <?= $filters['academic_year'] ?></p>
                    <p><strong>Semester:</strong> <?= $semester_options[$filters['semester']] ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Enrollment Statistics Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Enrollment Statistics</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body py-3">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Enrollments</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $enrollment_stats->total_enrollments ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body py-3">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Active Enrollments</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $enrollment_stats->by_status['active'] ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body py-3">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Approved</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $enrollment_stats->by_approval['approved'] ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body py-3">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Pending Approval</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $enrollment_stats->by_approval['pending'] ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Breakdown -->
            <div class="row mt-3">
                <div class="col-md-12">
                    <h6 class="font-weight-bold">Enrollment Status Breakdown</h6>
                    <div class="progress" style="height: 30px;">
                        <?php if ($enrollment_stats->by_status['active'] > 0): ?>
                            <div class="progress-bar bg-success" style="width: <?= ($enrollment_stats->by_status['active'] / $enrollment_stats->total_enrollments) * 100 ?>%">
                                Active (<?= $enrollment_stats->by_status['active'] ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($enrollment_stats->by_status['dropped'] > 0): ?>
                            <div class="progress-bar bg-warning" style="width: <?= ($enrollment_stats->by_status['dropped'] / $enrollment_stats->total_enrollments) * 100 ?>%">
                                Dropped (<?= $enrollment_stats->by_status['dropped'] ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($enrollment_stats->by_status['completed'] > 0): ?>
                            <div class="progress-bar bg-info" style="width: <?= ($enrollment_stats->by_status['completed'] / $enrollment_stats->total_enrollments) * 100 ?>%">
                                Completed (<?= $enrollment_stats->by_status['completed'] ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($enrollment_stats->by_status['failed'] > 0): ?>
                            <div class="progress-bar bg-danger" style="width: <?= ($enrollment_stats->by_status['failed'] / $enrollment_stats->total_enrollments) * 100 ?>%">
                                Failed (<?= $enrollment_stats->by_status['failed'] ?>)
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Approval Breakdown -->
            <div class="row mt-3">
                <div class="col-md-12">
                    <h6 class="font-weight-bold">Approval Status</h6>
                    <div class="progress" style="height: 30px;">
                        <?php if ($enrollment_stats->by_approval['approved'] > 0): ?>
                            <div class="progress-bar bg-info" style="width: <?= ($enrollment_stats->by_approval['approved'] / $enrollment_stats->total_enrollments) * 100 ?>%">
                                Approved (<?= $enrollment_stats->by_approval['approved'] ?>)
                            </div>
                        <?php endif; ?>
                        <?php if ($enrollment_stats->by_approval['pending'] > 0): ?>
                            <div class="progress-bar bg-warning" style="width: <?= ($enrollment_stats->by_approval['pending'] / $enrollment_stats->total_enrollments) * 100 ?>%">
                                Pending (<?= $enrollment_stats->by_approval['pending'] ?>)
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Grade Distribution (if available) -->
            <?php if (!empty($enrollment_stats->by_grade)): ?>
            <div class="row mt-3">
                <div class="col-md-12">
                    <h6 class="font-weight-bold">Grade Distribution</h6>
                    <div class="row">
                        <?php foreach ($enrollment_stats->by_grade as $grade => $count): ?>
                            <div class="col-md-2 mb-2">
                                <div class="card bg-light text-dark">
                                    <div class="card-body py-2 text-center">
                                        <div class="font-weight-bold"><?= $grade ?></div>
                                        <div><?= $count ?> students</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filter Enrollments</h6>
            <button class="btn btn-sm btn-link" type="button" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="true" aria-controls="filterCollapse">
                <i class="fas fa-filter"></i> Toggle Filters
            </button>
        </div>
        <div class="collapse show" id="filterCollapse">
            <div class="card-body">
                <form action="<?= base_url('admin/courses/enrollments/' . $course->id) ?>" method="GET">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="academic_year">Academic Year:</label>
                            <select class="form-control" id="academic_year" name="academic_year">
                                <?php foreach ($academic_years as $year => $label): ?>
                                    <option value="<?= $year ?>" <?= $filters['academic_year'] == $year ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="semester">Semester:</label>
                            <select class="form-control" id="semester" name="semester">
                                <?php foreach ($semester_options as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $filters['semester'] == $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="status">Status:</label>
                            <select class="form-control" id="status" name="status">
                                <option value="">-- All Status --</option>
                                <?php foreach ($status_options as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= isset($filters['status']) && $filters['status'] == $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="is_approved">Approval:</label>
                            <select class="form-control" id="is_approved" name="is_approved">
                                <option value="">-- All --</option>
                                <option value="1" <?= isset($filters['is_approved']) && $filters['is_approved'] == '1' ? 'selected' : '' ?>>Approved</option>
                                <option value="0" <?= isset($filters['is_approved']) && $filters['is_approved'] == '0' ? 'selected' : '' ?>>Pending</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 text-right">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="<?= base_url('admin/courses/enrollments/' . $course->id) ?>" class="btn btn-secondary ml-2">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Enrollments Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Enrolled Students</h6>
        </div>
        <div class="card-body">
            <?php if (empty($enrollments)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No students enrolled.</p>
                    <p>Add students to this course to see them here.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="enrollmentsTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>NIM</th>
                                <th>Status</th>
                                <th>Grade</th>
                                <th>Approval</th>
                                <th>Enrollment Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments as $enrollment): ?>
                                <tr>
                                    <td><?= $enrollment->student_name ?></td>
                                    <td><?= $enrollment->nim ?></td>
                                    <td>
                                        <span class="badge badge-
                                            <?= $enrollment->status == 'active' ? 'success' : 
                                               ($enrollment->status == 'dropped' ? 'warning' : 
                                               ($enrollment->status == 'completed' ? 'info' : 'danger')) ?>">
                                            <?= ucfirst($enrollment->status) ?>
                                        </span>
                                    </td>
                                    <td><?= $enrollment->grade ? $enrollment->grade : '-' ?></td>
                                    <td>
                                        <?php if ($enrollment->is_approved): ?>
                                            <span class="badge badge-info">Approved</span>
                                            <div class="small text-muted">
                                                By: <?= $enrollment->approved_by_name ?? 'System' ?><br>
                                                <?= $enrollment->approved_at ? date('d M Y H:i', strtotime($enrollment->approved_at)) : '' ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d M Y', strtotime($enrollment->created_at)) ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/students/view/' . $enrollment->student_id) ?>" class="btn btn-sm btn-info" title="View Student">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <a href="<?= base_url('admin/courses/update_enrollment/' . $enrollment->id) ?>" class="btn btn-sm btn-primary" title="Update Status">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <?php if (!$enrollment->is_approved): ?>
                                                <a href="<?= base_url('admin/courses/approve_enrollment/' . $enrollment->id) ?>" class="btn btn-sm btn-success" title="Approve" onclick="return confirm('Are you sure you want to approve this enrollment?');">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#enrollmentsTable').DataTable({
        "order": [[ 1, "asc" ]],
        "columnDefs": [
            {"orderable": false, "targets": [6]}
        ]
    });
    
    // Initialize select2 for better dropdowns
    if ($.fn.select2) {
        $('#academic_year, #semester, #status, #is_approved').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    }
});
</script>