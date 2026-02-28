<!-- Windows path: D:\xamp\htdocs\attendance-system\application\views\student\attendance\code.php -->
<div class="container-fluid p-0">
    <div class="row justify-content-center g-0">
        <div class="col-lg-8 col-xl-6">
            <div class="card shadow-lg border-0 rounded-lg">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-keyboard me-2"></i> Enter Attendance Code
                        </h5>
                        <a href="<?= base_url('student/attendance/scan') ?>" class="btn btn-sm btn-light">
                            <i class="fas fa-qrcode me-1"></i> Scan QR Code
                        </a>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Flash Messages -->
                    <?php $this->load->view('partials/flash_messages'); ?>

                    <div class="alert alert-info mb-4 shadow-sm border-0">
                        <div class="d-flex">
                            <div class="me-3">
                                <div class="icon-circle bg-info text-white">
                                    <i class="fas fa-info"></i>
                                </div>
                            </div>
                            <div>
                                <h5 class="alert-heading mb-1">How to Use</h5>
                                <p class="mb-0">Enter the 6-digit code provided by your instructor to record your attendance.</p>
                            </div>
                        </div>
                    </div>
                    
                    <?php
                        // ==============================================================================
                        // PERBAIKAN UTAMA DI SINI:
                        // Menentukan schedule_id dari payload controller ($active_schedules)
                        // ==============================================================================
                        $active_schedule_id = '';
                        if (isset($active_schedules) && !empty($active_schedules) && isset($active_schedules[0]->id)) {
                            $active_schedule_id = $active_schedules[0]->id;
                        }
                    ?>
                    <form id="attendance-code-form">
                        <!-- Input tersembunyi ini sekarang akan diisi dengan ID yang benar -->
                        <input type="hidden" id="schedule_id_input" name="schedule_id" value="<?php echo $active_schedule_id; ?>">

                        <div class="mb-4 text-center">
                            <label for="code" class="form-label">Attendance Code <span class="text-danger">*</span></label>
                            <div class="code-input-container">
                                <input type="text" class="form-control form-control-lg code-input" id="code" name="code" 
                                    maxlength="6" autocomplete="off" placeholder="Enter 6-digit code" required
                                    inputmode="text" pattern="[A-Z0-9]*">
                            </div>
                            <small class="text-muted mt-2">The code expires in a few minutes, please enter it promptly</small>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="submit-code-btn">
                                <i class="fas fa-check-circle me-1"></i> Submit Attendance
                            </button>
                        </div>
                    </form>
                    
                    <!-- Success Message -->
                    <div id="result-container" class="mt-4 d-none">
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
                    <div id="error-container" class="mt-4 d-none">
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
                        
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('error-container').classList.add('d-none'); document.getElementById('code').focus();">
                                <i class="fas fa-redo me-1"></i> Try Again
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer bg-light py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="<?= base_url('student/attendance') ?>" class="btn btn-sm btn-link text-muted">
                            <i class="fas fa-arrow-left me-1"></i> Back to Attendance
                        </a>
                        <span class="badge bg-info">
                            <i class="fas fa-clock me-1"></i> <?= date('H:i:s') ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script library yang diperlukan -->
<script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>

<!-- Variabel global yang diperlukan -->
<script>
    var BASE_URL = "<?php echo base_url(); ?>";
    var STUDENT_ID = "<?php echo $this->session->userdata('student_id') ?: ''; ?>";
    // Variabel SCHEDULE_ID ini sekarang juga akan diisi dengan benar
    var SCHEDULE_ID = "<?php echo $active_schedule_id; ?>";
</script>

<!-- Cukup panggil script loader, ini akan memuat semua file yang diperlukan sesuai halaman -->
<script src="<?php echo base_url('assets/js/students-side/AttendanceScriptLoader.js'); ?>"></script>

<style>
.icon-circle {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.code-input-container {
    position: relative;
    max-width: 300px;
    margin: 0 auto;
}

.code-input {
    font-size: 2rem;
    letter-spacing: 0.75rem;
    text-align: center;
    font-family: 'Courier New', monospace;
    text-transform: uppercase;
    font-weight: bold;
    padding: 1rem 0.5rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

/* Custom focus style for the code input */
.code-input:focus {
    border-color: var(--bs-primary);
    box-shadow: 0 0 0 0.25rem rgba(var(--bs-primary-rgb), 0.25);
}

/* Fix for ARIA hidden issue */
.wrapper[aria-hidden="true"] {
    display: contents !important;
    aria-hidden: false !important;
}

/* Style for valid code input */
.code-input.is-valid {
    border-color: var(--bs-success);
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%23198754' d='M2.3 6.73L.6 4.53c-.4-1.04.46-1.4 1.1-.8l1.1 1.4 3.4-3.8c.6-.63 1.6-.27 1.2.7l-4 4.6c-.43.5-.8.4-1.1.1z'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
    padding-right: calc(1.5em + 0.75rem);
}

/* Connection warning */
#connection-warning {
    transition: all 0.3s ease;
}
</style>