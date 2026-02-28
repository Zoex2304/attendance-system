<!-- 
Views/teacher/schedules/calendar.php
Teacher Weekly Calendar View
-->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Weekly Calendar View</h1>
        <a href="<?= base_url('teacher/schedules') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Schedules
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">View Options</h6>
        </div>
        <div class="card-body">
            <form action="<?= base_url('teacher/schedules/calendar') ?>" method="GET" class="mb-0">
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
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search fa-sm"></i> Apply Filters
                        </button>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <label for="date_range">Week:</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <a href="<?= base_url('teacher/schedules/calendar?' . http_build_query(array_merge($filters, ['week' => $prev_week]))) ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-chevron-left"></i> Previous Week
                                </a>
                            </div>
                            <input type="text" class="form-control text-center" id="date_range" readonly
                                value="<?= date('d M Y', strtotime($monday)) ?> - <?= date('d M Y', strtotime($sunday)) ?>">
                            <div class="input-group-append">
                                <a href="<?= base_url('teacher/schedules/calendar?' . http_build_query(array_merge($filters, ['week' => $next_week]))) ?>" class="btn btn-outline-secondary">
                                    Next Week <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                        <input type="hidden" name="week" value="<?= $filters['week'] ?>">
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Calendar View Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Weekly Schedule Calendar</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered weekly-calendar">
                    <thead>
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
                                        <?php if (isset($calendar_data['calendar'][$time][$day])): ?>
                                            <?php $schedule = $calendar_data['calendar'][$time][$day]; ?>

                                            <?php
                                            // Determine if this is the first time slot for this schedule
                                            $is_first_slot = false;

                                            if (
                                                !isset($calendar_data['calendar'][date('H:i:s', strtotime($time . ' -30 minutes'))][$day]) ||
                                                $calendar_data['calendar'][date('H:i:s', strtotime($time . ' -30 minutes'))][$day] != $schedule
                                            ) {
                                                $is_first_slot = true;
                                            }
                                            ?>

                                            <?php if ($is_first_slot): ?>
                                                <?php
                                                // Determine class based on whether this is a regular schedule or an exception
                                                $item_class = '';

                                                if (isset($schedule->is_cancelled) && $schedule->is_cancelled) {
                                                    $item_class = 'bg-danger';
                                                } elseif (isset($schedule->is_rescheduled) && $schedule->is_rescheduled) {
                                                    $item_class = 'bg-warning text-dark';
                                                } else {
                                                    $item_class = $schedule->is_active ? 'bg-primary' : 'bg-secondary';
                                                }
                                                ?>

                                                <div class="schedule-item <?= $item_class ?> text-white p-1"
                                                    data-toggle="tooltip"
                                                    data-html="true"
                                                    title="<?= isset($schedule->original) ? $schedule->original->course_name : $schedule->course_name ?><br>
                                                            Time: <?= date('H:i', strtotime(isset($schedule->replacement_start_time) ? $schedule->replacement_start_time : $schedule->start_time)) ?> - 
                                                            <?= date('H:i', strtotime(isset($schedule->replacement_end_time) ? $schedule->replacement_end_time : $schedule->end_time)) ?>
                                                            <?= isset($schedule->exception) ? '<br>Reason: ' . htmlspecialchars($schedule->exception->reason) : '' ?>">

                                                    <div class="font-weight-bold">
                                                        <?= isset($schedule->original) ? $schedule->original->course_code : $schedule->course_code ?>

                                                        <?php if (isset($schedule->is_cancelled) && $schedule->is_cancelled): ?>
                                                            <i class="fas fa-ban float-right"></i>
                                                        <?php elseif (isset($schedule->is_rescheduled) && $schedule->is_rescheduled): ?>
                                                            <i class="fas fa-exchange-alt float-right"></i>
                                                        <?php endif; ?>
                                                    </div>

                                                    <small>
                                                        <?= isset($schedule->replacement_room) ? $schedule->replacement_room : (isset($schedule->room) ? $schedule->room : '') ?>
                                                    </small>
                                                </div>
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
                        <div class="ml-2">Regular Session</div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="d-flex align-items-center">
                        <div class="legend-item bg-secondary"></div>
                        <div class="ml-2">Inactive Session</div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="d-flex align-items-center">
                        <div class="legend-item bg-danger"></div>
                        <div class="ml-2">Cancelled Session</div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="d-flex align-items-center">
                        <div class="legend-item bg-warning"></div>
                        <div class="ml-2">Rescheduled Session</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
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

    .schedule-item {
        border-radius: 3px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        height: 100%;
        overflow: hidden;
        font-size: 0.85rem;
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
            $('#academic_year, #semester').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();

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
            closestTime = `${String(currentHour).padStart(2, '0')}:00:00`;
        } else {
            closestTime = `${String(currentHour).padStart(2, '0')}:30:00`;
        }

        // Scroll to current time (with a slight delay to ensure rendering is complete)
        setTimeout(function() {
            const timeCell = $(`td.time-column:contains("${closestTime.substr(0, 5)}")`);
            if (timeCell.length) {
                $('html, body').animate({
                    scrollTop: timeCell.offset().top - 200
                }, 500);
            }
        }, 500);
    });
</script>