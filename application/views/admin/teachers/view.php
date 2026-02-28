<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?= $course->name ?> (<?= $course->code ?>)</h1>
        <div>
            <a href="<?= base_url('teacher/course') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Courses
            </a>
        </div>
    </div>

    <!-- Course Info Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Course Information</h6>
            <span class="badge badge-<?= $course->is_active ? 'success' : 'secondary' ?>">
                <?= $course->is_active ? 'Active' : 'Inactive' ?>
            </span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table">
                        <tr>
                            <th width="30%">Course Code:</th>
                            <td><?= $course->code ?></td>
                        </tr>
                        <tr>
                            <th>Name:</th>
                            <td><?= $course->name ?></td>
                        </tr>
                        <tr>
                            <th>Program:</th>
                            <td><?= $course->program->name ?></td>
                        </tr>
                        <tr>
                            <th>Credits:</th>
                            <td>
                                <?= $course->credits ?>
                                <?php if (isset($course->credit_definition)): ?>
                                    (<?= $course->credit_definition->name ?>)
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table">
                        <tr>
                            <th width="30%">Academic Year:</th>
                            <td><?= $current_year ?></td>
                        </tr>
                        <tr>
                            <th>Semester:</th>
                            <td><?= $current_semester == '1' ? 'First Semester' : ($current_semester == '2' ? 'Second Semester' : 'Summer') ?></td>
                        </tr>
                        <tr>
                            <th>Enrolled Students:</th>
                            <td><?= count($enrolled_students) ?></td>
                        </tr>
                        <tr>
                            <th>Schedules:</th>
                            <td><?= count($schedules) ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <?php if (!empty($course->description)): ?>
                <div class="mt-3">
                    <h5 class="font-weight-bold">Description</h5>
                    <p><?= nl2br($course->description) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Course Schedules Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Schedules</h6>
        </div>
        <div class="card-body">
            <?php if (empty($schedules)): ?>
                <div class="alert alert-info">
                    No schedules available for this course in the current semester.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Room</th>
                                <th>Attendance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?= ucfirst($schedule->day_of_week) ?></td>
                                    <td>
                                        <?= date('H:i', strtotime($schedule->start_time)) ?> - 
                                        <?= date('H:i', strtotime($schedule->end_time)) ?>
                                    </td>
                                    <td><?= $schedule->room ?> <?= $schedule->building ? ', ' . $schedule->building : '' ?></td>
                                    <td>
                                        <?php
                                        // Get today attendance for this schedule
                                        $this->db->where('schedule_id', $schedule->id);
                                        $this->db->where('DATE(attendance_time)', date('Y-m-d'));
                                        $today_attendance = $this->db->count_all_results('attendance_records');
                                        
                                        // Get total attended (any status)
                                        $this->db->where('schedule_id', $schedule->id);
                                        $total_attendance = $this->db->count_all_results('attendance_records');
                                        ?>
                                        <div>Total: <strong><?= $total_attendance ?> / <?= count($enrolled_students) ?></strong></div>
                                        <?php if ($schedule->day_of_week == strtolower(date('l'))): ?>
                                            <div>Today: <strong><?= $today_attendance ?> / <?= count($enrolled_students) ?></strong></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        // Check if this schedule is for today and it's currently active
                                        $is_today = $schedule->day_of_week == strtolower(date('l'));
                                        $current_time = date('H:i:s');
                                        $is_active = $current_time >= $schedule->start_time && $current_time <= $schedule->end_time;
                                        ?>
                                        
                                        <?php if ($is_today && $is_active): ?>
                                            <a href="<?= base_url('teacher/course/generate_qr/' . $course->id . '/' . $schedule->id) ?>" class="btn btn-sm btn-primary mb-1">
                                                <i class="fas fa-qrcode"></i> Generate QR
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="<?= base_url('teacher/course/bulk_attendance/' . $course->id . '/' . $schedule->id) ?>" class="btn btn-sm btn-warning mb-1">
                                            <i class="fas fa-list-check"></i> Manage Attendance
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

    <!-- Enrolled Students Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Enrolled Students</h6>
            <span class="badge badge-info"><?= count($enrolled_students) ?> students</span>
        </div>
        <div class="card-body">
            <?php if (empty($enrolled_students)): ?>
                <div class="alert alert-info">
                    No students enrolled in this course for the current semester.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="enrolledStudentsTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Program</th>
                                <th>Attendance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrolled_students as $student): ?>
                                <tr>
                                    <td><?= $student->nim ?></td>
                                    <td><?= $student->full_name ?></td>
                                    <td><?= $student->program_name ?></td>
                                    <td>
                                        <?php 
                                        $summary = isset($attendance_summary[$student->id]) ? $attendance_summary[$student->id] : null;
                                        if ($summary): 
                                        ?>
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <div class="progress mb-2" style="height: 20px;">
                                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $summary['percentage'] ?>%;" aria-valuenow="<?= $summary['percentage'] ?>" aria-valuemin="0" aria-valuemax="100">
                                                            <?= $summary['percentage'] ?>%
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-4 text-right">
                                                    <small><?= $summary['present'] + $summary['late'] ?> / <?= count($schedules) ?></small>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-between small">
                                                <span><i class="fas fa-check text-success"></i> <?= $summary['present'] ?></span>
                                                <span><i class="fas fa-clock text-warning"></i> <?= $summary['late'] ?></span>
                                                <span><i class="fas fa-times text-danger"></i> <?= $summary['absent'] ?></span>
                                                <span><i class="fas fa-exclamation-circle text-info"></i> <?= $summary['excused'] ?></span>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-muted">No attendance data</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= base_url('teacher/course/student_attendance/' . $course->id . '/' . $student->id) ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> View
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

<script>
$(document).ready(function() {
    // Initialize DataTable for enrolled students
    $('#enrolledStudentsTable').DataTable({
        "pageLength": 25,
        "order": [[1, "asc"]], // Order by name
        "columnDefs": [
            { "orderable": false, "targets": [3, 4] } // Disable sorting on last two columns
        ]
    });
});
</script>