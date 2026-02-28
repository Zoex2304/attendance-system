<!-- views/admin/schedules/index.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Course Schedules</h1>
        <div>
            <a href="<?= base_url('admin/schedules/weekly_view') ?>" class="d-none d-sm-inline-block btn btn-info shadow-sm mr-2">
                <i class="fas fa-calendar-week fa-sm text-white-50"></i> Weekly View
            </a>
            <a href="<?= base_url('admin/schedules/create') ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
                <i class="fas fa-plus fa-sm text-white-50"></i> Add New Schedule
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filter Schedules</h6>
            <button class="btn btn-sm btn-link" type="button" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="true" aria-controls="filterCollapse">
                <i class="fas fa-filter"></i> Toggle Filters
            </button>
        </div>
        <div class="collapse show" id="filterCollapse">
            <div class="card-body">
                <form action="<?= base_url('admin/schedules') ?>" method="GET" id="scheduleFilterForm">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="search">Search:</label>
                            <input type="text" class="form-control filter-item" id="search" name="search" value="<?= $filters['search'] ?? '' ?>"
                                placeholder="Course or teacher name">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="teacher_id">Teacher:</label>
                            <select class="form-control filter-item" id="teacher_id" name="teacher_id">
                                <option value="">-- All Teachers --</option>
                                <?php foreach ($teacher_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= isset($filters['teacher_id']) && $filters['teacher_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="course_id">Course:</label>
                            <select class="form-control filter-item" id="course_id" name="course_id">
                                <option value="">-- All Courses --</option>
                                <?php foreach ($course_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= isset($filters['course_id']) && $filters['course_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="academic_year">Academic Year:</label>
                            <select class="form-control filter-item" id="academic_year" name="academic_year">
                                <option value="">-- All Years --</option>
                                <?php foreach ($academic_years as $year => $label): ?>
                                    <option value="<?= $year ?>" <?= isset($filters['academic_year']) && $filters['academic_year'] == $year ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="semester">Semester:</label>
                            <select class="form-control filter-item" id="semester" name="semester">
                                <option value="">-- All Semesters --</option>
                                <option value="1" <?= isset($filters['semester']) && $filters['semester'] == '1' ? 'selected' : '' ?>>First Semester</option>
                                <option value="2" <?= isset($filters['semester']) && $filters['semester'] == '2' ? 'selected' : '' ?>>Second Semester</option>
                                <option value="summer" <?= isset($filters['semester']) && $filters['semester'] == 'summer' ? 'selected' : '' ?>>Summer</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="day_of_week">Day:</label>
                            <select class="form-control filter-item" id="day_of_week" name="day_of_week">
                                <option value="">-- All Days --</option>
                                <?php foreach ($day_options as $day => $label): ?>
                                    <option value="<?= $day ?>" <?= isset($filters['day_of_week']) && $filters['day_of_week'] == $day ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="is_active">Status:</label>
                            <select class="form-control filter-item" id="is_active" name="is_active">
                                <option value="">-- All Status --</option>
                                <option value="1" <?= isset($filters['is_active']) && $filters['is_active'] === '1' ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= isset($filters['is_active']) && $filters['is_active'] === '0' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="room_id">Room:</label>
                            <select class="form-control filter-item" id="room_id" name="room_id">
                                <option value="">-- All Rooms --</option>
                                <?php foreach ($room_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= isset($filters['room_id']) && $filters['room_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3 d-flex align-items-end">
                            <div>
                                <button type="submit" class="btn btn-primary" id="applyFiltersBtn">
                                    <i class="fas fa-search fa-sm"></i> Apply Filters
                                </button>
                                <a href="<?= base_url('admin/schedules') ?>" class="btn btn-secondary ml-2" id="resetFiltersBtn">
                                    <i class="fas fa-redo fa-sm"></i> Reset
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Schedules Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Course Schedules List</h6>
        </div>
        <div class="card-body">
            <?php if (empty($schedules)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No schedules found.</p>
                    <p>Try adjusting your search criteria or add a new schedule.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="schedulesTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Teacher</th>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Room</th>
                                <th>Academic Period</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Define day badge colors with hex values
                            $dayColors = [
                                'monday' => '#007bff',      // Blue
                                'tuesday' => '#28a745',     // Green
                                'wednesday' => '#dc3545',   // Red
                                'thursday' => '#ffc107',    // Yellow
                                'friday' => '#17a2b8',      // Light blue
                                'saturday' => '#343a40',    // Dark
                                'sunday' => '#6c757d'       // Gray
                            ];

                            // Define text colors (for contrast)
                            $dayTextColors = [
                                'monday' => '#ffffff',     // White text for blue background
                                'tuesday' => '#ffffff',    // White text for green background
                                'wednesday' => '#ffffff',  // White text for red background
                                'thursday' => '#212529',   // Dark text for yellow background
                                'friday' => '#ffffff',     // White text for light blue background
                                'saturday' => '#ffffff',   // White text for dark background
                                'sunday' => '#ffffff'      // White text for gray background
                            ];

                            foreach ($schedules as $schedule):
                                $dayColor = $dayColors[strtolower($schedule->day_of_week)] ?? '#007bff';
                                $dayTextColor = $dayTextColors[strtolower($schedule->day_of_week)] ?? '#ffffff';
                            ?>
                                <tr>
                                    <td>
                                        <div class="font-weight-bold"><?= $schedule->course_name ?></div>
                                        <div class="small text-muted"><?= $schedule->course_code ?></div>
                                    </td>
                                    <td>
                                        <div><?= $schedule->teacher_name ?></div>
                                        <div class="small text-muted"><?= $schedule->teacher_nig ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background-color: <?= $dayColor ?>; color: <?= $dayTextColor ?>;">
                                            <?= ucfirst($schedule->day_of_week) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= date('H:i', strtotime($schedule->start_time)) ?> -
                                        <?= date('H:i', strtotime($schedule->end_time)) ?>
                                        <div class="small text-muted">
                                            <?php
                                            $start = strtotime($schedule->start_time);
                                            $end = strtotime($schedule->end_time);
                                            $duration = round(($end - $start) / 60);
                                            echo $duration . ' minutes';
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (isset($room_data[$schedule->id]) && !empty($room_data[$schedule->id]->room_id) && !empty($room_data[$schedule->id]->room_name)): ?>
                                            <div><?= $room_data[$schedule->id]->room_name ?> <?= !empty($room_data[$schedule->id]->room_number) ? '(' . $room_data[$schedule->id]->room_number . ')' : '' ?></div>
                                            <div class="small text-muted"><?= !empty($room_data[$schedule->id]->building_name) ? $room_data[$schedule->id]->building_name : '' ?></div>
                                        <?php else: ?>
                                            <span class="text-muted">Not assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?= $schedule->academic_year ?></div>
                                        <div class="small text-muted">
                                            <?= $schedule->semester == '1' ? 'First Semester' : ($schedule->semester == '2' ? 'Second Semester' : 'Summer') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background-color: <?= $schedule->is_active ? '#28a745' : '#6c757d' ?>; color: #ffffff;">
                                            <?= $schedule->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= base_url('admin/schedules/view/' . $schedule->id) ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/schedules/edit/' . $schedule->id) ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="javascript:void(0);" class="btn btn-sm btn-danger" title="Delete"
                                                onclick="return showDeleteConfirmation('<?= base_url('admin/schedules/delete/' . $schedule->id) ?>', 'schedule');">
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
                            <?= $pagination['total_records'] ?> schedules
                        </div>
                        <nav aria-label="Page navigation">
                            <ul class="pagination">
                                <?php if ($pagination['page'] > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/schedules?' . http_build_query(array_merge($filters, ['page' => 1]))) ?>" aria-label="First">
                                            <span aria-hidden="true">&laquo;&laquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/schedules?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] - 1]))) ?>" aria-label="Previous">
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
                                        <a class="page-link" href="<?= base_url('admin/schedules?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/schedules?' . http_build_query(array_merge($filters, ['page' => $pagination['page'] + 1]))) ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= base_url('admin/schedules?' . http_build_query(array_merge($filters, ['page' => $pagination['total_pages']]))) ?>" aria-label="Last">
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
        // Store the initial state of the filter collapse
        var initialFilterState = $('#filterCollapse').hasClass('show');

        // Store the filter state in localStorage
        if (localStorage.getItem('scheduleFilterState') === null) {
            localStorage.setItem('scheduleFilterState', initialFilterState);
        } else {
            // Apply saved state
            var savedState = localStorage.getItem('scheduleFilterState') === 'true';
            if (savedState) {
                $('#filterCollapse').addClass('show');
            } else {
                $('#filterCollapse').removeClass('show');
            }
        }

        // Update localStorage when toggle button is clicked
        $('[data-toggle="collapse"][data-target="#filterCollapse"]').on('click', function() {
            setTimeout(function() {
                var isVisible = $('#filterCollapse').hasClass('show');
                localStorage.setItem('scheduleFilterState', isVisible);
            }, 50);
        });

        // Initialize select2 for better dropdowns
        if ($.fn.select2) {
            $('#teacher_id, #course_id, #academic_year, #semester, #day_of_week, #is_active, #room_id').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Apply filters automatically when any filter changes (without needing to press Enter)
        var filterTimeout;
        $('.filter-item').on('change', function() {
            clearTimeout(filterTimeout);
            filterTimeout = setTimeout(function() {
                $('#scheduleFilterForm').submit();
            }, 300); // Small delay to prevent multiple rapid submissions
        });

        // For search field, use keyup event with a delay
        $('#search').on('keyup', function() {
            clearTimeout(filterTimeout);

            // If search is empty, redirect to reset page
            if ($(this).val() === '') {
                window.location.href = '<?= base_url('admin/schedules') ?>';
                return;
            }

            filterTimeout = setTimeout(function() {
                $('#scheduleFilterForm').submit();
            }, 500); // Longer delay for typing
        });

        // Add event handler for select2 changes which don't trigger normal change event
        $('select.filter-item').on('select2:select', function(e) {
            clearTimeout(filterTimeout);
            filterTimeout = setTimeout(function() {
                $('#scheduleFilterForm').submit();
            }, 300);
        });

        // Initialize DataTable with searching disabled (we use our own filters)
        if ($.fn.DataTable) {
            $('#schedulesTable').DataTable({
                "paging": false,
                "searching": false,
                "ordering": true,
                "info": false,
                "autoWidth": false,
                "responsive": true,
                "columnDefs": [{
                    "orderable": false,
                    "targets": [7]
                }] // Disable sorting on action column
            });
        }
    });
</script>