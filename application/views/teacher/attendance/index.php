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

    <!-- Active Session Card -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow">
                <div class="card-header py-3 bg-primary text-white d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-calendar-day me-2"></i> Current Active Session
                    </h6>
                    <span class="badge bg-light text-primary" id="current-time"><?= date('H:i:s') ?></span>
                </div>
                <div class="card-body">
                    <!-- location (D:\xamp\htdocs\attendance-system\application\views\teacher\attendance\index.php) -->
                    <?php if ($active_session): ?>
                        <div class="row">
                            <div class="col-md-8">
                                <h5><?= $active_session->session_name ?></h5>
                                <p class="mb-1">
                                    <strong>Course:</strong> <?= $active_session->course->name ?> (<?= $active_session->course->code ?>)
                                </p>
                                <p class="mb-1">
                                    <strong>Time:</strong> <?= date('H:i', strtotime($active_session->start_time)) ?> - <?= date('H:i', strtotime($active_session->end_time)) ?>
                                    <span class="ms-2 badge bg-warning" id="session-countdown" data-end="<?= strtotime($active_session->end_time) ?>">
                                        <?= gmdate('H:i:s', max(0, strtotime($active_session->end_time) - time())) ?>
                                    </span>
                                </p>
                                <p class="mb-0">
                                    <strong>Location:</strong> <?= $active_session->location ?? 'Not specified' ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <a href="<?= base_url('teacher/attendance/generate_qr_code') ?>" class="btn btn-primary btn-lg mb-2">
                                    <i class="fas fa-qrcode me-1"></i> Generate QR Code
                                </a>
                                <a href="<?= base_url('teacher/attendance/session_details/' . $active_session->id) ?>" class="btn btn-info btn-lg mb-2">
                                    <i class="fas fa-eye me-1"></i> Session Details
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5>No Active Session</h5>
                            <p class="text-muted mb-4">You don't have any active sessions at this time.</p>
                            <a href="<?= base_url('teacher/attendance/create_session') ?>" class="btn btn-primary btn-lg">
                                <i class="fas fa-plus-circle me-1"></i> Create New Session
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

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

        <!-- Generate QR Code Card (D:\xamp\htdocs\attendance-system\application\views\teacher\attendance\index.php)-->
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
                    <a href="<?php echo site_url('teacher/attendance/generate_qr_code'); ?>" class="btn btn-success btn-block">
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

    <!-- Today's Sessions Card (location D:\xamp\htdocs\attendance-system\application\views\teacher\attendance\index.php)--> 
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-calendar-week me-2"></i> Today's Sessions (<?= date('l, d F Y') ?>)
                    </h6>
                    <a href="<?= base_url('teacher/schedules/calendar') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-calendar-alt me-1"></i> View Schedule
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($todays_sessions['active']) && empty($todays_sessions['upcoming']) && empty($todays_sessions['past'])): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-day fa-3x text-muted mb-3"></i>
                            <h5>No Sessions For Today</h5>
                            <p class="text-muted">You don't have any scheduled sessions for today.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>Course</th>
                                        <th>Session</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Active Sessions -->
                                    <?php foreach ($todays_sessions['active'] as $session): ?>
                                        <tr class="table-primary">
                                            <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                            <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                            <td><?= $session->session_name ?></td>
                                            <td>
                                                <span class="badge badge-success">Currently Active</span>
                                                <span class="badge badge-info"><?= $session->attendance_count ?? 0 ?> students</span>
                                            </td>
                                            <td>
                                                <a href="<?= base_url('teacher/attendance/generate_qr_code') ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-qrcode"></i> QR Code
                                                </a>
                                                <a href="<?= base_url('teacher/attendance/session_details/' . $session->id) ?>" class="btn btn-info btn-sm">
                                                    <i class="fas fa-eye"></i> Details
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <!-- Upcoming Sessions -->
                                    <?php foreach ($todays_sessions['upcoming'] as $session): ?>
                                        <tr>
                                            <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                            <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                            <td><?= $session->session_name ?></td>
                                            <td>
                                                <span class="badge badge-info">Upcoming</span>
                                            </td>
                                            <td>
                                                <a href="<?= base_url('teacher/attendance/session_details/' . $session->id) ?>" class="btn btn-info btn-sm">
                                                    <i class="fas fa-eye"></i> Details
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <!-- Past Sessions Today -->
                                    <?php foreach ($todays_sessions['past'] as $session): ?>
                                        <tr class="table-light">
                                            <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                            <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                            <td><?= $session->session_name ?></td>
                                            <td>
                                                <span class="badge badge-secondary">Completed</span>
                                                <span class="badge badge-info"><?= $session->attendance_count ?? 0 ?> students</span>
                                            </td>
                                            <td>
                                                <a href="<?= base_url('teacher/attendance/session_details/' . $session->id) ?>" class="btn btn-info btn-sm">
                                                    <i class="fas fa-clipboard-list"></i> View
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
                                        <a href="<?php echo site_url('teacher/attendance/generate_qr_code'); ?>?session_id=<?php echo $session->id; ?>" class="btn btn-primary btn-sm" title="Generate QR Code">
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

<!-- JavaScript for automatic refreshing of active session and timers -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update current time and countdown timers
    function updateTimers() {
        // Update current time
        const currentTimeElem = document.getElementById('current-time');
        if (currentTimeElem) {
            const now = new Date();
            currentTimeElem.textContent = now.toLocaleTimeString();
        }
        
        // Update session countdown
        const countdownElem = document.getElementById('session-countdown');
        if (countdownElem) {
            const endTime = parseInt(countdownElem.getAttribute('data-end'));
            const now = Math.floor(Date.now() / 1000);
            const remainingSeconds = Math.max(0, endTime - now);
            
            if (remainingSeconds <= 0) {
                countdownElem.textContent = '00:00:00';
                // Refresh the page when countdown reaches zero
                window.location.reload();
            } else {
                const hours = Math.floor(remainingSeconds / 3600);
                const minutes = Math.floor((remainingSeconds % 3600) / 60);
                const seconds = remainingSeconds % 60;
                countdownElem.textContent = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            }
        }
    }
    
    // Check for active session changes
    function checkActiveSessionChanges() {
        fetch('<?= site_url('teacher/attendance/check_active_session') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: '<?= $this->security->get_csrf_token_name() ?>=<?= $this->security->get_csrf_hash() ?>'
        })
        .then(response => response.json())
        .then(data => {
            // If the active session status has changed, reload the page
            if (data.success) {
                const hasActiveSessionNow = data.has_active_session;
                const hadActiveSession = document.querySelector('.card-header.bg-primary') !== null;
                
                if (hasActiveSessionNow !== hadActiveSession) {
                    window.location.reload();
                }
            }
        })
        .catch(error => {
            console.error('Error checking for active session changes:', error);
        });
    }
    
    // Set up timers
    setInterval(updateTimers, 1000);
    
    // Check for active session changes every minute
    setInterval(checkActiveSessionChanges, 60000);
});
</script>