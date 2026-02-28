<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\student\dashboard\index.php -->
    <!-- Welcome Card -->
    <div class="col-12 mb-4">
        <div class="card welcome-card">
            <div class="card-body d-flex align-items-center">
                <div class="welcome-avatar">
                    <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="Student" class="rounded-circle">
                </div>
                <div class="welcome-content">
                    <h4 class="welcome-title">Welcome, <?= $student->full_name ?>!</h4>
                    <p class="welcome-text mb-0">
                        <span class="badge bg-primary"><?= $student->nim ?></span>
                        <span class="ms-2"><?= isset($student->program) && isset($student->program->name) ? $student->program->name : 'Program not available' ?></span>
                    </p>
                </div>
                <div class="ms-auto d-none d-md-block">
                    <a href="<?= base_url('student/attendance/scan') ?>" class="btn btn-primary me-2">
                        <i class="fas fa-qrcode me-1"></i> Scan QR Code
                    </a>
                    <a href="<?= base_url('student/attendance/code') ?>" class="btn btn-info">
                        <i class="fas fa-keyboard me-1"></i> Enter Code
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Stats Cards -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-primary">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['attended_sessions']) ?> / <?= number_format($stats['total_sessions']) ?></h5>
                    <p class="stats-text">Total Attendance</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <div class="progress-bar bg-primary" role="progressbar"
                            style="width: <?= $stats['attendance_rate'] ?>%"
                            aria-valuenow="<?= $stats['attendance_rate'] ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"></div>
                    </div>
                    <small class="text-muted"><?= number_format($stats['attendance_rate'], 1) ?>% attendance rate</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-info">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['month_attended']) ?> / <?= number_format($stats['month_sessions']) ?></h5>
                    <p class="stats-text">This Month</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <div class="progress-bar bg-info" role="progressbar"
                            style="width: <?= $stats['month_rate'] ?>%"
                            aria-valuenow="<?= $stats['month_rate'] ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"></div>
                    </div>
                    <small class="text-muted"><?= number_format($stats['month_rate'], 1) ?>% this month</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-success">
                    <i class="fas fa-qrcode"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['qr_scans']) ?></h5>
                    <p class="stats-text">QR Scans</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <?php $qr_percentage = $stats['attended_sessions'] > 0 ? ($stats['qr_scans'] / $stats['attended_sessions']) * 100 : 0; ?>
                        <div class="progress-bar bg-success" role="progressbar"
                            style="width: <?= $qr_percentage ?>%"
                            aria-valuenow="<?= $qr_percentage ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"></div>
                    </div>
                    <small class="text-muted"><?= number_format($qr_percentage, 1) ?>% of attendances</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-warning">
                    <i class="fas fa-keyboard"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['code_entries']) ?></h5>
                    <p class="stats-text">Code Entries</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <?php $code_percentage = $stats['attended_sessions'] > 0 ? ($stats['code_entries'] / $stats['attended_sessions']) * 100 : 0; ?>
                        <div class="progress-bar bg-warning" role="progressbar"
                            style="width: <?= $code_percentage ?>%"
                            aria-valuenow="<?= $code_percentage ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"></div>
                    </div>
                    <small class="text-muted"><?= number_format($code_percentage, 1) ?>% of attendances</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Active Sessions Card -->
    <div class="col-xl-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Active Attendance Sessions</h5>
                <a href="<?= base_url('student/attendance') ?>" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($active_sessions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No active sessions at the moment.</p>
                        <p>Check back later for active attendance sessions.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Session</th>
                                    <th>Course</th>
                                    <th>Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_sessions as $session): ?>
                                    <tr>
                                        <td><?= $session->session_name ?></td>
                                        <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                        <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                        <td>
                                            <a href="<?= base_url('student/attendance/scan') ?>" class="btn btn-sm btn-primary me-1">
                                                <i class="fas fa-qrcode"></i>
                                            </a>
                                            <a href="<?= base_url('student/attendance/code?session_id=' . $session->id) ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-keyboard"></i>
                                            </a>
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

    <!-- Upcoming Sessions Card -->
    <div class="col-xl-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Upcoming Sessions</h5>
                <span class="badge bg-info"><?= count($upcoming_sessions) ?> upcoming</span>
            </div>
            <div class="card-body">
                <?php if (empty($upcoming_sessions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No upcoming sessions found.</p>
                        <p>Check back later for upcoming attendance sessions.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Session</th>
                                    <th>Course</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcoming_sessions as $session): ?>
                                    <?php
                                    $is_today = $session->session_date == date('Y-m-d');
                                    $row_class = $is_today ? 'table-primary' : '';
                                    ?>
                                    <tr class="<?= $row_class ?>">
                                        <td><?= $session->session_name ?></td>
                                        <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                        <td>
                                            <?php if ($is_today): ?>
                                                <span class="badge bg-primary">Today</span>
                                            <?php else: ?>
                                                <?= date('d M Y', strtotime($session->session_date)) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Attendance Chart -->
    <div class="col-xl-8 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">Attendance by Course</h5>
            </div>
            <div class="card-body">
                <canvas id="attendanceChart" height="300"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Attendance Card -->
    <div class="col-xl-4 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Attendance</h5>
                <a href="<?= base_url('student/attendance/history') ?>" class="btn btn-sm btn-outline-primary">
                    View History
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_attendance)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No attendance records found.</p>
                        <p>Start attending sessions to see your history here.</p>
                    </div>
                <?php else: ?>
                    <div class="recent-attendance">
                        <?php foreach ($recent_attendance as $record): ?>
                            <div class="recent-attendance-item">
                                <div class="attendance-icon">
                                    <?php
                                    $icon_class = '';
                                    switch ($record->attendance_method) {
                                        case 'qr_code':
                                            $icon_class = 'fa-qrcode bg-success';
                                            break;
                                        case 'random_code':
                                            $icon_class = 'fa-keyboard bg-info';
                                            break;
                                        case 'nim_input':
                                            $icon_class = 'fa-user-check bg-warning';
                                            break;
                                        default:
                                            $icon_class = 'fa-check bg-primary';
                                            break;
                                    }
                                    ?>
                                    <i class="fas <?= $icon_class ?>"></i>
                                </div>
                                <div class="attendance-info">
                                    <h6 class="attendance-title"><?= $record->course_name ?></h6>
                                    <p class="attendance-details mb-0">
                                        <?= $record->session_name ?> | <?= date('d M Y', strtotime($record->session_date)) ?>
                                    </p>
                                </div>
                                <div class="attendance-time">
                                    <span class="badge bg-light text-dark">
                                        <?= date('H:i', strtotime($record->attendance_time)) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Footer Scripts -->
