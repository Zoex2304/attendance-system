<!-- 
Views/teacher/schedules/index.php
Teacher Schedules List
-->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">My Teaching Schedule</h1>
        <div>
            <a href="<?= base_url('teacher/schedules/calendar') ?>" class="d-none d-sm-inline-block btn btn-info shadow-sm">
                <i class="fas fa-calendar-week fa-sm text-white-50"></i> Weekly Calendar View
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filter Options</h6>
            <button class="btn btn-sm btn-link" type="button" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="true" aria-controls="filterCollapse">
                <i class="fas fa-filter"></i> Toggle Filters
            </button>
        </div>
        <div class="collapse show" id="filterCollapse">
            <div class="card-body">
                <form action="<?= base_url('teacher/schedules') ?>" method="GET" class="mb-0">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="academic_year">Academic Year:</label>
                            <select class="form-control" id="academic_year" name="academic_year">
                                <?php foreach ($academic_years as $year => $label): ?>
                                    <option value="<?= $year ?>" <?= $year == $filters['academic_year'] ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="semester">Semester:</label>
                            <select class="form-control" id="semester" name="semester">
                                <option value="1" <?= $filters['semester'] == '1' ? 'selected' : '' ?>>First Semester</option>
                                <option value="2" <?= $filters['semester'] == '2' ? 'selected' : '' ?>>Second Semester</option>
                                <option value="summer" <?= $filters['semester'] == 'summer' ? 'selected' : '' ?>>Summer</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3 d-flex align-items-end">
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search fa-sm"></i> Apply Filters
                                </button>
                                <a href="<?= base_url('teacher/schedules') ?>" class="btn btn-secondary ml-2">
                                    <i class="fas fa-redo fa-sm"></i> Reset
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Current Date Info -->
    <div class="alert alert-info shadow mb-4">
        <div class="row">
            <div class="col-md-4">
                <div class="d-flex align-items-center">
                    <i class="far fa-calendar-alt fa-2x mr-3"></i>
                    <div>
                        <h5 class="alert-heading mb-0">Today</h5>
                        <div><?= date('l, d F Y') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="d-flex align-items-center">
                    <i class="far fa-clock fa-2x mr-3"></i>
                    <div>
                        <h5 class="alert-heading mb-0">Current Time</h5>
                        <div id="currentTime"><?= date('H:i:s') ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Schedules Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Course Schedules</h6>
        </div>
        <div class="card-body">
            <?php if (empty($schedules)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-gray-300 mb-3"></i>
                    <p class="lead mb-0">No schedules found for this period.</p>
                    <p>Try adjusting your filter criteria or contact the admin if you believe this is an error.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="schedulesTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Course</th>
                                <th>Room</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <?php 
                                    // Determine if this is the current day and current time
                                    $is_today = (strtolower(date('l')) == $schedule->day_of_week);
                                    $is_now = false;
                                    
                                    if ($is_today) {
                                        $current_time = time();
                                        $start_time = strtotime(date('Y-m-d ') . $schedule->start_time);
                                        $end_time = strtotime(date('Y-m-d ') . $schedule->end_time);
                                        
                                        $is_now = ($current_time >= $start_time && $current_time <= $end_time);
                                    }
                                ?>
                                <tr class="<?= $is_now ? 'table-primary' : ($is_today ? 'table-info' : '') ?>">
                                    <td>
                                        <strong><?= ucfirst($schedule->day_of_week) ?></strong>
                                        <?php if ($is_today): ?>
                                            <span class="badge badge-primary ml-2">Today</span>
                                        <?php endif; ?>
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
                                        <?php if ($is_now): ?>
                                            <span class="badge badge-success">In Progress</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold"><?= $schedule->course_name ?></div>
                                        <div class="small text-muted"><?= $schedule->course_code ?></div>
                                        <div class="small text-muted"><?= $schedule->program_name ?></div>
                                    </td>
                                    <td>
                                        <?= $schedule->room ?>
                                        <?= $schedule->building ? ', ' . $schedule->building : '' ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $schedule->is_active ? 'success' : 'secondary' ?>">
                                            <?= $schedule->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= base_url('teacher/schedules/view/' . $schedule->id) ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <?php if ($is_now && $schedule->is_active): ?>
                                            <a href="<?= base_url('teacher/attendance/generate_qr_code') ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-qrcode"></i> Generate QR
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Today's Sessions Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Today's Sessions</h6>
        </div>
        <div class="card-body">
            <?php
                // Filter schedules for today only
                $today_schedules = array_filter($schedules, function($schedule) {
                    return strtolower(date('l')) == $schedule->day_of_week;
                });
            ?>
            
            <?php if (empty($today_schedules)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-1"></i>
                    You don't have any scheduled classes today.
                </div>
            <?php else: ?>
                <div class="timeline position-relative">
                    <?php 
                        // Sort schedules by start time
                        usort($today_schedules, function($a, $b) {
                            return strtotime($a->start_time) - strtotime($b->start_time);
                        });
                        
                        $current_time = time();
                    ?>
                    
                    <?php foreach ($today_schedules as $index => $schedule): ?>
                        <?php
                            $start_time = strtotime(date('Y-m-d ') . $schedule->start_time);
                            $end_time = strtotime(date('Y-m-d ') . $schedule->end_time);
                            
                            $status = '';
                            if ($current_time < $start_time) {
                                $status = 'upcoming';
                                $status_text = 'Upcoming';
                                $icon_class = 'far fa-clock';
                                $time_class = 'text-success';
                            } else {
                                $status = 'completed';
                                $status_text = 'Completed';
                                $icon_class = 'fas fa-check-circle';
                                $time_class = 'text-muted';
                            }
                        ?>
                        
                        <div class="timeline-item mb-4">
                            <div class="row">
                                <div class="col-md-2 text-center">
                                    <div class="timeline-date <?= $time_class ?>">
                                        <h4><?= date('H:i', strtotime($schedule->start_time)) ?></h4>
                                        <p class="mb-0"><?= date('H:i', strtotime($schedule->end_time)) ?></p>
                                    </div>
                                </div>
                                <div class="col-md-10">
                                    <div class="card <?= $status == 'active' ? 'border-left-success' : ($status == 'upcoming' ? 'border-left-info' : 'border-left-secondary') ?> shadow h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h5 class="m-0 font-weight-bold"><?= $schedule->course_name ?> (<?= $schedule->course_code ?>)</h5>
                                                <span class="badge badge-<?= $status == 'active' ? 'success' : ($status == 'upcoming' ? 'info' : 'secondary') ?> p-2">
                                                    <i class="<?= $icon_class ?> mr-1"></i> <?= $status_text ?>
                                                </span>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <p class="mb-1"><i class="fas fa-map-marker-alt text-primary mr-2"></i> <?= $schedule->room ?>, <?= $schedule->building ?></p>
                                                </div>
                                                <div class="col-md-4">
                                                    <p class="mb-1"><i class="fas fa-clock text-primary mr-2"></i> <?= round((strtotime($schedule->end_time) - strtotime($schedule->start_time)) / 60) ?> minutes</p>
                                                </div>
                                                <div class="col-md-4 text-right">
                                                    <?php if ($status == 'active' && $schedule->is_active): ?>
                                                        <a href="<?= base_url('teacher/attendance/generate_qr_code') ?>" class="btn btn-success btn-sm">
                                                            <i class="fas fa-qrcode mr-1"></i> Generate QR Code
                                                        </a>
                                                    <?php elseif ($status == 'upcoming'): ?>
                                                        <button class="btn btn-outline-info btn-sm" disabled>
                                                            <i class="fas fa-hourglass-half mr-1"></i> Waiting to Start
                                                        </button>
                                                    <?php else: ?>
                                                        <a href="<?= base_url('teacher/attendance/manual_entry?course_id=' . $schedule->course_id) ?>" class="btn btn-outline-secondary btn-sm">
                                                            <i class="fas fa-user-check mr-1"></i> Manual Entry
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .timeline::before {
        content: '';
        position: absolute;
        top: 0;
        left: 16.67%;
        height: 100%;
        width: 2px;
        background-color: #e3e6f0;
    }
    
    .timeline-date {
        position: relative;
        background-color: #fff;
        z-index: 1;
    }
    
    .timeline-date::after {
        content: '';
        position: absolute;
        top: 50%;
        right: -10px;
        width: 20px;
        height: 2px;
        background-color: #e3e6f0;
        z-index: -1;
    }
</style>

<script>
    $(document).ready(function() {
        // Initialize select2 for better dropdowns
        if ($.fn.select2) {
            $('#academic_year, #semester').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }
        
        // Initialize DataTables
        if ($.fn.DataTable) {
            $('#schedulesTable').DataTable({
                "paging": false,
                "ordering": true,
                "info": false,
                "searching": false,
                "responsive": true,
                "columnDefs": [
                    {"orderable": false, "targets": [5]} // Disable sorting on Actions column
                ],
                "order": [[ 0, "asc" ], [ 1, "asc" ]] // Order by day, then time
            });
        }
        
        // Update current time
        function updateCurrentTime() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            
            $('#currentTime').text(`${hours}:${minutes}:${seconds}`);
            
            // Refresh the page every 5 minutes to update session statuses
            if (minutes % 5 === 0 && seconds === 0) {
                location.reload();
            }
        }
        
        // Update time every second
        setInterval(updateCurrentTime, 1000);
    });
</script>