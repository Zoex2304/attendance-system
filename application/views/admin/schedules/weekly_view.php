<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Weekly Schedule View</h1>
        <a href="<?= base_url('admin/schedules') ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Schedules
        </a>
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
                <form action="<?= base_url('admin/schedules/weekly_view') ?>" method="GET" class="mb-0">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="teacher_id">Teacher:</label>
                            <select class="form-control" id="teacher_id" name="teacher_id">
                                <option value="">-- All Teachers --</option>
                                <?php foreach ($teacher_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= isset($filters['teacher_id']) && $filters['teacher_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="course_id">Course:</label>
                            <select class="form-control" id="course_id" name="course_id">
                                <option value="">-- All Courses --</option>
                                <?php foreach ($course_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= isset($filters['course_id']) && $filters['course_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="academic_year">Academic Year:</label>
                            <select class="form-control" id="academic_year" name="academic_year">
                                <option value="">-- All Years --</option>
                                <?php foreach ($academic_years as $year => $label): ?>
                                    <option value="<?= $year ?>" <?= isset($filters['academic_year']) && $filters['academic_year'] == $year ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="semester">Semester:</label>
                            <select class="form-control" id="semester" name="semester">
                                <option value="">-- All Semesters --</option>
                                <option value="1" <?= isset($filters['semester']) && $filters['semester'] == '1' ? 'selected' : '' ?>>First Semester</option>
                                <option value="2" <?= isset($filters['semester']) && $filters['semester'] == '2' ? 'selected' : '' ?>>Second Semester</option>
                                <option value="summer" <?= isset($filters['semester']) && $filters['semester'] == 'summer' ? 'selected' : '' ?>>Summer</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="date_range">Week:</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <a href="<?= base_url('admin/schedules/weekly_view?' . http_build_query(array_merge($filters, ['week' => $prev_week]))) ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-chevron-left"></i> Previous
                                    </a>
                                </div>
                                <input type="text" class="form-control text-center" id="date_range" 
                                       value="<?= date('d M Y', strtotime($week_start)) ?> - <?= date('d M Y', strtotime($week_end)) ?>"
                                       data-start="<?= $week_start ?>" data-end="<?= $week_end ?>">
                                <div class="input-group-append">
                                    <a href="<?= base_url('admin/schedules/weekly_view?' . http_build_query(array_merge($filters, ['week' => $next_week]))) ?>" class="btn btn-outline-secondary">
                                        Next <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                            <input type="hidden" name="week" id="week_input" value="<?= $week_start ?>,<?= $week_end ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="room_id">Room:</label>
                            <select class="form-control" id="room_id" name="room_id">
                                <option value="">-- All Rooms --</option>
                                <?php foreach ($room_options as $id => $name): ?>
                                    <option value="<?= $id ?>" <?= isset($filters['room_id']) && $filters['room_id'] == $id ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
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
                        <div class="col-md-12 mb-3 d-flex justify-content-end">
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search fa-sm"></i> Apply Filters
                                </button>
                                <a href="<?= base_url('admin/schedules/weekly_view') ?>" class="btn btn-secondary ml-2">
                                    <i class="fas fa-redo fa-sm"></i> Reset
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Weekly Schedule Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Weekly Schedule</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered weekly-calendar" id="weeklyScheduleTable">
                    <thead class="thead-light">
                        <tr>
                            <th class="time-column">Time</th>
                            <?php foreach ($calendar_data['days'] as $day): ?>
                                <?php
                                $is_today = ($calendar_data['day_dates'][$day] == date('Y-m-d'));
                                $day_class = $is_today ? 'today-column' : '';
                                ?>
                                <th class="day-column text-center <?= $day_class ?>">
                                    <?= ucfirst($day) ?><br>
                                    <small><?= date('d M', strtotime($calendar_data['day_dates'][$day])) ?></small>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($calendar_data['time_slots'] as $time): ?>
                            <tr class="<?= (strtotime($time) >= strtotime('12:00:00') && strtotime($time) < strtotime('13:00:00')) ? 'lunch-hour' : '' ?>">
                                <td class="time-column">
                                    <?= date('H:i', strtotime($time)) ?>
                                </td>

                                <?php foreach ($calendar_data['days'] as $day): ?>
                                    <?php
                                    $is_today = ($calendar_data['day_dates'][$day] == date('Y-m-d'));
                                    $cell_class = $is_today ? 'today-column' : '';
                                    ?>
                                    <td class="schedule-cell <?= $cell_class ?>">
                                        <?php if (isset($calendar_data['calendar'][$time][$day]) && $calendar_data['calendar'][$time][$day]): ?>
                                            <?php $schedule = $calendar_data['calendar'][$time][$day]; ?>
                                            <?php
                                            // Determine if this is the first time slot for this schedule
                                            $is_first_slot = false;
                                            if (
                                                !isset($calendar_data['calendar'][date('H:i:s', strtotime($time . ' -30 minutes'))][$day]) ||
                                                (isset($calendar_data['calendar'][date('H:i:s', strtotime($time . ' -30 minutes'))][$day]) &&
                                                $calendar_data['calendar'][date('H:i:s', strtotime($time . ' -30 minutes'))][$day]->id != $schedule->id)
                                            ) {
                                                $is_first_slot = true;
                                            }
                                            ?>

                                            <?php if ($is_first_slot): ?>
                                                <div class="schedule-item 
                                                    <?= $schedule->is_active ? 'bg-primary' : 'bg-secondary' ?> 
                                                    text-white p-1 schedule-<?= $schedule->id ?>"
                                                    data-toggle="tooltip"
                                                    data-html="true"
                                                    data-placement="top"
                                                    title="<?= htmlspecialchars($schedule->course_name) ?> (<?= htmlspecialchars($schedule->course_code) ?>)<br>Teacher: <?= htmlspecialchars($schedule->teacher_name) ?><br>Room: <?= isset($schedule->room_name) ? htmlspecialchars($schedule->room_name) . ', ' . htmlspecialchars($schedule->building_name) : 'Not assigned' ?><br>Time: <?= date('H:i', strtotime($schedule->start_time)) ?> - <?= date('H:i', strtotime($schedule->end_time)) ?>">
                                                    <div class="font-weight-bold"><?= $schedule->course_code ?></div>
                                                    <small>
                                                        <?php if (isset($schedule->room_name)): ?>
                                                            <?= $schedule->room_name ?>
                                                        <?php else: ?>
                                                            No room
                                                        <?php endif; ?>
                                                    </small>
                                                    <div class="small"><?= $schedule->teacher_name ?></div>
                                                    <div class="text-right">
                                                        <a href="<?= base_url('admin/schedules/view/' . $schedule->id) ?>" class="text-white">
                                                            <i class="fas fa-eye fa-xs"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <!-- Continuation of schedule <?= $schedule->id ?> -->
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Legend Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Legend</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <div class="d-flex align-items-center">
                        <div class="legend-item bg-primary"></div>
                        <div class="ml-2">Active Schedule</div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="d-flex align-items-center">
                        <div class="legend-item bg-secondary"></div>
                        <div class="ml-2">Inactive Schedule</div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="d-flex align-items-center">
                        <div class="legend-item lunch-hour"></div>
                        <div class="ml-2">Lunch Hour</div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="d-flex align-items-center">
                        <div class="legend-item today-column"></div>
                        <div class="ml-2">Today</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Add these styles to improve tooltip appearance */
    .tooltip {
        pointer-events: none;
        z-index: 10000;
    }

    .tooltip-inner {
        max-width: 300px;
        padding: 8px 12px;
        text-align: left;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }

    /* Ensure schedule items have proper z-index */
    .schedule-item {
        border-radius: 3px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        height: 100%;
        overflow: hidden;
        font-size: 0.85rem;
        position: relative;
        z-index: 1;
    }

    /* Prevent tooltip from disappearing on hover */
    .schedule-item:hover {
        z-index: 2;
    }

    .weekly-calendar {
        table-layout: fixed;
    }

    .time-column {
        width: 80px;
        font-weight: bold;
        background-color: #f8f9fc;
    }

    .day-column {
        width: calc((100% - 80px) / 7);
    }

    .schedule-cell {
        height: 80px;
        vertical-align: top;
        padding: 2px !important;
    }

    .today-column {
        background-color: rgba(0, 123, 255, 0.05);
    }

    .lunch-hour {
        background-color: #f8f9fa;
    }

    .legend-item {
        width: 20px;
        height: 20px;
        border-radius: 3px;
    }
</style>

<script>
$(document).ready(function() {
    // Initialize select2 for better dropdowns
    if ($.fn.select2) {
        $('#teacher_id, #course_id, #academic_year, #semester, #is_active, #room_id').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    }

    // Enhanced tooltip initialization with proper configuration
    $('[data-toggle="tooltip"]').tooltip({
        html: true,
        container: 'body',
        delay: {
            show: 100,
            hide: 300
        },
        boundary: 'window'
    });

    // Date range picker for week selection
    if ($.fn.daterangepicker) {
        $('#date_range').daterangepicker({
            startDate: moment($('#date_range').data('start')),
            endDate: moment($('#date_range').data('end')),
            opens: 'center',
            locale: {
                format: 'DD MMM YYYY'
            }
        }, function(start, end) {
            // Update the hidden input field with the new dates
            $('#week_input').val(start.format('YYYY-MM-DD') + ',' + end.format('YYYY-MM-DD'));
            
            // Submit the form
            $(this.element).closest('form').submit();
        });
    } else {
        // If daterangepicker is not available, use a simple date picker
        $('#date_range').on('click', function() {
            alert('Please install daterangepicker library for better date selection');
        });
    }
    
    // Today's date
    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];

    // Highlight today's column
    $('.today-column').addClass('font-weight-bold').css('background-color', 'rgba(0, 123, 255, 0.05)');

    // Scroll to current time on page load
    const currentHour = today.getHours();
    const currentMinute = today.getMinutes();

    // Find closest time slot
    let closestTime;
    if (currentMinute < 30) {
        closestTime = `${String(currentHour).padStart(2, '0')}:00`;
    } else {
        closestTime = `${String(currentHour).padStart(2, '0')}:30`;
    }

    // Scroll to current time (with a slight delay to ensure rendering is complete)
    setTimeout(function() {
        const timeCell = $(`td.time-column:contains("${closestTime}")`);
        if (timeCell.length) {
            $('html, body').animate({
                scrollTop: timeCell.offset().top - 200
            }, 500);
        }
    }, 500);
});
</script>