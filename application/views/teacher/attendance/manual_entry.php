<!-- Path: application/views/teacher/attendance/manual_entry.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-user-check me-2"></i> Manual Attendance Entry
        </h1>
        <div>
            <a href="<?php echo site_url('teacher/attendance/sessions'); ?>" class="btn btn-outline-primary btn-sm shadow-sm me-2">
                <i class="fas fa-list fa-sm"></i> Sessions
            </a>
            <a href="<?php echo site_url('teacher/attendance/generate_qr_code'); ?>" class="btn btn-primary btn-sm shadow-sm">
                <i class="fas fa-qrcode fa-sm"></i> Generate QR
            </a>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if ($this->session->flashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $this->session->flashdata('success'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($this->session->flashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $this->session->flashdata('error'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-xl-6 col-lg-6 col-md-12">
            <!-- Active Session Card -->
            <?php if ($active_session): ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-success text-white">
                    <h6 class="m-0 font-weight-bold">Active Session</h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4">
                        <div class="d-flex">
                            <div class="me-3">
                                <div class="icon-circle bg-info text-white">
                                    <i class="fas fa-info"></i>
                                </div>
                            </div>
                            <div>
                                <h5 class="mb-1"><?php echo $active_session->session_name; ?></h5>
                                <p class="mb-0">
                                    <strong>Course:</strong> <?php echo $active_session->course->name; ?> (<?php echo $active_session->course->code; ?>)<br>
                                    <strong>Date:</strong> <?php echo date('d F Y', strtotime($active_session->session_date)); ?><br>
                                    <strong>Time:</strong> <?php echo date('H:i', strtotime($active_session->start_time)); ?> - <?php echo date('H:i', strtotime($active_session->end_time)); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Manual NIM Input Form -->
                    <form id="manual-attendance-form" method="post">
                        <input type="hidden" name="session_id" value="<?php echo $active_session->id; ?>">
                        <input type="hidden" name="step" value="2">
                        
                        <div class="form-group mb-3">
                            <label for="student_nim" class="form-label">Student ID (NIM) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="student_nim" name="student_nim" placeholder="e.g., 21.11.1234" required autofocus>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-check me-1"></i> Record Attendance
                                </button>
                            </div>
                            <small class="form-text text-muted">Enter the student's NIM to record their attendance.</small>
                        </div>
                    </form>

                    <!-- Status Display -->
                    <div id="status-container" class="d-none mt-3">
                        <div id="success-alert" class="alert alert-success d-none">
                            <i class="fas fa-check-circle me-2"></i> <span id="success-message"></span>
                        </div>
                        <div id="error-alert" class="alert alert-danger d-none">
                            <i class="fas fa-exclamation-circle me-2"></i> <span id="error-message"></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- No Active Session Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-warning">
                    <h6 class="m-0 font-weight-bold">No Active Session</h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning mb-4">
                        <div class="d-flex">
                            <div class="me-3">
                                <div class="icon-circle bg-warning text-white">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                            </div>
                            <div>
                                <h5 class="mb-1">No Active Session Found</h5>
                                <p class="mb-1">You need to select or create an active session before you can record attendance.</p>
                                
                                <div class="mt-3">
                                    <button id="check-active-session-btn" class="btn btn-warning">
                                        <i class="fas fa-sync-alt me-1"></i> Check for Active Session
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Session Selection Form -->
                    <form method="GET" action="<?php echo site_url('teacher/attendance/manual_entry'); ?>">
                        <div class="form-group mb-3">
                            <label for="course_id" class="form-label">Select Course</label>
                            <?php echo form_dropdown('course_id', $course_options, $selected_course, ['class' => 'form-select', 'id' => 'course_id']); ?>
                            <small class="form-text text-muted">Select a course to see active sessions.</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i> Find Active Sessions
                        </button>
                        
                        <a href="<?php echo site_url('teacher/attendance/create_session'); ?>" class="btn btn-success ms-2">
                            <i class="fas fa-plus-circle me-1"></i> Create New Session
                        </a>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- Instructions Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-info text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-lightbulb me-2"></i> Instructions
                    </h6>
                </div>
                <div class="card-body">
                    <h5 class="mb-3">How to Use Manual Entry</h5>
                    <p>Use this feature when students are unable to scan the QR code or enter the attendance code themselves.</p>
                    
                    <ol class="small">
                        <li>Make sure you have an active session.</li>
                        <li>Enter the student's NIM in the input field.</li>
                        <li>Click "Record Attendance" to save their attendance.</li>
                        <li>The student's attendance will be recorded with the current time.</li>
                        <li>You'll see a confirmation message when attendance is successfully recorded.</li>
                    </ol>
                    
                    <div class="alert alert-info small mt-3 mb-0">
                        <i class="fas fa-info-circle me-2"></i> Note: Manual entry records will be marked as "Manual Entry" in the attendance reports.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-lg-6 col-md-12">
            <!-- Recent Manual Entries Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Manual Entries</h6>
                    <?php if ($active_session): ?>
                    <button id="refresh-entries-btn" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-sync"></i> Refresh
                    </button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($active_session): ?>
                    <div class="table-responsive recent-entries-container">
                        <table class="table table-bordered table-hover" id="recent-entries-table">
                            <thead class="table-light">
                                <tr>
                                    <th width="60">No</th>
                                    <th width="120">NIM</th>
                                    <th>Name</th>
                                    <th width="100">Time</th>
                                </tr>
                            </thead>
                            <tbody id="recent-entries-body">
                                <tr id="loading-row">
                                    <td colspan="4" class="text-center py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-2 mb-0">Loading recent entries...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                        <h5>No Active Session</h5>
                        <p class="text-muted">Recent entries will be shown here when you have an active session.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Session Details Card -->
            <?php if ($active_session): ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Attendance Summary</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <h5 id="attendance-count">0</h5>
                                <p class="text-muted mb-0">Students Attended</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <h5 id="manual-count">0</h5>
                                <p class="text-muted mb-0">Manual Entries</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Session Actions -->
                    <div class="d-flex justify-content-between mt-3">
                        <a href="<?php echo site_url('teacher/attendance/session_details/' . $active_session->id); ?>" class="btn btn-info">
                            <i class="fas fa-clipboard-list me-1"></i> Session Details
                        </a>
                        <a href="<?php echo site_url('teacher/attendance/generate_qr_code'); ?>" class="btn btn-primary">
                            <i class="fas fa-qrcode me-1"></i> Generate QR Code
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check if we have an active session
    const hasActiveSession = <?php echo $active_session ? 'true' : 'false'; ?>;
    
    if (hasActiveSession) {
        // Set up the manual entry form
        const form = document.getElementById('manual-attendance-form');
        const nimInput = document.getElementById('student_nim');
        const successAlert = document.getElementById('success-alert');
        const errorAlert = document.getElementById('error-alert');
        const successMessage = document.getElementById('success-message');
        const errorMessage = document.getElementById('error-message');
        const statusContainer = document.getElementById('status-container');
        
        // Load recent entries
        loadRecentEntries();
        
        // Set up form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Show loading state
            nimInput.disabled = true;
            form.querySelector('button[type="submit"]').innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Recording...';
            
            // Prepare form data
            const formData = new FormData(form);
            const sessionId = <?php echo $active_session ? $active_session->id : 'null'; ?>;
            
            // Add CSRF token
            formData.append('<?php echo $this->security->get_csrf_token_name(); ?>', '<?php echo $this->security->get_csrf_hash(); ?>');
            
            // Send AJAX request
            fetch('<?php echo site_url('teacher/attendance/record_manual_attendance'); ?>', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // Show status container
                statusContainer.classList.remove('d-none');
                
                if (data.status === 'success') {
                    // Show success message
                    successAlert.classList.remove('d-none');
                    errorAlert.classList.add('d-none');
                    successMessage.textContent = `Attendance recorded for ${data.student.full_name} (${data.student.nim}).`;
                    
                    // Clear input field
                    nimInput.value = '';
                    
                    // Refresh recent entries
                    loadRecentEntries();
                } else {
                    // Show error message
                    successAlert.classList.add('d-none');
                    errorAlert.classList.remove('d-none');
                    errorMessage.textContent = data.message || 'Failed to record attendance.';
                }
                
                // Reset form state
                nimInput.disabled = false;
                form.querySelector('button[type="submit"]').innerHTML = '<i class="fas fa-check me-1"></i> Record Attendance';
                
                // Focus back on input field
                nimInput.focus();
                
                // Hide status after 5 seconds
                setTimeout(() => {
                    if (data.status === 'success') {
                        successAlert.classList.add('d-none');
                    } else {
                        errorAlert.classList.add('d-none');
                    }
                }, 5000);
            })
            .catch(error => {
                console.error('Error recording attendance:', error);
                
                // Show error message
                statusContainer.classList.remove('d-none');
                successAlert.classList.add('d-none');
                errorAlert.classList.remove('d-none');
                errorMessage.textContent = 'An error occurred. Please try again.';
                
                // Reset form state
                nimInput.disabled = false;
                form.querySelector('button[type="submit"]').innerHTML = '<i class="fas fa-check me-1"></i> Record Attendance';
            });
        });
        
        // Set up refresh button
        const refreshBtn = document.getElementById('refresh-entries-btn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function() {
                loadRecentEntries();
            });
        }
    } else {
        // Check for active session button
        const checkSessionBtn = document.getElementById('check-active-session-btn');
        if (checkSessionBtn) {
            checkSessionBtn.addEventListener('click', function() {
                // Show loading indicator
                checkSessionBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Checking...';
                checkSessionBtn.disabled = true;
                
                // Check for active session from schedule
                fetch('<?php echo site_url('teacher/attendance/check_active_session'); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: '<?php echo $this->security->get_csrf_token_name(); ?>=<?php echo $this->security->get_csrf_hash(); ?>'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.has_active_session) {
                            // Found an active session, reload the page
                            window.location.reload();
                        } else {
                            // No active session found
                            checkSessionBtn.innerHTML = '<i class="fas fa-times-circle me-1"></i> No Active Session Found';
                            checkSessionBtn.classList.remove('btn-warning');
                            checkSessionBtn.classList.add('btn-danger');
                            
                            // Re-enable the button after 5 seconds
                            setTimeout(() => {
                                checkSessionBtn.innerHTML = '<i class="fas fa-sync-alt me-1"></i> Check Again';
                                checkSessionBtn.classList.remove('btn-danger');
                                checkSessionBtn.classList.add('btn-warning');
                                checkSessionBtn.disabled = false;
                            }, 5000);
                        }
                    } else {
                        // Error checking for active session
                        checkSessionBtn.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> Error';
                        checkSessionBtn.classList.remove('btn-warning');
                        checkSessionBtn.classList.add('btn-danger');
                        
                        // Re-enable the button after 5 seconds
                        setTimeout(() => {
                            checkSessionBtn.innerHTML = '<i class="fas fa-sync-alt me-1"></i> Check Again';
                            checkSessionBtn.classList.remove('btn-danger');
                            checkSessionBtn.classList.add('btn-warning');
                            checkSessionBtn.disabled = false;
                        }, 5000);
                    }
                })
                .catch(error => {
                    console.error('Error checking for active session:', error);
                    checkSessionBtn.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> Error';
                    checkSessionBtn.classList.remove('btn-warning');
                    checkSessionBtn.classList.add('btn-danger');
                    
                    // Re-enable the button after 5 seconds
                    setTimeout(() => {
                        checkSessionBtn.innerHTML = '<i class="fas fa-sync-alt me-1"></i> Check Again';
                        checkSessionBtn.classList.remove('btn-danger');
                        checkSessionBtn.classList.add('btn-warning');
                        checkSessionBtn.disabled = false;
                    }, 5000);
                });
            });
        }
        
        // Check for active session automatically every 30 seconds
        setInterval(() => {
            fetch('<?php echo site_url('teacher/attendance/check_active_session'); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: '<?php echo $this->security->get_csrf_token_name(); ?>=<?php echo $this->security->get_csrf_hash(); ?>'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.has_active_session) {
                    // Found an active session, reload the page
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error checking for active session:', error);
            });
        }, 30000); // Check every 30 seconds
    }
    
    // Function to load recent entries
    function loadRecentEntries() {
        const sessionId = <?php echo $active_session ? $active_session->id : 'null'; ?>;
        
        if (!sessionId) {
            return;
        }
        
        const entriesTable = document.getElementById('recent-entries-body');
        const attendanceCount = document.getElementById('attendance-count');
        const manualCount = document.getElementById('manual-count');
        
        // Show loading state
        entriesTable.innerHTML = `
            <tr id="loading-row">
                <td colspan="4" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0">Loading recent entries...</p>
                </td>
            </tr>
        `;
        
        // Fetch attendance data
        fetch('<?php echo site_url('teacher/attendance/get_attendance_data'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `session_id=${sessionId}&<?php echo $this->security->get_csrf_token_name(); ?>=<?php echo $this->security->get_csrf_hash(); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Filter attendance records
                const attendanceRecords = data.attendance.filter(record => record.attendance_time !== null);
                
                // Count manual entries
                const manualEntries = attendanceRecords.filter(record => record.attendance_method === 'nim_input');
                
                // Update counts
                if (attendanceCount) {
                    attendanceCount.textContent = attendanceRecords.length;
                }
                
                if (manualCount) {
                    manualCount.textContent = manualEntries.length;
                }
                
                // Sort records by time (most recent first)
                attendanceRecords.sort((a, b) => {
                    return new Date(b.attendance_time) - new Date(a.attendance_time);
                });
                
                // Limit to 10 most recent
                const recentRecords = attendanceRecords.slice(0, 10);
                
                if (recentRecords.length === 0) {
                    // No records yet
                    entriesTable.innerHTML = `
                        <tr>
                            <td colspan="4" class="text-center py-4">
                                <i class="fas fa-info-circle text-info mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0">No attendance records yet.</p>
                                <p class="text-muted small">Records will appear here as students attend the session.</p>
                            </td>
                        </tr>
                    `;
                } else {
                    // Build table rows
                    let tableHtml = '';
                    
                    recentRecords.forEach((record, index) => {
                        const time = new Date(record.attendance_time);
                        const formattedTime = time.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                        
                        tableHtml += `
                            <tr${record.attendance_method === 'nim_input' ? ' class="table-warning"' : ''}>
                                <td>${index + 1}</td>
                                <td>${record.nim}</td>
                                <td>${record.full_name}</td>
                                <td>${formattedTime}</td>
                            </tr>
                        `;
                    });
                    
                    entriesTable.innerHTML = tableHtml;
                }
            } else {
                // Error loading data
                entriesTable.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-center py-4">
                            <i class="fas fa-exclamation-circle text-danger mb-2" style="font-size: 2rem;"></i>
                            <p class="mb-0">Error loading attendance records.</p>
                            <p><button id="retry-load-btn" class="btn btn-sm btn-outline-primary mt-2"><i class="fas fa-sync"></i> Retry</button></p>
                        </td>
                    </tr>
                `;
                
                // Set up retry button
                const retryBtn = document.getElementById('retry-load-btn');
                if (retryBtn) {
                    retryBtn.addEventListener('click', function() {
                        loadRecentEntries();
                    });
                }
            }
        })
        .catch(error => {
            console.error('Error loading attendance data:', error);
            
            // Error loading data
            entriesTable.innerHTML = `
                <tr>
                    <td colspan="4" class="text-center py-4">
                        <i class="fas fa-exclamation-circle text-danger mb-2" style="font-size: 2rem;"></i>
                        <p class="mb-0">Error loading attendance records.</p>
                        <p><button id="retry-load-btn" class="btn btn-sm btn-outline-primary mt-2"><i class="fas fa-sync"></i> Retry</button></p>
                    </td>
                </tr>
            `;
            
            // Set up retry button
            const retryBtn = document.getElementById('retry-load-btn');
            if (retryBtn) {
                retryBtn.addEventListener('click', function() {
                    loadRecentEntries();
                });
            }
        });
    }
    
    // Set up course selection change for session options
    const courseSelect = document.getElementById('course_id');
    if (courseSelect) {
        courseSelect.addEventListener('change', function() {
            const courseId = this.value;
            
            if (courseId) {
                // Check if the selected course has an active session from schedule
                fetch('<?php echo site_url('teacher/attendance/check_active_session'); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `<?php echo $this->security->get_csrf_token_name(); ?>=<?php echo $this->security->get_csrf_hash(); ?>&course_id=${courseId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.has_active_session) {
                        // Found an active session, reload the page
                        window.location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error checking for active session:', error);
                });
            }
        });
    }
});
</script>

<style>
    .icon-circle {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .recent-entries-container {
        max-height: 400px;
        overflow-y: auto;
    }
    
    /* Row highlight for newly added students */
    @keyframes highlight {
        from {
            background-color: rgba(255, 193, 7, 0.5);
        }
        to {
            background-color: transparent;
        }
    }
    
    .highlight-row {
        animation: highlight 2s ease-out;
    }
</style>