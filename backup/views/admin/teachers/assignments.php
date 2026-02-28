<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\teachers\assignments.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <h1 class="h3 mb-2 text-gray-800">Teacher Course Assignments</h1>
    <p class="mb-4">Manage course assignments for teachers.</p>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filter Assignments</h6>
        </div>
        <div class="card-body">
            <form action="<?= base_url('admin/teachers/assignments') ?>" method="GET">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="teacher_id">Teacher:</label>
                        <select name="teacher_id" id="teacher_id" class="form-control">
                            <?php foreach ($teacher_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= $filters['teacher_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="course_id">Course:</label>
                        <select name="course_id" id="course_id" class="form-control">
                            <?php foreach ($course_options as $id => $name): ?>
                                <option value="<?= $id ?>" <?= $filters['course_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="academic_year">Academic Year:</label>
                        <select name="academic_year" id="academic_year" class="form-control">
                            <?php foreach ($year_options as $year => $label): ?>
                                <option value="<?= $year ?>" <?= $filters['academic_year'] == $year ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="semester">Semester:</label>
                        <select name="semester" id="semester" class="form-control">
                            <?php foreach ($semester_options as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $filters['semester'] == $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="status">Status:</label>
                        <select name="status" id="status" class="form-control">
                            <?php foreach ($status_options as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $filters['status'] == $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="<?= base_url('admin/teachers/assignments') ?>" class="btn btn-secondary ml-2">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Assignments Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Course Assignments</h6>
            <a href="<?= base_url('admin/teachers') ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-user-plus fa-sm text-white-50"></i> Assign New Course
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($assignments)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-clipboard-list fa-3x text-gray-300 mb-3"></i>
                    <p class="mb-0">No assignments found matching your filters.</p>
                    <p>Try adjusting your filter criteria or assign courses to teachers.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Course</th>
                                <th>Program</th>
                                <th>Academic Year</th>
                                <th>Semester</th>
                                <th>Assigned By</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $assignment): ?>
                                <tr>
                                    <td>
                                        <a href="<?= base_url('admin/teachers/view/' . $assignment->teacher_id) ?>">
                                            <?= $assignment->teacher_name ?>
                                        </a>
                                        <small class="d-block text-muted"><?= $assignment->teacher_nig ?></small>
                                    </td>
                                    <td>
                                        <?= $assignment->course_name ?>
                                        <small class="d-block text-muted"><?= $assignment->course_code ?></small>
                                    </td>
                                    <td><?= $assignment->program_name ?></td>
                                    <td><?= $assignment->academic_year ?></td>
                                    <td>
                                        <?= $assignment->semester == 'summer' ? 'Summer' : 'Semester ' . $assignment->semester ?>
                                    </td>
                                    <td><?= $assignment->assigned_by_name ?></td>
                                    <td>
                                        <span class="badge badge-<?= $assignment->status == 'active' ? 'success' : 'secondary' ?>">
                                            <?= ucfirst($assignment->status) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($assignment->status == 'active'): ?>
                                            <a href="<?= base_url('admin/teachers/unassign_course/' . $assignment->id) ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to deactivate this assignment?');">
                                                <i class="fas fa-times"></i> Deactivate
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= base_url('admin/teachers/reactivate_course/' . $assignment->id) ?>" 
                                               class="btn btn-sm btn-success" 
                                               onclick="return confirm('Are you sure you want to reactivate this assignment?');">
                                                <i class="fas fa-check"></i> Reactivate
                                            </a>
                                        <?php endif; ?>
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
                            Showing <?= ($offset + 1) ?> to <?= min($offset + $limit, $pagination['total_records']) ?> of <?= $pagination['total_records'] ?> records
                        </div>
                        <div>
                            <ul class="pagination">
                                <?php if ($pagination['page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/teachers/assignments?' . http_build_query(array_merge($filters, ['page' => 1]))) ?>">
                                            First
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/teachers/assignments?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>">
                                            Previous
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php 
                                    $start_page = max(1, $pagination['page'] - 2);
                                    $end_page = min($pagination['total_pages'], $pagination['page'] + 2);
                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                ?>
                                    <li class="page-item <?= $i == $pagination['page'] ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= base_url('admin/teachers/assignments?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/teachers/assignments?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>">
                                            Next
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/teachers/assignments?' . http_build_query(array_merge($filters, ['page' => $pagination['total_pages']]))) ?>">
                                            Last
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Page level plugins -->
<script>
$(document).ready(function() {
    // Initialize select2 for better dropdown experience
    if ($.fn.select2) {
        $('#teacher_id, #course_id, #academic_year, #semester, #status').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    }
});
</script>