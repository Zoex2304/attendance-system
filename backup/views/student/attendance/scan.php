<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\student\attendance\scan.php -->
<div class="container-fluid p-0">
    <div class="row justify-content-center g-0">
        <div class="col-lg-8 col-xl-6">
            <div class="card shadow-lg border-0 rounded-lg">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-qrcode me-2"></i> Scan Attendance QR Code
                        </h5>
                        <a href="<?= base_url('student/attendance/code') ?>" class="btn btn-sm btn-light">
                            <i class="fas fa-keyboard me-1"></i> Use Code Instead
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Permission Request Screen -->
                    <div id="permission-request" class="text-center py-5 my-3">
                        <div class="mb-4">
                            <div class="icon-circle bg-primary text-white mx-auto mb-4">
                                <i class="fas fa-camera fa-2x"></i>
                            </div>
                            <h4 class="mb-2">Camera Access Required</h4>
                            <p class="text-muted mb-4">We need camera access to scan the attendance QR code</p>
                        </div>
                        <button id="request-permission-btn" class="btn btn-primary btn-lg px-5">
                            <i class="fas fa-video me-2"></i> Enable Camera
                        </button>
                    </div>

                    <!-- QR Scanner -->
                    <div class="text-center position-relative">
                        <div id="qr-reader" class="mx-auto d-none" style="max-width: 500px; border-radius: 12px; overflow: hidden;">
                            <!-- Scanner will appear here -->
                        </div>

                        <!-- Camera Controls -->
                        <div id="camera-controls" class="mt-3 mb-3 d-none">
                            <button id="switch-camera" class="btn btn-outline-primary">
                                <i class="fas fa-sync-alt me-1"></i> Switch Camera
                            </button>
                        </div>

                        <!-- Scanning Instructions -->
                        <div id="scanning-instructions" class="mt-3 d-none small text-muted">
                            <p>Position the QR code within the scanning area</p>
                        </div>
                    </div>

                    <!-- Success Message -->
                    <div id="result-container" class="d-none">
                        <div class="alert alert-success shadow-sm border-0">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="icon-circle bg-success text-white">
                                        <i class="fas fa-check"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5 class="alert-heading mb-1">Attendance Recorded Successfully!</h5>
                                    <p class="mb-0 result-details"></p>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <a href="<?= base_url('student/attendance') ?>" class="btn btn-primary btn-lg">
                                <i class="fas fa-list me-1"></i> View Attendance
                            </a>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <div id="error-container" class="d-none">
                        <div class="alert alert-danger shadow-sm border-0">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="icon-circle bg-danger text-white">
                                        <i class="fas fa-exclamation-circle"></i>
                                    </div>
                                </div>
                                <div>
                                    <h5 class="alert-heading mb-1">Error!</h5>
                                    <p class="mb-0 error-message"></p>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="button" id="retry-button" class="btn btn-primary btn-lg me-2">
                                <i class="fas fa-redo me-1"></i> Try Again
                            </button>
                            <a href="<?= base_url('student/attendance/code') ?>" class="btn btn-outline-secondary btn-lg">
                                <i class="fas fa-keyboard me-1"></i> Enter Code Instead
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-light py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="<?= base_url('student/attendance') ?>" class="btn btn-sm btn-link text-muted">
                            <i class="fas fa-arrow-left me-1"></i> Back to Attendance
                        </a>
                        <span class="text-muted small">
                            <i class="fas fa-info-circle me-1"></i> Attendance will be recorded immediately upon scanning
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    var BASE_URL = "<?= base_url(); ?>";
</script>
<!-- Import HTML5-QR-Code library from CDN -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>
<script>
    var BASE_URL = "<?php echo base_url(); ?>";
    var SCHEDULE_ID = "<?php echo isset($schedule_id) ? $schedule_id : ''; ?>";
    const SOCKET_SERVER_URL = <?php echo json_encode($this->config->item('socket_server_url', 'socket_io')); ?>;
</script>

<script src="<?php echo base_url('assets/js/students-side/AttendanceScriptLoader.js'); ?>" defer></script>

<style>
    .icon-circle {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    #qr-reader {
        width: 100%;
        max-width: 500px;
        margin: 0 auto;
        border: 1px solid #ddd;
        border-radius: 12px;
        overflow: hidden;
        position: relative;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }

    #qr-reader video {
        width: 100% !important;
        height: auto !important;
        object-fit: cover !important;
        border-radius: 12px;
    }

    /* Customize Html5QrCode library styling */
    #qr-reader__dashboard_section_swaplink {
        display: none !important;
        /* Hide the default "Switch Camera" text link */
    }

    #qr-reader__dashboard_section_csr {
        background-color: #f8f9fa !important;
        padding: 16px !important;
        border-bottom: 1px solid #eee !important;
    }

    #qr-reader__dashboard_section_csr button {
        background-color: var(--bs-primary) !important;
        border-color: var(--bs-primary) !important;
        border-radius: 4px !important;
        padding: 8px 16px !important;
        font-size: 14px !important;
    }

    /* QR scanning frame animation */
    #scan-line-animation {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: var(--bs-primary);
        z-index: 100;
        box-shadow: 0 0 8px rgba(var(--bs-primary-rgb), 0.8);
        animation: scan-animation 2s linear infinite;
    }

    @keyframes scan-animation {
        0% {
            top: 20%;
        }

        50% {
            top: 80%;
        }

        100% {
            top: 20%;
        }
    }

    /* Style for the scan overlay */
    #scan-overlay {
        background-color: rgba(0, 0, 0, 0.6) !important;
        backdrop-filter: blur(2px);
        border-radius: 12px;
    }

    /* Improve the scanner container */
    #qr-shaded-region {
        border-width: 2px !important;
        border-color: var(--bs-primary) !important;
        border-radius: 12px !important;
    }

    /* Fix for the html5-qrcode inner container */
    .html5-qrcode-element {
        width: 100% !important;
    }
</style>