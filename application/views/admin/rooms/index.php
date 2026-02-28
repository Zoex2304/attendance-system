<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Rooms</h1>
        <a href="<?= base_url('admin/rooms/create') ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Add New Room
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filter Rooms</h6>
            <button class="btn btn-sm btn-link" type="button" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="true">
                <i class="fas fa-filter"></i> Toggle Filters
            </button>
        </div>
        <div class="collapse show" id="filterCollapse">
            <div class="card-body">
                <form action="<?= base_url('admin/rooms') ?>" method="GET">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="building_id">Building:</label>
                            <select class="form-control" id="building_id" name="building_id">
                                <option value="">-- All Buildings --</option>
                                <?php foreach ($building_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= isset($filters['building_id']) && $filters['building_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="room_number">Room Number:</label>
                            <input type="text" class="form-control" id="room_number" name="room_number" value="<?= isset($filters['room_number']) ? $filters['room_number'] : '' ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="room_type">Room Type:</label>
                            <select class="form-control" id="room_type" name="room_type">
                                <option value="">-- All Types --</option>
                                <option value="classroom" <?= isset($filters['room_type']) && $filters['room_type'] == 'classroom' ? 'selected' : '' ?>>Classroom</option>
                                <option value="lab" <?= isset($filters['room_type']) && $filters['room_type'] == 'lab' ? 'selected' : '' ?>>Laboratory</option>
                                <option value="lecture_hall" <?= isset($filters['room_type']) && $filters['room_type'] == 'lecture_hall' ? 'selected' : '' ?>>Lecture Hall</option>
                                <option value="office" <?= isset($filters['room_type']) && $filters['room_type'] == 'office' ? 'selected' : '' ?>>Office</option>
                                <option value="other" <?= isset($filters['room_type']) && $filters['room_type'] == 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="is_active">Status:</label>
                            <select class="form-control" id="is_active" name="is_active">
                                <option value="">-- All Status --</option>
                                <option value="1" <?= isset($filters['is_active']) && $filters['is_active'] === '1' ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= isset($filters['is_active']) && $filters['is_active'] === '0' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search fa-sm"></i> Apply Filters
                            </button>
                            <a href="<?= base_url('admin/rooms') ?>" class="btn btn-secondary ml-2">
                                <i class="fas fa-redo fa-sm"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Rooms Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Rooms List</h6>
        </div>
        <div class="card-body">
            <?php if (empty($rooms)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-door-open fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No rooms found.</p>
                    <p>Try adjusting your search criteria or add a new room.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="roomsTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Building</th>
                                <th>Room Number</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                                <tr>
                                    <td><?= $room->building_name ?></td>
                                    <td class="font-weight-bold"><?= $room->room_number ?></td>
                                    <td><?= $room->name ?></td>
                                    <td><?= ucfirst(str_replace('_', ' ', $room->room_type)) ?></td>
                                    <td><?= $room->capacity ? $room->capacity : '-' ?></td>
                                    <td>
                                        <span class="badge badge-<?= $room->is_active ? 'success' : 'secondary' ?>">
                                            <?= $room->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/rooms/view/' . $room->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/rooms/edit/' . $room->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($room->schedule_count == 0): ?>
                                                <a href="<?= base_url('admin/rooms/delete/' . $room->id) ?>" class="btn btn-sm btn-danger" title="Delete"
                                                    onclick="return confirm('Are you sure you want to delete this room?');">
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
                <?php if (isset($pagination) && $pagination['total_pages'] > 1): ?>
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div>
                            Showing <?= ($pagination['page'] - 1) * $pagination['limit'] + 1 ?> to
                            <?= min($pagination['page'] * $pagination['limit'], $pagination['total_records']) ?> of
                            <?= $pagination['total_records'] ?> rooms
                        </div>
                        <nav aria-label="Page navigation">
                            <ul class="pagination">
                                <?php if ($pagination['page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/rooms?' . http_build_query(array_merge($filters, ['page' => 1]))) ?>" aria-label="First">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/rooms?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Previous">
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
                                        <a class="page-link" href="<?= base_url('admin/rooms?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/rooms?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/rooms?' . http_build_query(array_merge($filters, ['page' => $pagination['total_pages']]))) ?>" aria-label="Last">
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
            $('#building_id, #room_type, #is_active').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Auto submit form when select fields change
        $('#building_id, #room_type, #is_active').on('change', function() {
            setTimeout(function() {
                $('form').submit();
            }, 100);
        });
    });
</script>