<!-- Path: application/views/teacher/attendance/generate_qr.php -->
<!-- File ini adalah versi final yang dirancang untuk bekerja dengan komponen JavaScript real-time. -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-qrcode me-2"></i> Attendance QR Code
        </h1>
        <div>
            <a href="<?php echo site_url('teacher/schedules'); ?>" class="btn btn-outline-primary btn-sm shadow-sm me-2">
                <i class="fas fa-list fa-sm"></i> Schedules
            </a>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php $this->load->view('partials/flash_messages'); ?>

    <div class="row">
        <!-- QR Code Generator Card -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <!-- Card Header -->
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between bg-gradient-primary">
                    <h6 class="m-0 font-weight-bold text-white">
                        <i class="fas fa-qrcode me-2"></i> QR Code Generator
                    </h6>
                    <!-- Schedule Status Container - Diperbarui oleh JavaScript -->
                    <div id="scheduleStatusContainer">
                        <span class="badge bg-light text-primary shadow-sm">Loading status...</span>
                    </div>
                </div>

                <!-- Card Body -->
                <div class="card-body p-4">
                    <!-- Active Schedule Info - Diisi oleh JavaScript -->
                    <div id="activeScheduleInfo" style="display: none;">
                        <div class="alert alert-info shadow-sm border-0 mb-4">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="icon-circle bg-info text-white">
                                        <i class="fas fa-info"></i>
                                    </div>
                                </div>
                                <div id="scheduleDetails">
                                    <!-- Detail jadwal akan ditambahkan di sini oleh JavaScript -->
                                </div>
                            </div>
                        </div>

                        <!-- Hidden data attributes for JavaScript -->
                        <div id="qrSettings"
                            data-auto-refresh="true"
                            data-refresh-interval="20"
                            data-schedule-id="<?php echo isset($schedule_id) ? $schedule_id : ''; ?>">
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-center gap-3 mb-4">
                            <!-- Generate QR Button -->
                            <button id="generateQrBtn" data-schedule-id="<?php echo isset($schedule_id) ? $schedule_id : ''; ?>" class="btn btn-primary btn-lg px-4 py-3 shadow-lg">
                                <i class="fas fa-qrcode me-2"></i> Generate QR Code
                            </button>

                            <!-- Manual Entry Button -->
                            <button id="manual-entry-btn" data-schedule-id="<?php echo isset($schedule_id) ? $schedule_id : ''; ?>" class="btn btn-outline-success btn-lg px-4 py-3 shadow-lg">
                                <i class="fas fa-user-plus me-2"></i> Manual Entry
                            </button>
                        </div>

                        <!-- QR Code Display Area -->
                        <div id="qrContainer" style="display: none;">
                            <div class="qr-display-card">
                                <div class="row">
                                    <!-- QR Code Section -->
                                    <div class="col-lg-8">
                                        <div class="qr-code-section">
                                            <div class="qr-code-wrapper">
                                                <img id="qrImage" src="" alt="QR Code" class="qr-code-image">
                                                <div class="qr-code-overlay">
                                                    <div class="qr-corner qr-corner-tl"></div>
                                                    <div class="qr-corner qr-corner-tr"></div>
                                                    <div class="qr-corner qr-corner-bl"></div>
                                                    <div class="qr-corner qr-corner-br"></div>
                                                </div>
                                            </div>
                                            <div class="qr-instructions">
                                                <h5 class="text-center mb-2">Scan to Take Attendance</h5>
                                                <p class="text-center text-muted mb-0">Position your camera here to scan</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Code and Controls Section -->
                                    <div class="col-lg-4">
                                        <div class="qr-controls-section">
                                            <div class="schedule-code-display">
                                                <h6 class="text-center text-muted mb-2">Or Enter Code Manually</h6>
                                                <div class="code-badge-container">
                                                    <span id="randomCode" class="schedule-code-badge"></span>
                                                </div>
                                            </div>
                                            
                                            <div class="qr-status-info">
                                                <div class="status-item">
                                                    <i class="fas fa-clock text-warning"></i>
                                                    <div class="status-text">
                                                        <span class="status-label">Expires in</span>
                                                        <span id="expiryTime" class="status-value text-danger">0</span>
                                                        <span class="status-unit">seconds</span>
                                                    </div>
                                                </div>
                                                
                                                <div class="status-item">
                                                    <i class="fas fa-sync fa-spin text-info"></i>
                                                    <div class="status-text">
                                                        <span class="status-label">Auto-refresh every</span>
                                                        <span id="refreshInterval" class="status-value">20</span>
                                                        <span class="status-unit">seconds</span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="qr-actions">
                                                <a id="downloadQrBtn" href="#" class="btn btn-success btn-lg w-100 shadow-sm" download="attendance_qr.png">
                                                    <i class="fas fa-download me-2"></i> Download QR
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Active Schedule Warning - Ditampilkan jika tidak ada jadwal aktif -->
                    <div id="noActiveScheduleWarning" style="display: none;">
                        <div class="alert alert-warning mb-4 shadow-sm border-0">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="icon-circle bg-warning text-white">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5 class="alert-heading mb-1">No Active Schedule</h5>
                                    <p class="mb-0">You don't have an active schedule at this time. Please check your schedule for today's classes.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Loading State -->
                    <div id="loadingState">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-3 mb-0 text-muted">Checking your schedule...</p>
                        </div>
                    </div>

                    <!-- Error Display -->
                    <div id="qrErrorContainer" style="display: none;">
                        <div class="alert alert-danger mt-3 shadow-sm border-0">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <span id="qrErrorMessage"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Today's Schedules - Ditampilkan jika tidak ada jadwal aktif -->
                    <div id="todaySchedulesContainer" style="display: none;">
                        <div class="card mb-4 shadow-sm border-0">
                            <div class="card-header bg-light py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Today's Schedules</h6>
                            </div>
                            <div class="card-body">
                                <div id="todaySchedulesList">
                                    <!-- Daftar jadwal akan diisi oleh JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Instructions Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 bg-gradient-info text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-lightbulb me-2"></i> Instructions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h5 class="border-bottom pb-2 mb-3 text-primary">How It Works</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <ol class="instructions-list small">
                                    <li>QR codes are automatically generated when you have an active schedule.</li>
                                    <li>Display the QR code to your students so they can scan it.</li>
                                    <li>Students can also manually enter the schedule code.</li>
                                </ol>
                            </div>
                            <div class="col-md-6">
                                <ol class="instructions-list small" start="4">
                                    <li>The attendance list will update automatically in real-time.</li>
                                    <li>QR codes refresh automatically every 20 seconds for security.</li>
                                    <li>Use "Manual Entry" for students without devices.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance List Card -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4 attendance-card">
                <div class="card-header bg-gradient-success text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-clipboard-list me-2"></i> Attendance List
                    </h6>
                    <div>
                        <span class="badge bg-light text-success shadow-sm" id="attendance-count">0 / 0</span>
                        <button id="refreshAttendanceBtn" class="btn btn-sm btn-light ms-2 shadow-sm" title="Refresh List">
                            <i class="fas fa-sync"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="input-group" style="max-width: 200px;">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control form-control-sm" id="attendanceSearch" placeholder="Search...">
                            </div>
                            <div>
                                <select id="attendanceStatus" class="form-select form-select-sm">
                                    <option value="all">All</option>
                                    <option value="hadir" selected>Present</option>
                                    <option value="belum">Not Present</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-3 mb-2">
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="time-display">
                                        <i class="fas fa-clock text-primary"></i>
                                        <span class="text-muted small d-block">Current Time</span>
                                        <span id="current-time" class="fw-bold small"></span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="time-display">
                                        <i class="fas fa-hourglass-half text-warning"></i>
                                        <span class="text-muted small d-block">Remaining</span>
                                        <span id="schedule-countdown" class="fw-bold small">00:00:00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance table container -->
                    <div class="table-responsive attendance-table-container">
                        <table class="table table-sm table-bordered table-striped table-hover" id="attendanceTable">
                            <thead class="table-light">
                                <tr>
                                    <th width="30">No</th>
                                    <th width="80">NIM</th>
                                    <th>Student</th>
                                    <th width="60" class="text-center">Time</th>
                                    <th width="70" class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceTableBody">
                                <tr id="loading-row">
                                    <td colspan="5" class="text-center py-4">
                                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-2 mb-0 small">Loading attendance data...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-light py-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small">
                                <i class="fas fa-circle text-success me-1" style="font-size: 0.6rem;"></i>
                                Real-time updates
                            </span>
                        </div>
                        <div>
                            <button id="exportBtn" class="btn btn-sm btn-outline-primary shadow-sm" disabled>
                                <i class="fas fa-download me-1"></i> Export
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Terminate Schedule Confirmation Modal -->
<div class="modal fade" id="terminateScheduleModal" tabindex="-1" aria-labelledby="terminateScheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="terminateScheduleModalLabel">Confirm Schedule Termination</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="terminateScheduleMessage">Are you sure you want to terminate this schedule?</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <span id="terminateScheduleWarning">This action cannot be undone.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmTerminateBtn" class="btn btn-danger">Terminate Schedule</a>
            </div>
        </div>
    </div>
