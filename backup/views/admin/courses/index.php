<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\courses\index.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Manage Courses</h1>
        <a href="<?= base_url('admin/courses/create') ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Add New Course
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filter Courses</h6>
            <button class="btn btn-sm btn-link" type="button" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="true" aria-controls="filterCollapse">
                <i class="fas fa-filter"></i> Toggle Filters
            </button>
        </div>
        <div class="collapse show" id="filterCollapse">
            <div class="card-body">
                <form action="<?= base_url('admin/courses') ?>" method="GET">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="name">Course Name:</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= $filters['name'] ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="code">Course Code:</label>
                            <input type="text" class="form-control" id="code" name="code" value="<?= $filters['code'] ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="program_id">Program:</label>
                            <select class="form-control" id="program_id" name="program_id">
                                <?php foreach ($program_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= $filters['program_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="is_active">Status:</label>
                            <select class="form-control" id="is_active" name="is_active">
                                <option value="">-- All Status --</option>
                                <option value="1" <?= $filters['is_active'] === '1' ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= $filters['is_active'] === '0' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-12 text-right">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="<?= base_url('admin/courses') ?>" class="btn btn-secondary ml-2">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Courses Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Courses List</h6>
        </div>
        <div class="card-body">
            <?php if (empty($courses)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-book fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No courses found.</p>
                    <p>Try adjusting your search criteria or add a new course.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="coursesTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Program</th>
                                <th>Sessions</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td><?= $course->name ?></td>
                                    <td><?= $course->code ?></td>
                                    <td><?= $course->program_name ?></td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?= $course->session_count ?? 0 ?> sessions
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $course->is_active ? 'success' : 'secondary' ?>">
                                            <?= $course->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= base_url('admin/courses/edit/' . $course->id) ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="<?= base_url('admin/courses/delete/' . $course->id) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this course?');">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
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
                            Showing <?= ($offset + 1) ?> to <?= min($offset + $limit, $pagination['total_records']) ?> of <?= $pagination['total_records'] ?> courses
                        </div>
                        <nav aria-label="Page navigation">
                            <ul class="pagination">
                                <?php if ($pagination['page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/courses?' . http_build_query(array_merge($filters, ['page' => 1]))) ?>" aria-label="First">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/courses?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php 
                                $start_page = max(1, $pagination['page'] - 2);
                                $end_page = min($pagination['total_pages'], $pagination['page'] + 2);
                                
                                for ($i = $start_page; $i <= $end_page; $i++): 
                                ?>
                                    <li class="page-item <?= $i == $pagination['page'] ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= base_url('admin/courses?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/courses?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/courses?' . http_build_query(array_merge($filters, ['page' => $pagination['total_pages']]))) ?>" aria-label="Last">
                                            <span aria-hidden="true">&raquo;&raquo;</span>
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

<script>
$(document).ready(function() {
    // Initialize DataTable with searching disabled (we use our own filters)
    $('#coursesTable').DataTable({
        "paging": false,
        "searching": false,
        "ordering": true,
        "info": false,
        "autoWidth": false,
        "responsive": true,
        "columnDefs": [
            {"orderable": false, "targets": [5]} // Disable sorting on action column
        ]
    });
    
    // Initialize select2 for better dropdowns
    if ($.fn.select2) {
        $('#program_id, #is_active').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    }
});
</script>