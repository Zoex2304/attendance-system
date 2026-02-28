<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\admin\dashboard\index.php -->
<div class="row">
    <!-- Stats Cards -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['total_students']) ?></h5>
                    <p class="stats-text">Total Students</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="<?= base_url('admin/students') ?>" class="stats-link">
                    View All Students <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-info">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['total_sessions']) ?></h5>
                    <p class="stats-text">Attendance Sessions</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <div class="progress-bar bg-info" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="<?= base_url('admin/attendance/sessions') ?>" class="stats-link">
                    View All Sessions <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-success">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['total_attendance']) ?></h5>
                    <p class="stats-text">Attendance Records</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <div class="progress-bar bg-success" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="<?= base_url('admin/attendance/records') ?>" class="stats-link">
                    View All Records <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['today_attendance']) ?></h5>
                    <p class="stats-text">Today's Attendance</p>
                </div>
                <div class="stats-progress">
                    <div class="progress">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="<?= base_url('admin/reports') ?>" class="stats-link">
                    View Reports <i class="fas fa-arrow-right ms-1"></i>
                </a>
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
                <a href="<?= base_url('admin/attendance/create-session') ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus me-1"></i> Create Session
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($stats['active_sessions'])): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No active sessions at the moment.</p>
                        <p>Create a new session to take attendance.</p>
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
                                <?php foreach ($stats['active_sessions'] as $session): ?>
                                    <tr>
                                        <td><?= $session->session_name ?></td>
                                        <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                        <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                        <td>
                                            <a href="<?= base_url('admin/attendance/session/' . $session->id) ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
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

    <!-- Recent Sessions Card -->
    <div class="col-xl-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Sessions</h5>
                <a href="<?= base_url('admin/attendance/sessions') ?>" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_sessions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No sessions found.</p>
                        <p>Start creating attendance sessions.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Session</th>
                                    <th>Course</th>
                                    <th>Date</th>
                                    <th>Attendance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sessions as $session): ?>
                                    <tr>
                                        <td><?= $session->session_name ?></td>
                                        <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                        <td><?= date('d M Y', strtotime($session->session_date)) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $session->is_active ? 'success' : 'secondary' ?>">
                                                <?= $session->attendance_count ?> students
                                            </span>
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
</div>

<div class="row">
    <!-- Attendance Chart -->
    <div class="col-xl-8 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">Attendance Overview (Last 7 Days)</h5>
            </div>
            <div class="card-body">
                <canvas id="attendanceChart" height="300"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Students Card -->
    <div class="col-xl-4 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Students</h5>
                <a href="<?= base_url('admin/students') ?>" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_students)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No students found.</p>
                    </div>
                <?php else: ?>
                    <div class="recent-students">
                        <?php foreach ($recent_students as $student): ?>
                            <div class="recent-student-item">
                                <div class="student-avatar">
                                    <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="Student" class="rounded-circle">
                                    <span class="status-indicator <?= $student->is_active ? 'bg-success' : 'bg-danger' ?>"></span>
                                </div>
                                <div class="student-info">
                                    <h6 class="student-name"><?= $student->full_name ?></h6>
                                    <p class="student-details">
                                        <?= $student->nim ? $student->nim : '<span class="text-warning">Unverified</span>' ?> | <?= $student->program_name ?>
                                    </p>
                                </div>
                                <div class="student-action">
                                    <a href="<?= base_url('admin/students/view/' . $student->id) ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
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
            labels: chartData.map(item => item.date),
            datasets: [
                {
                    label: "Sessions",
                    data: chartData.map(item => item.sessions),
                    backgroundColor: "rgba(54, 162, 235, 0.5)",
                    borderColor: "rgba(54, 162, 235, 1)",
                    borderWidth: 1
                },
                {
                    label: "Attendance",
                    data: chartData.map(item => item.attendance),
                    backgroundColor: "rgba(75, 192, 192, 0.5)",
                    borderColor: "rgba(75, 192, 192, 1)",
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
</script>
';
?>