<?php
$footer_scripts = '
<script src="' . base_url('assets/plugins/chart.js/chart.min.js') . '"></script>
<script>
    // Chart data
    var chartData = ' . json_encode($attendance_chart_data) . ';
    
    // Setup attendance chart
    var ctx = document.getElementById("attendanceChart").getContext("2d");
    var attendanceChart = new Chart(ctx, {
        type: "bar",
        data: {
            labels: chartData.map(item => item.course),
            datasets: [
                {
                    label: "Attended",
                    data: chartData.map(item => item.attended),
                    backgroundColor: "rgba(75, 192, 192, 0.5)",
                    borderColor: "rgba(75, 192, 192, 1)",
                    borderWidth: 1
                },
                {
                    label: "Total Sessions",
                    data: chartData.map(item => item.total),
                    backgroundColor: "rgba(54, 162, 235, 0.5)",
                    borderColor: "rgba(54, 162, 235, 1)",
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
    
    // Update real-time clock
    function updateClock() {
        var now = new Date();
        var hours = now.getHours().toString().padStart(2, "0");
        var minutes = now.getMinutes().toString().padStart(2, "0");
        var seconds = now.getSeconds().toString().padStart(2, "0");
        document.getElementById("currentTime").textContent = hours + ":" + minutes + ":" + seconds;
        setTimeout(updateClock, 1000);
    }
    updateClock();
</script>
';
?>