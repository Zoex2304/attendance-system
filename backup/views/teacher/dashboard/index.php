<div class="row">
    <!-- Welcome Card -->
    <div class="col-12 mb-4">
        <div class="card welcome-card">
            <div class="card-body d-flex align-items-center">
                <div class="welcome-avatar">
                    <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="Teacher" class="rounded-circle">
                </div>
                <div class="welcome-content">
                    <h4 class="welcome-title">Welcome, <?= $teacher->full_name ?>!</h4>
                    <p class="welcome-text mb-0">
                        <span class="badge bg-primary"><?= $teacher->nig ?></span>
                        <span class="ms-2"><?= $teacher->specialization ?></span>
                    </p>
                </div>
                <div class="ms-auto d-none d-md-block">
                    <a href="<?= base_url('teacher/attendance/generate_qr_code') ?>" class="btn btn-primary me-2">
                        <i class="fas fa-qrcode me-1"></i> Generate QR Code
                    </a>
                    <a href="<?= base_url('teacher/attendance/create_session') ?>" class="btn btn-info">
                        <i class="fas fa-plus-circle me-1"></i> New Session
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
                    <i class="fas fa-book"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['total_courses']) ?></h5>
                    <p class="stats-text">Assigned Courses</p>
                </div>
                <div class="stats-progress">
                    <small class="text-muted">Total courses assigned to you</small>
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
                    <h5 class="stats-number"><?= number_format($stats['total_sessions']) ?></h5>
                    <p class="stats-text">Total Sessions</p>
                </div>
                <div class="stats-progress">
                    <small class="text-muted"><?= number_format($stats['month_sessions']) ?> sessions this month</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <div class="stats-icon bg-success">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stats-info">
                    <h5 class="stats-number"><?= number_format($stats['total_attendances']) ?></h5>
                    <p class="stats-text">Total Attendances</p>
                </div>
                <div class="stats-progress">
                    <small class="text-muted">Students who attended your sessions</small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body">
                <?php if ($active_course): ?>
                    <div class="stats-icon bg-warning">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stats-info">
                        <h5 class="stats-number"><?= $active_course->course_code ?></h5>
                        <p class="stats-text">Active Course</p>
                    </div>
                    <div class="stats-progress">
                        <small class="text-muted"><?= $active_course->course_name ?></small>
                    </div>
                <?php else: ?>
                    <div class="stats-icon bg-secondary">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stats-info">
                        <h5 class="stats-number">None</h5>
                        <p class="stats-text">No Active Course</p>
                    </div>
                    <div class="stats-progress">
                        <button class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#selectCourseModal">
                            <i class="fas fa-book me-1"></i> Select Course
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Assigned Courses Card -->
    <div class="col-xl-6 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Assigned Courses</h5>
                <a href="<?= base_url('teacher/courses') ?>" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($assigned_courses)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No courses assigned yet.</p>
                        <p>Contact an admin to have courses assigned to you.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Code</th>
                                    <th>Year/Semester</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assigned_courses as $course): ?>
                                    <tr>
                                        <td><?= $course->course_name ?></td>
                                        <td><?= $course->course_code ?></td>
                                        <td><?= $course->academic_year ?> (<?= ucfirst($course->semester) ?>)</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary set-active-course" data-id="<?= $course->id ?>">
                                                <i class="fas fa-check-circle"></i> Set Active
                                            </button>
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
                <a href="<?= base_url('teacher/attendance/sessions') ?>" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_sessions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No attendance sessions found.</p>
                        <p>Create a new session to get started.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Session</th>
                                    <th>Course</th>
                                    <th>Date</th>
                                    <th>Attendances</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sessions as $session): ?>
                                    <tr>
                                        <td><?= $session->session_name ?></td>
                                        <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                        <td>
                                            <?= date('d M Y', strtotime($session->session_date)) ?><br>
                                            <small class="text-muted">
                                                <?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?= $session->attendance_count ?> students</span>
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
    <!-- Upcoming Sessions Card -->
    <div class="col-xl-12 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Upcoming Sessions</h5>
                <a href="<?= base_url('teacher/attendance/create_session') ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus-circle me-1"></i> Create Session
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($upcoming_sessions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No upcoming sessions scheduled.</p>
                        <p>Create a new session to get started.</p>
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
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcoming_sessions as $session): ?>
                                    <tr>
                                        <td><?= $session->session_name ?></td>
                                        <td><?= $session->course_name ?> (<?= $session->course_code ?>)</td>
                                        <td>
                                            <?php if ($session->session_date == date('Y-m-d')): ?>
                                                <span class="badge bg-primary">Today</span>
                                            <?php else: ?>
                                                <?= date('d M Y', strtotime($session->session_date)) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('H:i', strtotime($session->start_time)) ?> - <?= date('H:i', strtotime($session->end_time)) ?></td>
                                        <td>
                                            <?php if ($session->is_active): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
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

