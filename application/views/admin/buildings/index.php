<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Buildings</h1>
        <a href="<?= base_url('admin/buildings/create') ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Add New Building
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filter Buildings</h6>
            <button class="btn btn-sm btn-link" type="button" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="true">
                <i class="fas fa-filter"></i> Toggle Filters
            </button>
        </div>
        <div class="collapse show" id="filterCollapse">
            <div class="card-body">
                <form action="<?= base_url('admin/buildings') ?>" method="GET">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="name">Name:</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= $filters['name'] ?? '' ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="code">Code:</label>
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
                            <a href="<?= base_url('admin/buildings') ?>" class="btn btn-secondary ml-2">
                                <i class="fas fa-redo fa-sm"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Buildings Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Buildings List</h6>
        </div>
        <div class="card-body">
            <?php if (empty($buildings)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-building fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No buildings found.</p>
                    <p>Try adjusting your search criteria or add a new building.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="buildingsTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Code</th>
                                <th>Rooms</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($buildings as $building): ?>
                                <tr>
                                    <td><?= $building->name ?></td>
                                    <td><?= $building->code ?></td>
                                    <td>
                                        <span class="badge badge-info"><?= $building->rooms_count ?></span>
                                        <?php if ($building->rooms_count > 0): ?>
                                            <a href="<?= base_url('admin/rooms?building_id=' . $building->id) ?>" class="small ml-1">View</a>
                                        <?php else: ?>
                                            <!-- PERBAIKAN: Ganti URL tujuan ke admin/rooms/create -->
                                            <a href="<?= base_url('admin/rooms/create?building_id=' . $building->id) ?>" class="small ml-1">Add</a>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $building->address ? nl2br(htmlspecialchars($building->address)) : '-' ?></td>
                                    <td>
                                        <span class="badge badge-<?= $building->is_active ? 'success' : 'secondary' ?>">
                                            <?= $building->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/buildings/view/' . $building->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/buildings/edit/' . $building->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($building->rooms_count == 0): ?>
                                                <a href="<?= base_url('admin/buildings/delete/' . $building->id) ?>" class="btn btn-sm btn-danger" title="Delete"
                                                    onclick="return confirm('Are you sure you want to delete this building?');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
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
                            <?= $pagination['total_records'] ?> buildings
                        </div>
                        <nav aria-label="Page navigation">
                            <ul class="pagination">
                                <?php if ($pagination['page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/buildings?' . http_build_query(array_merge($filters, ['page' => 1]))) ?>" aria-label="First">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/buildings?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Previous">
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
                                        <a class="page-link" href="<?= base_url('admin/buildings?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/buildings?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/buildings?' . http_build_query(array_merge($filters, ['page' => $pagination['total_pages']]))) ?>" aria-label="Last">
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
        // Initialize select2 for better dropdowns
        if ($.fn.select2) {
            $('#is_active').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Initialize DataTable with searching disabled (we use our own filters)
        if ($.fn.DataTable) {
            $('#buildingsTable').DataTable({
                "paging": false,
                "searching": false,
                "ordering": true,
                "info": false,
                "autoWidth": false,
                "responsive": true,
                "columnDefs": [{
                    "orderable": false,
                    "targets": [5] // Disable sorting on action column
                }]
            });
        }
    });
</script>