<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Programs</h1>
        <a href="<?= base_url('admin/programs/create') ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Add New Program
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filter Programs</h6>
            <button class="btn btn-sm btn-link" type="button" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="true">
                <i class="fas fa-filter"></i> Toggle Filters
            </button>
        </div>
        <div class="collapse show" id="filterCollapse">
            <div class="card-body">
                <form action="<?= base_url('admin/programs') ?>" method="GET">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="name">Program Name:</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= $filters['name'] ?? '' ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="code">Program Code:</label>
                            <input type="text" class="form-control" id="code" name="code" value="<?= $filters['code'] ?? '' ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="is_active">Status:</label>
                            <select class="form-control" id="is_active" name="is_active">
                                <option value="">-- All Status --</option>
                                <option value="1" <?= isset($filters['is_active']) && $filters['is_active'] === '1' ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= isset($filters['is_active']) && $filters['is_active'] === '0' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search fa-sm"></i> Apply Filters
                            </button>
                            <a href="<?= base_url('admin/programs') ?>" class="btn btn-secondary ml-2">
                                <i class="fas fa-redo fa-sm"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Programs Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Programs List</h6>
        </div>
        <div class="card-body">
            <?php if (empty($programs)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-graduation-cap fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No programs found.</p>
                    <p>Try adjusting your search criteria or add a new program.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="programsTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Program Name</th>
                                <th>Program Code</th>
                                <th>Credit Definitions</th>
                                <th>Courses</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($programs as $program): ?>
                                <tr>
                                    <td><?= $program->name ?></td>
                                    <td><?= $program->code ?></td>
                                    <td>
                                        <span class="badge badge-info"><?= $program->credit_definitions_count ?></span>
                                        <a href="<?= base_url('admin/credits/index?program_id=' . $program->id) ?>" class="btn btn-sm btn-link">
                                            View Credit Definitions
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary"><?= $program->courses_count ?></span>
                                        <a href="<?= base_url('admin/courses/index?program_id=' . $program->id) ?>" class="btn btn-sm btn-link">
                                            View Courses
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $program->is_active ? 'success' : 'secondary' ?>">
                                            <?= $program->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/programs/view/' . $program->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/programs/edit/' . $program->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/programs/delete/' . $program->id) ?>" class="btn btn-sm btn-danger" title="Delete"
                                                onclick="return confirm('Are you sure you want to delete this program?');">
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
                            Showing <?= ($pagination['page'] - 1) * $pagination['limit'] + 1 ?> to
                            <?= min($pagination['page'] * $pagination['limit'], $pagination['total_records']) ?> of
                            <?= $pagination['total_records'] ?> programs
                        </div>
                        <nav aria-label="Page navigation">
                            <ul class="pagination">
                                <?php if ($pagination['page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/programs?' . http_build_query(array_merge($filters, ['page' => 1]))) ?>" aria-label="First">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/programs?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Previous">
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
                                        <a class="page-link" href="<?= base_url('admin/programs?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/programs?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/programs?' . http_build_query(array_merge($filters, ['page' => $pagination['total_pages']]))) ?>" aria-label="Last">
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
        // Initialize DataTable
        if ($.fn.DataTable) {
            $('#programsTable').DataTable({
                "paging": false,
                "ordering": true,
                "info": false,
                "searching": false
            });
        }
    });
</script>