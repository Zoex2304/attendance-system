<!-- Path: application/views/teacher/attendance/index.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Attendance Management</h1>
        <a href="<?php echo site_url('teacher/attendance/create_session'); ?>" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Create New Session
        </a>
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

    <!-- Content Row - Quick Actions -->
    <div class="row">
        <!-- Create Session Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Create New</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Attendance Session</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-plus fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo site_url('teacher/attendance/create_session'); ?>" class="btn btn-primary btn-block">
                        <i class="fas fa-plus-circle"></i> Create Session
                    </a>
                </div>
            </div>
        </div>

        <!-- Generate QR Code Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Generate</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">QR Code</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-qrcode fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo site_url('teacher/attendance/generate_qr'); ?>" class="btn btn-success btn-block">
                        <i class="fas fa-qrcode"></i> Generate QR
                    </a>
                </div>
            </div>
        </div>

        <!-- Manual Entry Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Record</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Manual Attendance</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-keyboard fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo site_url('teacher/attendance/manual_entry'); ?>" class="btn btn-warning btn-block">
                        <i class="fas fa-pencil-alt"></i> Manual Entry
                    </a>
                </div>
            </div>
        </div>

        <!-- Session List Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">View All</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">Sessions</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top-0">
                    <a href="<?php echo site_url('teacher/attendance/sessions'); ?>" class="btn btn-info btn-block">
                        <i class="fas fa-list"></i> View Sessions
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Course Section -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Active Course</h6>
                </div>
                <div class="card-body">
                    <?php if ($active_course): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <h5><?php echo $active_course->course_name; ?> (<?php echo $active_course->course_code; ?>)</h5>
                            <p class="text-muted">Program: <?php echo $active_course->program_name; ?></p>
                            <p>Academic Year: <?php echo $active_course->academic_year; ?>, Semester: <?php echo ucfirst($active_course->semester); ?></p>
                        </div>
                        <div class="col-md-6 text-right">
                            <a href="<?php echo site_url('teacher/attendance/create_session'); ?>?course_id=<?php echo $active_course->course_id; ?>" class="btn btn-primary">
                                <i class="fas fa-plus-circle"></i> Create Session for this Course
                            </a>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No active course selected. Please select a course from your <a href="<?php echo site_url('teacher/course'); ?>">course list</a>.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sessions -->
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Attendance Sessions</h6>
                    <a href="<?php echo site_url('teacher/attendance/sessions'); ?>" class="btn btn-sm btn-info">
                        View All Sessions
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_sessions)): ?>
                    <div class="alert alert-info">
                        No recent attendance sessions found. <a href="<?php echo site_url('teacher/attendance/create_session'); ?>">Create a new session</a>.
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Session Name</th>
                                    <th>Course</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Attendance</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sessions as $session): ?>
                                <tr>
                                    <td><?php echo $session->session_name; ?></td>
                                    <td><?php echo $session->course_name; ?> (<?php echo $session->course_code; ?>)</td>
                                    <td><?php echo date('d M Y', strtotime($session->session_date)); ?></td>
                                    <td><?php echo date('H:i', strtotime($session->start_time)); ?> - <?php echo date('H:i', strtotime($session->end_time)); ?></td>
                                    <td>
                                        <?php if ($session->is_active): ?>
                                        <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                        <span class="badge badge-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?php echo $session->attendance_count; ?> students</span>
                                    </td>
                                    <td>
                                        <a href="<?php echo site_url('teacher/attendance/session_details/'.$session->id); ?>" class="btn btn-info btn-sm" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <?php if ($session->is_active): ?>
                                        <a href="<?php echo site_url('teacher/attendance/generate_qr'); ?>?session_id=<?php echo $session->id; ?>" class="btn btn-primary btn-sm" title="Generate QR Code">
                                            <i class="fas fa-qrcode"></i>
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
        </div>
    </div>
</div>