<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Schedule Details</h1>
        <div>
            <a href="<?= base_url('admin/schedules/edit/' . $schedule->id) ?>" class="d-none d-sm-inline-block btn btn-primary shadow-sm mr-2">
                <i class="fas fa-edit fa-sm text-white-50"></i> Edit Schedule
            </a>
            <a href="<?= base_url('admin/schedules') ?>" class="d-none d-sm-inline-block btn btn-secondary shadow-sm">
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

                    <h5 class="font-weight-bold">Teacher</h5>
                    <p><?= $schedule->teacher->full_name ?> (<?= $schedule->teacher->nig ?>)</p>
                    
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
                    <?php if (isset($schedule->room)): ?>
                        <p>
                            <?= $schedule->room->room_number ?> - <?= $schedule->room->name ?><br>
                            <?= $schedule->room->building->name ?>
                        </p>
                    <?php else: ?>
                        <p class="text-muted">No room assigned</p>
                    <?php endif; ?>
                    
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

            <div class="mt-4">
                <div class="row">
                    <div class="col-md-6">
                        <a href="<?= base_url('admin/schedules/edit/' . $schedule->id) ?>" class="btn btn-primary">
                            <i class="fas fa-edit mr-1"></i> Edit Schedule
                        </a>
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#deleteScheduleModal">
                            <i class="fas fa-trash mr-1"></i> Delete Schedule
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Schedule Statistics Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Statistics</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card border-left-primary h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Enrolled Students
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php
                                        // Get enrolled students count
                                        $this->db->where([
                                            'course_id' => $schedule->course_id,
                                            'academic_year' => $schedule->academic_year,
                                            'semester' => $schedule->semester,
                                            'status' => 'active',
                                            'is_approved' => 1
                                        ]);
                                        echo $this->db->count_all_results('course_enrolments');
                                        ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-users fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card border-left-success h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Attendance Records
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?= $stats->total_sessions ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card border-left-info h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Teacher Assignments
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?= $stats->teacher_assignments ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-user-tie fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Records Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Recent Attendance Records</h6>
        </div>
        <div class="card-body">
            <?php
            // Get recent attendance records for this schedule
            $this->db->select('
                attendance_records.*,
                students.full_name as student_name,
                students.nim
            ');
            $this->db->from('attendance_records');
            $this->db->join('students', 'students.id = attendance_records.student_id');
            $this->db->where('attendance_records.schedule_id', $schedule->id);
            $this->db->order_by('attendance_records.attendance_time', 'DESC');
            $this->db->limit(10);
            $recent_attendance = $this->db->get()->result();
            ?>

            <?php if (empty($recent_attendance)): ?>
                <div class="alert alert-info">
                    No attendance records found for this schedule.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Method</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_attendance as $record): ?>
                                <tr>
                                    <td>
                                        <div><?= $record->student_name ?></div>
                                        <div class="small text-muted"><?= $record->nim ?></div>
                                    </td>
                                    <td><?= date('d M Y, H:i', strtotime($record->attendance_time)) ?></td>
                                    <td>
                                        <?php if ($record->status == 'present'): ?>
                                            <span class="badge badge-success">Present</span>
                                        <?php elseif ($record->status == 'late'): ?>
                                            <span class="badge badge-warning">Late</span>
                                        <?php elseif ($record->status == 'absent'): ?>
                                            <span class="badge badge-danger">Absent</span>
                                        <?php elseif ($record->status == 'excused'): ?>
                                            <span class="badge badge-info">Excused</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?= ucfirst($record->status) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($record->attendance_method == 'qr_code'): ?>
                                            <span class="badge badge-primary">QR Code</span>
                                        <?php elseif ($record->attendance_method == 'random_code'): ?>
                                            <span class="badge badge-info">Manual Code</span>
                                        <?php elseif ($record->attendance_method == 'nim_input'): ?>
                                            <span class="badge badge-secondary">Student ID</span>
                                        <?php else: ?>
                                            <span class="badge badge-light"><?= ucfirst($record->attendance_method) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $record->remarks ? $record->remarks : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="text-right mt-3">
                    <a href="<?= base_url('admin/attendance/record/' . $schedule->id) ?>" class="btn btn-primary">
                        <i class="fas fa-list-alt mr-1"></i> View All Attendance Records
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Delete Schedule Modal -->
    <div class="modal fade" id="deleteScheduleModal" tabindex="-1" role="dialog" aria-labelledby="deleteScheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteScheduleModalLabel">Confirm Deletion</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this schedule?</p>
                    <p><strong>Warning:</strong> This will also delete all associated attendance records and QR codes.</p>
                    <p>
                        <strong>Course:</strong> <?= $schedule->course->name ?><br>
                        <strong>Day:</strong> <?= ucfirst($schedule->day_of_week) ?><br>
                        <strong>Time:</strong> <?= date('H:i', strtotime($schedule->start_time)) ?> - <?= date('H:i', strtotime($schedule->end_time)) ?>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <a href="<?= base_url('admin/schedules/delete/' . $schedule->id) ?>" class="btn btn-danger">Delete Schedule</a>
                </div>
            </div>
        </div>
    </div>
</div>