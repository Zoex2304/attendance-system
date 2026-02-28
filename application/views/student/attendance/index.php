<div class="row">
    <!-- Attendance Actions Card -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">Record Attendance</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3">
                    <a href="<?= base_url('student/attendance/scan') ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-qrcode me-2"></i> Scan QR Code
                    </a>
                    <a href="<?= base_url('student/attendance/code') ?>" class="btn btn-info btn-lg">
                        <i class="fas fa-keyboard me-2"></i> Enter Attendance Code
                    </a>
                </div>
                
                <hr class="my-4">
                
                <h6 class="text-uppercase text-muted mb-3">Quick Links</h6>
                <div class="d-grid gap-2">
                    <a href="<?= base_url('student/attendance/history') ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-history me-2"></i> Attendance History
                    </a>
                    <a href="<?= base_url('student/attendance/statistics') ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-chart-bar me-2"></i> Attendance Statistics
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Attendance Stats Card -->
    <div class="col-lg-8 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Attendance Summary</h5>
                <span class="badge bg-primary"><?= number_format($statistics['attendance_rate'], 1) ?>% Overall</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="attendance-stat-item mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <h6 class="mb-0">Overall Attendance</h6>
                                <span class="text-muted"><?= $statistics['attended_sessions'] ?> / <?= $statistics['total_sessions'] ?></span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $statistics['attendance_rate'] ?>%" aria-valuenow="<?= $statistics['attendance_rate'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="attendance-stat-item mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <h6 class="mb-0">This Month</h6>
                                <span class="text-muted"><?= $statistics['month_attended'] ?> / <?= $statistics['month_sessions'] ?></span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-info" role="progressbar" style="width: <?= $statistics['month_rate'] ?>%" aria-valuenow="<?= $statistics['month_rate'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="attendance-method-stat">
                            <div class="d-flex align-items-center">
                                <div class="method-icon bg-success">
                                    <i class="fas fa-qrcode"></i>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0">QR Code Scans</h6>
                                    <h3 class="mb-0"><?= $statistics['qr_scans'] ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="attendance-method-stat">
                            <div class="d-flex align-items-center">
                                <div class="method-icon bg-info">
                                    <i class="fas fa-keyboard"></i>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0">Code Entries</h6>
                                    <h3 class="mb-0"><?= $statistics['code_entries'] ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="attendance-method-stat">
                            <div class="d-flex align-items-center">
                                <div class="method-icon bg-warning">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0">Manual Entries</h6>
                                    <h3 class="mb-0"><?= $statistics['manual_entries'] ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Active Schedules Card -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Today's Active Schedules</h5>
                <span class="badge bg-info"><?= count($active_schedules ?? []) ?> Active</span>
            </div>
            <div class="card-body">
                <?php if (empty($active_schedules)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-day fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No active schedules for today.</p>
                        <p>Check back later for active attendance schedules.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Schedule</th>
                                    <th>Course</th>
                                    <th>Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_schedules as $schedule): ?>
                                    <tr>
                                        <td>Class on <?= ucfirst($schedule->day_of_week) ?></td>
                                        <td><?= $schedule->course_name ?> (<?= $schedule->course_code ?>)</td>
                                        <td><?= date('H:i', strtotime($schedule->start_time)) ?> - <?= date('H:i', strtotime($schedule->end_time)) ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="<?= base_url('student/attendance/scan') ?>" class="btn btn-primary">
                                                    <i class="fas fa-qrcode"></i>
                                                </a>
                                                <a href="<?= base_url('student/attendance/code?schedule_id=' . $schedule->id) ?>" class="btn btn-info">
                                                    <i class="fas fa-keyboard"></i>
                                                </a>
                                            </div>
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
    
    <!-- Recent Attendance Card -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Attendance</h5>
                <a href="<?= base_url('student/attendance/history') ?>" class="btn btn-sm btn-outline-primary">
                    View History
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_records)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No attendance records found.</p>
                        <p>Start attending sessions to see your history here.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($recent_records as $record): ?>
                            <div class="list-group-item list-group-item-action">
                                <div class="d-flex w-100 justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?= $record->course_name ?> (<?= $record->course_code ?>)</h6>
                                        <p class="mb-1 text-muted">Class on <?= ucfirst($record->day_of_week) ?></p>
                                    </div>
                                    <small class="text-muted"><?= date('d M Y', strtotime($record->attendance_time)) ?></small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <small class="text-muted">
                                        <?php
                                        $method_icon = '';
                                        $method_text = '';
                                        switch ($record->attendance_method) {
                                            case 'qr_code':
                                                $method_icon = 'fa-qrcode text-success';
                                                $method_text = 'QR Code';
                                                break;
                                            case 'random_code':
                                                $method_icon = 'fa-keyboard text-info';
                                                $method_text = 'Code Entry';
                                                break;
                                            case 'nim_input':
                                                $method_icon = 'fa-user-check text-warning';
                                                $method_text = 'Manual Entry';
                                                break;
                                            default:
                                                $method_icon = 'fa-check text-primary';
                                                $method_text = 'Recorded';
                                                break;
                                        }
                                        ?>
                                        <i class="fas <?= $method_icon ?> me-1"></i> <?= $method_text ?>
                                    </small>
                                    <small class="text-muted"><?= date('H:i', strtotime($record->attendance_time)) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Custom CSS for attendance methods -->
<style>
.method-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.attendance-method-stat {
    padding: 15px;
    border-radius: 10px;
    background-color: rgba(0, 0, 0, 0.03);
    transition: all 0.3s ease;
}

.attendance-method-stat:hover {
    background-color: rgba(0, 0, 0, 0.05);
    transform: translateY(-2px);
}
</style>