<!-- Select Course Modal -->
<div class="modal fade" id="selectCourseModal" tabindex="-1" aria-labelledby="selectCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="selectCourseModalLabel">Select Active Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($assigned_courses)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No courses assigned yet.</p>
                        <p>Contact an admin to have courses assigned to you.</p>
                    </div>
                <?php else: ?>
                    <p>Please select the course you are currently teaching to generate attendance QR codes.</p>
                    <div class="list-group">
                        <?php foreach ($assigned_courses as $course): ?>
                            <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center set-active-course" data-id="<?= $course->id ?>" data-bs-dismiss="modal">
                                <div>
                                    <strong><?= $course->course_name ?></strong>
                                    <div class="text-muted small"><?= $course->course_code ?> | <?= $course->academic_year ?> (<?= ucfirst($course->semester) ?>)</div>
                                </div>
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for handling course selection -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Set active course buttons
        document.querySelectorAll('.set-active-course').forEach(function(button) {
            button.addEventListener('click', function() {
                const assignmentId = this.getAttribute('data-id');
                setActiveCourse(assignmentId);
            });
        });

        // Function to set active course via AJAX
        function setActiveCourse(assignmentId) {
            // Show loading indicator
            const button = document.querySelector(`.set-active-course[data-id="${assignmentId}"]`);
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Setting...';
            button.disabled = true;

            fetch('<?= base_url('teacher/dashboard/set_active_course') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `assignment_id=${assignmentId}&<?= $this->security->get_csrf_token_name() ?>=<?= $this->security->get_csrf_hash() ?>`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success message
                        showToast('success', data.message);

                        // Reload page to show updated active course
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    } else {
                        // Show error message
                        showToast('error', data.error);

                        // Reset button
                        button.innerHTML = originalText;
                        button.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error setting active course:', error);
                    showToast('error', 'Failed to set active course. Please try again.');

                    // Reset button
                    button.innerHTML = originalText;
                    button.disabled = false;
                });
        }

        // Function to show toast messages
        function showToast(type, message) {
            // Check if we have SweetAlert2 available
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: type,
                    title: type === 'success' ? 'Success' : 'Error',
                    text: message,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
            } else {
                // Fallback to alert
                alert(message);
            }
        }
    });
</script>

<!-- Custom CSS for dashboard -->
<style>
    .welcome-card {
        background-image: linear-gradient(to right, #4e73df, #224abe);
        color: white;
    }

    .welcome-avatar img {
        width: 70px;
        height: 70px;
        object-fit: cover;
        border: 3px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .welcome-content {
        margin-left: 20px;
    }

    .stats-card {
        transition: transform 0.3s ease;
    }

    .stats-card:hover {
        transform: translateY(-5px);
    }

    .stats-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
        margin-bottom: 15px;
    }

    .stats-number {
        font-size: 1.8rem;
        font-weight: 600;
        margin-bottom: 5px;
    }

    .stats-text {
        color: #6c757d;
        margin-bottom: 10px;
    }
</style>