</div>

<!-- Manual Entry Container -->
<div id="manual-entry-container"></div>

<!-- ============================================================================== -->
<!-- SCRIPT LOADER -->
<!-- Bagian ini memuat semua file JavaScript yang diperlukan secara berurutan. -->
<!-- Pastikan AttendanceScriptLoader.js sudah diperbarui untuk memuat TeacherAttendanceList.js -->
<!-- ============================================================================== -->
<script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>
<script>
    // Variabel global yang diperlukan oleh skrip-skrip berikutnya
    var BASE_URL = "<?php echo base_url(); ?>";
    var STUDENT_ID = "<?php echo $this->session->userdata('student_id') ?: ''; ?>";
    var SCHEDULE_ID = "<?php echo isset($schedule_id) ? $schedule_id : ''; ?>";
</script>

<!-- Cukup panggil script loader, ini akan memuat semua file yang diperlukan sesuai halaman -->
<script src="<?php echo base_url('assets/js/students-side/AttendanceScriptLoader.js'); ?>"></script>

<style>
    /* Gradient backgrounds for cards */
    .bg-gradient-primary {
        background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
    }
    
    .bg-gradient-success {
        background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);
    }
    
    .bg-gradient-info {
        background: linear-gradient(135deg, #36b9cc 0%, #258391 100%);
    }

    /* Icon circle styling */
    .icon-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    /* QR Code Display Styling */
    .qr-display-card {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 20px;
        padding: 2rem;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }

    .qr-code-section {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 500px;
    }

    .qr-code-wrapper {
        position: relative;
        padding: 3rem;
        background: white;
        border-radius: 20px;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        margin-bottom: 1.5rem;
    }

    .qr-code-image {
        width: 100%;
        max-width: 500px;
        min-width: 400px;
        height: auto;
        border-radius: 12px;
        display: block;
    }

    /* QR Code corner indicators */
    .qr-code-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        pointer-events: none;
    }

    .qr-corner {
        position: absolute;
        width: 40px;
        height: 40px;
        border: 4px solid #4e73df;
    }

    .qr-corner-tl {
        top: 1.5rem;
        left: 1.5rem;
        border-right: none;
        border-bottom: none;
        border-top-left-radius: 8px;
    }

    .qr-corner-tr {
        top: 1.5rem;
        right: 1.5rem;
        border-left: none;
        border-bottom: none;
        border-top-right-radius: 8px;
    }

    .qr-corner-bl {
        bottom: 1.5rem;
        left: 1.5rem;
        border-right: none;
        border-top: none;
        border-bottom-left-radius: 8px;
    }

    .qr-corner-br {
        bottom: 1.5rem;
        right: 1.5rem;
        border-left: none;
        border-top: none;
        border-bottom-right-radius: 8px;
    }

    .qr-instructions h5 {
        color: #4e73df;
        font-weight: 600;
    }

    /* QR Controls Section */
    .qr-controls-section {
        display: flex;
        flex-direction: column;
        justify-content: center;
        height: 100%;
        padding: 1rem;
    }

    .schedule-code-display {
        text-align: center;
        margin-bottom: 2rem;
    }

    .code-badge-container {
        background: white;
        padding: 1.5rem;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        margin-bottom: 1rem;
    }

    .schedule-code-badge {
        display: inline-block;
        background: linear-gradient(135deg, #4e73df, #36b9cc);
        color: white;
        font-size: 2.5rem;
        font-weight: bold;
        padding: 1rem 1.5rem;
        border-radius: 12px;
        letter-spacing: 4px;
        font-family: 'Courier New', monospace;
        box-shadow: 0 5px 15px rgba(78, 115, 223, 0.3);
    }

    .qr-status-info {
        margin-bottom: 2rem;
    }

    .status-item {
        display: flex;
        align-items: center;
        background: white;
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1rem;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
    }

    .status-item i {
        font-size: 1.2rem;
        margin-right: 1rem;
        width: 20px;
        text-align: center;
    }

    .status-text {
        flex: 1;
    }

    .status-label {
        display: block;
        font-size: 0.8rem;
        color: #6c757d;
        margin-bottom: 0.25rem;
    }

    .status-value {
        font-size: 1.1rem;
        font-weight: bold;
    }

    .status-unit {
        font-size: 0.9rem;
        color: #6c757d;
        margin-left: 0.25rem;
    }

    /* Time display styling */
    .time-display {
        background: white;
        padding: 0.75rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 0.5rem;
    }

    .time-display i {
        font-size: 1.1rem;
        margin-bottom: 0.25rem;
    }

    /* Attendance card styling */
    .attendance-card {
        min-height: 600px;
    }

    .attendance-table-container {
        max-height: 400px;
        overflow-y: auto;
        border-radius: 8px;
    }

    .attendance-table-container::-webkit-scrollbar {
        width: 6px;
    }

    .attendance-table-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
    }

    .attendance-table-container::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .attendance-table-container::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    .attendance-table-container thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background-color: #f8f9fa !important;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .table-sm td, .table-sm th {
        padding: 0.5rem 0.3rem;
        font-size: 0.85rem;
    }

    /* Instructions styling */
    .instructions-list li {
        margin-bottom: 0.75rem;
        line-height: 1.6;
        padding-left: 0.5rem;
    }

    /* Animations */
    @keyframes fadeInScale {
        from {
            opacity: 0;
            transform: scale(0.8);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }

    @keyframes highlight {
        from { background-color: rgba(255, 255, 0, 0.5); }
        to { background-color: transparent; }
    }

    .qr-code-image {
        animation: fadeInScale 0.6s ease-out;
    }

    #expiryTime,
    #schedule-countdown {
        animation: pulse 2s infinite;
    }

    .highlight-row {
        animation: highlight 2s ease-out;
    }

    /* Responsive adjustments */
    @media (max-width: 992px) {
        .qr-display-card {
            padding: 1rem;
        }
        
        .qr-code-wrapper {
            padding: 1rem;
        }
        
        .qr-code-image {
            max-width: 380px;
            min-width: 320px;
        }
        
        .schedule-code-badge {
            font-size: 2rem;
            padding: 0.75rem 1rem;
        }
        
        .qr-controls-section {
            margin-top: 2rem;
        }
    }

    @media (max-width: 768px) {
        .qr-code-image {
            max-width: 300px;
            min-width: 280px;
        }
        
        .schedule-code-badge {
            font-size: 1.75rem;
            letter-spacing: 2px;
        }
        
        .qr-code-wrapper {
            padding: 2rem;
        }
    }

    /* Button enhancements */
    .btn-lg {
        border-radius: 10px;
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
    }

    .btn-lg:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .shadow-lg {
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15) !important;
    }

    .shadow-sm {
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
    }
</style>