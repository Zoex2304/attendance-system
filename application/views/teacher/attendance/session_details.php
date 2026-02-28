<!-- Path: application/views/teacher/attendance/session_details.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Session Details</h1>
        <div>
            <a href="<?php echo site_url('teacher/attendance/sessions'); ?>" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm mr-2">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back to Sessions
            </a>
            <?php if ($session->is_active): ?>
            <a href="<?php echo site_url('teacher/attendance/generate_qr') . '?session_id=' . $session->id; ?>" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
                <i class="fas fa-qrcode fa-sm text-white-50"></i> Generate QR Code
            </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $this->session->flashdata('success'); ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <?php endif; ?>
    
    <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $this->session->flashdata('error'); ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <?php endif; ?>

    <!-- Session Information -->
    <div class="row">
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Session Information</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title"><?php echo $session->session_name; ?></h5>
                        <span class="badge badge-<?php echo $session->is_active ? 'success' : 'secondary'; ?> p-2">
                            <?php echo $session->is_active ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                    
                    <table class="table table-borderless">
                        <tr>
                            <th scope="row" width="35%">Course:</th>
                            <td><?php echo $session->course->name; ?> (<?php echo $session->course->code; ?>)</td>
                        </tr>
                        <tr>
                            <th scope="row">Date:</th>
                            <td><?php echo date('d F Y', strtotime($session->session_date)); ?></td>
                        </tr>
                        <tr>
                            <th scope="row">Time:</th>
                            <td><?php echo date('H:i', strtotime($session->start_time)); ?> - <?php echo date('H:i', strtotime($session->end_time)); ?></td>
                        </tr>
                        <tr>
                            <th scope="row">QR Interval:</th>
                            <td><?php echo $session->interval_minutes; ?> minutes</td>
                        </tr>
                    </table>
                    
                    <div class="mt-3">
                        <div class="btn-group">
                            <a href="<?php echo site_url('teacher/attendance/toggle_session_status/' . $session->id); ?>" class="btn btn-<?php echo $session->is_active ? 'warning' : 'success'; ?>">
                                <i class="fas fa-<?php echo $session->is_active ? 'times-circle' : 'check-circle'; ?>"></i> 
                                <?php echo $session->is_active ? 'Deactivate' : 'Activate'; ?> Session
                            </a>
                            
                            <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="sr-only">Toggle Dropdown</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="<?php echo site_url('teacher/attendance/export_csv/' . $session->id); ?>">
                                    <i class="fas fa-file-csv fa-fw"></i> Export CSV
                                </a>
                                <a class="dropdown-item" href="<?php echo site_url('teacher/attendance/export_pdf/' . $session->id); ?>">
                                    <i class="fas fa-file-pdf fa-fw"></i> Export PDF
                                </a>
                                <a class="dropdown-item" href="<?php echo site_url('teacher/attendance/download_qr/' . $session->id); ?>">
                                    <i class="fas fa-download fa-fw"></i> Download QR
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Attendance Summary -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Attendance Summary</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 text-center mb-3">
                            <h5 class="mb-0"><?php echo $summary->attended_students; ?></h5>
                            <p class="text-muted mb-0">Attended</p>
                        </div>
                        <div class="col-6 text-center mb-3">
                            <h5 class="mb-0"><?php echo $summary->total_students; ?></h5>
                            <p class="text-muted mb-0">Total Students</p>
                        </div>
                    </div>
                    
                    <div class="progress mb-3" style="height: 25px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $summary->attendance_rate; ?>%;" 
                             aria-valuenow="<?php echo $summary->attendance_rate; ?>" aria-valuemin="0" aria-valuemax="100">
                            <?php echo $summary->attendance_rate; ?>%
                        </div>
                    </div>
                    
                    <h6 class="font-weight-bold mt-4">Attendance Methods:</h6>
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="mb-1">
                                <i class="fas fa-qrcode fa-2x text-primary"></i>
                            </div>
                            <h6><?php echo $summary->by_method['qr_code']; ?></h6>
                            <p class="text-muted mb-0 small">QR Scan</p>
                        </div>
                        <div class="col-4">
                            <div class="mb-1">
                                <i class="fas fa-keyboard fa-2x text-success"></i>
                            </div>
                            <h6><?php echo $summary->by_method['random_code']; ?></h6>
                            <p class="text-muted mb-0 small">Code Entry</p>
                        </div>
                        <div class="col-4">
                            <div class="mb-1">
                                <i class="fas fa-user-edit fa-2x text-warning"></i>
                            </div>
                            <h6><?php echo $summary->by_method['nim_input']; ?></h6>
                            <p class="text-muted mb-0 small">Manual Input</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Attendance Records -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Attendance Records</h6>
                    <a href="<?php echo site_url('teacher/attendance/manual_entry') . '?course_id=' . $session->course_id; ?>" class="btn btn-sm btn-warning">
                        <i class="fas fa-plus"></i> Add Manual Entry
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($attendance_records)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No attendance records found for this session.
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="attendanceTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NIM</th>
                                    <th>Name</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Method</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $counter = 1;
                                foreach ($attendance_records as $record): 
                                    // Determine attendance status
                                    $attendance_time = strtotime($record->attendance_time);
                                    $start_time = strtotime($session->start_time);
                                    $end_time = strtotime($session->end_time);
                                    $grace_period = 15 * 60; // 15 minutes grace period
                                    
                                    if ($attendance_time <= ($start_time + $grace_period)) {
                                        $status = 'On Time';
                                        $status_class = 'success';
                                    } elseif ($attendance_time <= $end_time) {
                                        $status = 'Late';
                                        $status_class = 'warning';
                                    } else {
                                        $status = 'After Class';
                                        $status_class = 'danger';
                                    }
                                    
                                    // Format method
                                    $method_icon = '';
                                    switch ($record->attendance_method) {
                                        case 'qr_code':
                                            $method = 'QR Code';
                                            $method_icon = '<i class="fas fa-qrcode text-primary mr-1"></i>';
                                            break;
                                        case 'random_code':
                                            $method = 'Code Entry';
                                            $method_icon = '<i class="fas fa-keyboard text-success mr-1"></i>';
                                            break;
                                        case 'nim_input':
                                            $method = 'Manual Entry';
                                            $method_icon = '<i class="fas fa-user-edit text-warning mr-1"></i>';
                                            break;
                                        default:
                                            $method = ucfirst($record->attendance_method);
                                            break;
                                    }
                                ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo $record->nim; ?></td>
                                    <td><?php echo $record->full_name; ?></td>
                                    <td><?php echo date('H:i:s', strtotime($record->attendance_time)); ?></td>
                                    <td><span class="badge badge-<?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                                    <td><?php echo $method_icon; ?> <?php echo $method; ?></td>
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
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable for better searching and sorting
    if ($.fn.DataTable) {
        $('#attendanceTable').DataTable({
            order: [[0, 'asc']],
            pageLength: 25,
            responsive: true,
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>><"row"<"col-sm-12"t>><"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records",
                lengthMenu: "_MENU_ records per page",
                info: "Showing _START_ to _END_ of _TOTAL_ records",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "<i class='fas fa-chevron-right'></i>",
                    previous: "<i class='fas fa-chevron-left'></i>"
                }
            }
        });
    }
});
</script>