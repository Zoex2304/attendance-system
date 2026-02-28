<!-- 
Views/teacher/schedules/view.php
View Course Schedule Details (Teacher)
-->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Schedule Details</h1>
        <div>
            <a href="<?= base_url('teacher/schedules/request_exception/' . $schedule->id) ?>" class="d-none d-sm-inline-block btn btn-warning shadow-sm mr-2">
                <i class="fas fa-exclamation-triangle fa-sm text-white-50"></i> Request Exception
            </a>
            <a href="<?= base_url('teacher/schedules') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Schedules
            </a>
        </div>
    </div>

    <!-- Schedule Info Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Schedule Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="font-weight-bold">Course</h5>
                    <p class="lead"><?= $schedule->course->name ?> (<?= $schedule->course->code ?>)</p>
                    <p class="text-muted mb-4"><?= $schedule->course->program->name ?> Program</p>

                    <h5 class="font-weight-bold">Academic Period</h5>
                    <p>
                        <?= $schedule->academic_year ?> • 
                        <?= $schedule->semester == '1' ? 'First Semester' : 
                           ($schedule->semester == '2' ? 'Second Semester' : 'Summer') ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <h5 class="font-weight-bold">Schedule</h5>
                    <p>
                        <span class="badge badge-primary"><?= ucfirst($schedule->day_of_week) ?></span> •
                        <?= date('H:i', strtotime($schedule->start_time)) ?> - 
                        <?= date('H:i', strtotime($schedule->end_time)) ?>
                    </p>
                    <p class="text-muted">
                        <?php
                            $start = strtotime($schedule->start_time);
                            $end = strtotime($schedule->end_time);
                            $duration = round(($end - $start) / 60);
                            echo $duration . ' minutes';
                        ?>
                    </p>

                    <h5 class="font-weight-bold">Location</h5>
                    <p><?= $schedule->room ?>, <?= $schedule->building ?></p>
                    
                    <h5 class="font-weight-bold">Status</h5>
                    <p>
                        <span class="badge badge-<?= $schedule->is_active ? 'success' : 'secondary' ?>">
                            <?= $schedule->is_active ? 'Active' : 'Inactive' ?>
                        </span>
                    </p>
                </div>
            </div>

            <?php if (!empty($schedule->notes)): ?>
                <div class="mt-3">
                    <h5 class="font-weight-bold">Notes</h5>
                    <p><?= nl2br(htmlspecialchars($schedule->notes)) ?></p>
                </div>
            <?php endif; ?>

            <!-- Show QR code button if active session for today -->
            <?php if ($active_session): ?>
                <div class="mt-4 text-center">
                    <a href="<?= base_url('teacher/attendance/generate_qr_code') ?>" class="btn btn-success btn-lg">
                        <i class="fas fa-qrcode mr-2"></i> Generate QR Code for Today's Session
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Course Information Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Course Information</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Course Code:</strong> <?= $schedule->course->code ?></p>
                    <p><strong>Program:</strong> <?= $schedule->course->program->name ?></p>
                    <p><strong>Credit Hours:</strong> <?= $schedule->course->credit_hours ?? 'N/A' ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Registered Students:</strong> <?= $student_count ?></p>
                    <p><strong>Attendance Rate:</strong> <?= isset($attendance_rate) ? $attendance_rate . '%' : 'N/A' ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Sessions Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Upcoming Sessions</h6>
            <span class="badge badge-info"><?= count($upcoming_sessions) ?> sessions</span>
        </div>
        <div class="card-body">
            <?php if (empty($upcoming_sessions)): ?>
                <div class="alert alert-info">
                    No upcoming sessions found for this schedule.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcoming_sessions as $session): ?>
                                <tr class="<?= $session->session_date == date('Y-m-d') ? 'bg-light' : '' ?>">
                                    <td>
                                        <?= date('d M Y', strtotime($session->session_date)) ?>
                                        <?php if ($session->session_date == date('Y-m-d')): ?>
                                            <span class="badge badge-primary">Today</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $session->is_active ? 'success' : 'secondary' ?>">
                                            <?= $session->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($session->session_date == date('Y-m-d') && $session->is_active): ?>
                                            <a href="<?= base_url('teacher/attendance/generate_qr_code') ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-qrcode"></i> Generate QR
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= base_url('teacher/attendance/session_details/' . $session->id) ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> View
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

    <!-- Past Sessions Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Past Sessions</h6>
            <span class="badge badge-info"><?= count($past_sessions) ?> sessions</span>
        </div>
        <div class="card-body">
            <?php if (empty($past_sessions)): ?>
                <div class="alert alert-info">
                    No past sessions found for this schedule.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Status</th>
                                <th>Attendance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($past_sessions as $session): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($session->session_date)) ?></td>
                                    <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $session->is_active ? 'success' : 'secondary' ?>">
                                            <?= $session->is_active ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        // Get attendance count if available, otherwise show dash
                                        echo isset($session->attendance_count) ? $session->attendance_count : '-';
                                        ?>
                                    </td>
                                    <td>
                                        <a href="<?= base_url('teacher/attendance/session_details/' . $session->id) ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="<?= base_url('teacher/attendance/export_csv/' . $session->id) ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-download"></i> Export
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-right mt-3">
                    <a href="<?= base_url('teacher/attendance/sessions') ?>" class="btn btn-outline-primary">
                        View All Sessions
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Schedule Exceptions Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Schedule Exceptions</h6>
            <span class="badge badge-info"><?= count($exceptions) ?> exceptions</span>
        </div>
        <div class="card-body">
            <?php if (empty($exceptions)): ?>
                <div class="alert alert-info">
                    No exceptions found for this schedule.
                </div>
                <div class="text-center mt-3">
                    <a href="<?= base_url('teacher/schedules/request_exception/' . $schedule->id) ?>" class="btn btn-warning">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Request Schedule Exception
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Original Date</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exceptions as $exception): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($exception->exception_date)) ?></td>
                                    <td>
                                        <?php if ($exception->exception_type == 'cancel'): ?>
                                            <span class="badge badge-danger">Cancelled</span>
                                        <?php elseif ($exception->exception_type == 'reschedule'): ?>
                                            <span class="badge badge-warning">Rescheduled</span>
                                        <?php else: ?>
                                            <span class="badge badge-info">Special Session</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($exception->exception_date >= date('Y-m-d')): ?>
                                            <span class="badge badge-primary">Upcoming</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Past</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($exception->exception_type == 'reschedule'): ?>
                                            Rescheduled to: <?= date('d M Y', strtotime($exception->replacement_date)) ?><br>
                                            Time: <?= date('H:i', strtotime($exception->replacement_start_time)) ?> - 
                                            <?= date('H:i', strtotime($exception->replacement_end_time)) ?>
                                        <?php endif; ?>
                                        <div class="small text-muted"><?= $exception->reason ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-right mt-3">
                    <a href="<?= base_url('teacher/schedules/request_exception/' . $schedule->id) ?>" class="btn btn-warning">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Request Another Exception
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTables for better table navigation
    if ($.fn.DataTable) {
        $('.table').DataTable({
            paging: false,
            searching: false,
            info: false
        });
    }
});
</script>