<!-- Path: application/views/teacher/attendance/generate_qr.php -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-qrcode me-2"></i> Attendance QR Code
        </h1>
        <div>
            <a href="<?php echo site_url('teacher/attendance/sessions'); ?>" class="btn btn-outline-primary btn-sm shadow-sm me-2">
                <i class="fas fa-list fa-sm"></i> Sessions
            </a>
            <a href="<?php echo site_url('teacher/attendance/create_session'); ?>" class="btn btn-primary btn-sm shadow-sm">
                <i class="fas fa-plus-circle fa-sm"></i> New Session
            </a>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php $this->load->view('partials/flash_messages'); ?>

    <div class="row">
        <!-- QR Code Generator Card -->
        <div class="col-xl-6 col-lg-5">
            <div class="card shadow mb-4">
                <!-- Card Header -->
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between bg-primary">
                    <h6 class="m-0 font-weight-bold text-white">QR Code Generator</h6>
                    <!-- Session Status Container - This will be updated by JavaScript -->
                    <div id="sessionStatusContainer">
                        <?php if ($active_session): ?>
                            <span class="badge bg-light text-primary me-2">Active Session</span>
                            <div class="dropdown d-inline">
                                <button class="btn btn-sm btn-light dropdown-toggle" type="button" id="sessionActions" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-cog"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="sessionActions">
                                    <li>
                                        <a class="dropdown-item text-warning" href="javascript:void(0);" onclick="confirmTerminateSession('deactivate')">
                                            <i class="fas fa-pause me-2"></i> Deactivate Session
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item text-danger" href="javascript:void(0);" onclick="confirmTerminateSession('delete')">
                                            <i class="fas fa-trash-alt me-2"></i> Delete Session
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <span class="badge bg-warning">No Active Session</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Card Body -->
                <div class="card-body">
                    <?php if ($active_session): ?>
                        <!-- Active Session Info -->
                        <div class="alert alert-info shadow-sm border-0 mb-4">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="icon-circle bg-info text-white">
                                        <i class="fas fa-info"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5 class="alert-heading mb-1"><?php echo $active_session->session_name; ?></h5>
                                    <p class="mb-0">
                                        <strong>Course:</strong> <?php echo $active_session->course_name; ?> (<?php echo $active_session->course_code; ?>)<br>
                                        <strong>Date:</strong> <?php echo date('d F Y', strtotime($active_session->session_date)); ?><br>
                                        <strong>Time:</strong> <?php echo date('H:i', strtotime($active_session->start_time)); ?> - <?php echo date('H:i', strtotime($active_session->end_time)); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Hidden data attributes for JavaScript -->
                        <div id="qrSettings"
                            data-auto-refresh="<?php echo isset($auto_refresh) && $auto_refresh ? 'true' : 'false'; ?>"
                            data-refresh-interval="<?php echo isset($refresh_interval) ? $refresh_interval : '20'; ?>"
                            data-session-end="<?php echo date('Y-m-d H:i:s', strtotime($active_session->session_date . ' ' . $active_session->end_time)); ?>"
                            data-session-id="<?php echo $active_session->id; ?>">
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-between mb-4">
                            <!-- Generate QR Button -->
                            <button id="generateQrBtn" class="btn btn-primary btn-lg" data-session-id="<?php echo $active_session->id; ?>">
                                <i class="fas fa-qrcode me-2"></i> Generate QR Code
                            </button>

                            <!-- Manual Entry Button -->
                            <button id="manual-entry-btn" class="btn btn-outline-success btn-lg" data-session-id="<?php echo $active_session->id; ?>">
                                <i class="fas fa-user-plus me-2"></i> Manual Entry
                            </button>
                        </div>

                        <!-- QR Code Display Area -->
                        <div id="qrContainer" style="display: none;">
                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-body">
                                    <div class="text-center">
                                        <div class="mb-3">
                                            <img id="qrImage" src="" alt="QR Code" class="img-fluid" style="max-width: 300px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);">
                                        </div>
                                        <div class="mb-4">
                                            <div class="code-display p-3 mb-3 bg-light rounded-3 d-inline-block">
                                                <h5 class="mb-1">Session Code</h5>
                                                <span id="randomCode" class="badge bg-primary fs-2 p-2"></span>
                                            </div>
                                            <div class="d-flex justify-content-center align-items-center">
                                                <div class="me-2">
                                                    <i class="fas fa-clock text-warning"></i>
                                                </div>
                                                <div>
                                                    <p class="mb-0 text-danger">QR Code expires in <span id="expiryTime" class="fw-bold">0</span> seconds</p>
                                                </div>
                                            </div>

                                            <?php if (isset($auto_refresh) && $auto_refresh): ?>
                                                <div class="alert alert-info mt-3 d-inline-flex align-items-center">
                                                    <i class="fas fa-sync fa-spin me-2"></i>
                                                    Auto-refreshing every <?php echo $refresh_interval; ?> seconds
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-center mt-3">
                                            <a id="downloadQrBtn" href="#" class="btn btn-success" download="attendance_qr.png">
                                                <i class="fas fa-download me-1"></i> Download QR
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="qrErrorContainer" style="display: none;">
                            <div class="alert alert-danger mt-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    <span id="qrErrorMessage"></span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- No Active Session Warning -->
                        <div class="alert alert-warning mb-4 shadow-sm border-0">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="icon-circle bg-warning text-white">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5 class="alert-heading mb-1">No Active Session</h5>
                                    <p class="mb-0">Please create and activate a session before generating a QR code.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Session Selection Form -->
                        <?php if (!empty($active_course) && !empty($assigned_courses)): ?>
                            <div class="card mb-4 shadow-sm border-0">
                                <div class="card-header bg-light py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Select Active Session</h6>
                                </div>
                                <div class="card-body">
                                    <form id="sessionSelectForm" action="<?php echo site_url('teacher/attendance/sessions'); ?>" method="get">
                                        <div class="form-group mb-3">
                                            <label for="courseSelect" class="form-label">Course:</label>
                                            <select class="form-select" id="courseSelect" name="course_id">
                                                <option value="">-- Select Course --</option>
                                                <?php foreach ($assigned_courses as $course): ?>
                                                    <option value="<?php echo $course->course_id; ?>" <?php echo ($active_course && $active_course->course_id == $course->course_id) ? 'selected' : ''; ?>>
                                                        <?php echo $course->course_name; ?> (<?php echo $course->course_code; ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="d-flex">
                                            <button type="submit" class="btn btn-primary me-2">
                                                <i class="fas fa-search me-1"></i> Find Sessions
                                            </button>
                                            <a href="<?php echo site_url('teacher/attendance/create_session'); ?>" class="btn btn-success">
                                                <i class="fas fa-plus-circle me-1"></i> Create New Session
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-4 shadow-sm border-0">
                                <div class="d-flex">
                                    <div class="me-3">
                                        <div class="icon-circle bg-info text-white">
                                            <i class="fas fa-info-circle"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h5 class="alert-heading mb-1">No Active Course</h5>
                                        <p class="mb-0">You need to have an active course first. Please go to <a href="<?php echo site_url('teacher/course'); ?>" class="alert-link">your courses</a> and select an active course.</p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Instructions Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-info text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-lightbulb me-2"></i> Instructions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2 mb-3">How It Works</h5>
                        <ol class="instructions-list small">
                            <li>Click the "Generate QR Code" button to create a new QR code.</li>
                            <li>Display the QR code to your students so they can scan it.</li>
                            <li>Students can also manually enter the session code.</li>
                            <li>The attendance list will update automatically.</li>
                            <li>Generate a new QR code when the current one expires.</li>
                            <li>Use "Manual Entry" for students without devices.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance List Card -->
        <div class="col-xl-6 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header bg-success text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-clipboard-list me-2"></i> Attendance List
                    </h6>
                    <?php if ($active_session): ?>
                        <div>
                            <span class="badge bg-light text-success" id="attendance-count">0</span>
                            <button id="refreshAttendanceBtn" class="btn btn-sm btn-light ms-2">
                                <i class="fas fa-sync"></i>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($active_session): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="input-group" style="max-width: 300px;">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="attendanceSearch" placeholder="Search student...">
                                </div>
                                <div>
                                    <select id="attendanceStatus" class="form-select form-select-sm">
                                        <option value="all">All</option>
                                        <option value="hadir" selected>Present</option>
                                        <option value="belum">Not Present</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-3 mb-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-success me-1">Hadir</span>
                                    <span class="badge bg-danger me-1">Belum KRS</span>
                                    <span class="text-muted small">Waktu: <span id="current-time"></span></span>
                                </div>
                                <div>
                                    <span class="text-muted small">Sisa Waktu: <span id="session-countdown">00:00:00</span></span>
                                </div>
                            </div>
                        </div>

                        <!-- Attendance table with fixed header -->
                        <div class="table-responsive attendance-table-container">
                            <table class="table table-bordered table-striped table-hover" id="attendanceTable">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40">No</th>
                                        <th width="120">NIM</th>
                                        <th>Mahasiswa</th>
                                        <th width="100">Jam</th>
                                        <th width="120">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="attendanceTableBody">
                                    <!-- Attendance data will be loaded here via AJAX -->
                                    <tr id="loading-row">
                                        <td colspan="5" class="text-center py-4">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                            <p class="mt-2 mb-0">Loading attendance data...</p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-clipboard-check fa-4x text-muted mb-3"></i>
                            <h5>No Active Session</h5>
                            <p class="text-muted">Activate a session to view the attendance list.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-light py-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <?php if ($active_session): ?>
                                <span class="text-muted small">Auto-refresh: <span id="next-refresh-time">20</span>s</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if ($active_session): ?>
                                <a href="<?php echo site_url('teacher/attendance/export_csv/' . $active_session->id); ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i> Export
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Terminate Session Confirmation Modal -->
<div class="modal fade" id="terminateSessionModal" tabindex="-1" aria-labelledby="terminateSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="terminateSessionModalLabel">Confirm Session Termination</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="terminateSessionMessage">Are you sure you want to terminate this session?</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <span id="terminateSessionWarning">This action cannot be undone.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmTerminateBtn" class="btn btn-danger">Terminate Session</a>
            </div>
        </div>
    </div>
</div>

<!-- Manual Entry Modal Container -->
<div id="manual-entry-container"></div>

<!-- Include Socket.IO library -->
<script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>

<!-- Include our custom scripts -->
<script src="<?php echo base_url('assets/js/SocketManager.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/AttendanceEventManager.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/enhanced-attendance-list.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/EnhancedQRGenerator.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/EnhancedManualEntry.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/session-controller.js'); ?>"></script>
<script>
    // Define BASE_URL for use in external JavaScript
    var BASE_URL = "<?php echo base_url(); ?>";
    var SESSION_ID = <?php echo $active_session ? $active_session->id : 'null'; ?>;
</script>
<style>
    .icon-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .code-display {
        background-color: #f8f9fa;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
    }

    .instructions-list li,
    .tips-list li {
        margin-bottom: 10px;
        line-height: 1.5;
    }

    .tips-list {
        list-style-type: none;
        padding-left: 0;
    }

    .badge.fs-2 {
        font-size: 1.75rem !important;
        letter-spacing: 3px;
        padding: 0.5rem 1rem !important;
    }

    /* Add some animation for the QR code */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: scale(0.9);
        }

        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    #qrImage {
        animation: fadeIn 0.5s ease-out;
    }

    /* Style for countdown text */
    @keyframes pulse {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.05);
        }

        100% {
            transform: scale(1);
        }
    }

    #expiryTime,
    #session-countdown {
        animation: pulse 1s infinite;
    }

    /* Fixed height table container with scrolling */
    .attendance-table-container {
        max-height: 500px;
        overflow-y: auto;
    }

    .attendance-table-container thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background-color: #f8f9fa;
    }

    /* Row highlight for newly added students */
    @keyframes highlight {
        from {
            background-color: rgba(255, 255, 0, 0.5);
        }

        to {
            background-color: transparent;
        }
    }

    .highlight-row {
        animation: highlight 2s ease-out;
    }
</style>