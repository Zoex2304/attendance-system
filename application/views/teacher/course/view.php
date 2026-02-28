<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\teacher\course\view.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800"><?= $course->name ?></h1>
            <p class="mb-0 text-gray-600"><?= $course->code ?> | <?= $course->program->name ?></p>
        </div>
        <div>
            <a href="<?= base_url('teacher/attendance/create_session?course_id=' . $course->id) ?>" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Create Attendance Session
            </a>
            <a href="<?= base_url('teacher/course') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Back to Courses
            </a>
        </div>
    </div>

    <!-- Content Row -->
    <div class="row">
        <!-- Total Sessions Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Sessions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['total_sessions'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Sessions Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Sessions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['active_sessions'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-play-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Attendance Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Attendance Records</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['total_attendance'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Students Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total Program Students</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats['total_students'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Course Details Card -->
    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Course Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-4 col-md-6 mb-3">
                            <p class="mb-1 font-weight-bold">Course Code</p>
                            <p class="mb-0"><?= $course->code ?></p>
                        </div>
                        <div class="col-lg-4 col-md-6 mb-3">
                            <p class="mb-1 font-weight-bold">Course Name</p>
                            <p class="mb-0"><?= $course->name ?></p>
                        </div>
                        <div class="col-lg-4 col-md-6 mb-3">
                            <p class="mb-1 font-weight-bold">Program</p>
                            <p class="mb-0"><?= $course->program->name ?></p>
                        </div>
                        <div class="col-lg-4 col-md-6 mb-3">
                            <p class="mb-1 font-weight-bold">Academic Year</p>
                            <p class="mb-0"><?= $assignment->academic_year ?></p>
                        </div>
                        <div class="col-lg-4 col-md-6 mb-3">
                            <p class="mb-1 font-weight-bold">Semester</p>
                            <p class="mb-0"><?= ($assignment->semester == 'summer' ? 'Summer' : 'Semester ' . $assignment->semester) ?></p>
                        </div>
                        <div class="col-lg-4 col-md-6 mb-3">
                            <p class="mb-1 font-weight-bold">Assignment Status</p>
                            <span class="badge badge-<?= ($assignment->status == 'active') ? 'success' : 'secondary' ?>">
                                <?= ucfirst($assignment->status) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <a href="<?= base_url('teacher/attendance/create_session?course_id=' . $course->id) ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-plus mb-2 d-block"></i>
                                Create Session
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="<?= base_url('teacher/attendance/sessions?course_id=' . $course->id) ?>" class="btn btn-info btn-block">
                                <i class="fas fa-clipboard-list mb-2 d-block"></i>
                                View Sessions
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="<?= base_url('teacher/attendance/generate_qr_code?course_id=' . $course->id) ?>" class="btn btn-warning btn-block">
                                <i class="fas fa-qrcode mb-2 d-block"></i>
                                Generate QR
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sessions Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Recent Attendance Sessions</h6>
            <a href="<?= base_url('teacher/attendance/sessions?course_id=' . $course->id) ?>" class="btn btn-sm btn-primary">
                View All Sessions
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Session Name</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Attendance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="recent-sessions">
                        <!-- This will be loaded via AJAX -->
                        <tr>
                            <td colspan="6" class="text-center">Loading recent sessions...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Page level JavaScript -->
<script>
    // AJAX to load recent sessions
    $(document).ready(function() {
        loadRecentSessions();
    });
    
    function loadRecentSessions() {
        $.ajax({
            url: '<?= base_url('teacher/attendance/ajax_get_recent_sessions') ?>',
            type: 'POST',
            data: {
                course_id: <?= $course->id ?>,
                limit: 5
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    displayRecentSessions(response.sessions);
                } else {
                    $('#recent-sessions').html('<tr><td colspan="6" class="text-center">Error loading sessions.</td></tr>');
                }
            },
            error: function() {
                $('#recent-sessions').html('<tr><td colspan="6" class="text-center">Error loading sessions.</td></tr>');
            }
        });
    }
    
    function displayRecentSessions(sessions) {
        if (sessions.length === 0) {
            $('#recent-sessions').html('<tr><td colspan="6" class="text-center">No sessions found for this course.</td></tr>');
            return;
        }
        
        var html = '';
        $.each(sessions, function(index, session) {
            html += '<tr>';
            html += '<td>' + session.session_name + '</td>';
            html += '<td>' + session.session_date + '</td>';
            html += '<td>' + session.start_time + ' - ' + session.end_time + '</td>';
            html += '<td>' + (session.is_active === '1' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>') + '</td>';
            html += '<td>' + session.attendance_count + ' students</td>';
            html += '<td><a href="<?= base_url('teacher/attendance/session_details/') ?>' + session.id + '" class="btn btn-sm btn-info"><i class="fas fa-eye"></i> View</a></td>';
            html += '</tr>';
        });
        
        $('#recent-sessions').html(html);
    }
</script>