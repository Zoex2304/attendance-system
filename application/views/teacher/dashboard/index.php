<!-- Dashboard view that works directly with API endpoints -->
<div class="container-fluid">
    <!-- Welcome Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card welcome-card">
                <div class="card-body d-flex flex-wrap align-items-center">
                    <div class="welcome-avatar me-3">
                        <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="Teacher" class="rounded-circle" width="70" height="70">
                    </div>
                    <div class="welcome-content">
                        <h4 class="welcome-title">Welcome, <span id="teacher-name">Teacher</span>!</h4>
                        <p class="welcome-text mb-0">
                            <span class="badge bg-primary" id="teacher-nig">Teacher</span>
                            <span class="ms-2" id="teacher-specialization"></span>
                        </p>
                    </div>
                    <!-- Action buttons -->
                    <div class="ms-auto mt-3 mt-md-0">
                        <div id="qr-button-container" class="d-flex">
                            <!-- QR button will be added here when active schedule exists -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Row with Equal Heights -->
    <div class="row mb-4">
        <!-- Active Schedule Card -->
        <div class="col-xl-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header d-flex justify-content-between align-items-center bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calendar-day me-2"></i> Active Schedule
                    </h5>
                    <div>
                        <span id="current-time" class="badge bg-light text-primary">00:00:00</span>
                    </div>
                </div>
                <div class="card-body" id="active-schedule-container">
                    <div id="loadingState">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 mb-0">Checking your schedule...</p>
                        </div>
                    </div>

                    <div id="active-schedule-content" style="display:none;">
                        <!-- This will be populated via JavaScript -->
                    </div>

                    <div id="waiting-for-schedule" style="display:none;" class="text-center py-4">
                        <!-- This will be populated via JavaScript when no active schedule but upcoming schedule exists -->
                    </div>

                    <div id="no-schedule" style="display:none;" class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5>No Active Schedule</h5>
                        <p class="text-muted">You don't have any scheduled classes at this time.</p>
                        <a href="teacher/schedules" class="btn btn-primary">
                            <i class="fas fa-calendar-alt me-1"></i> View All Schedules
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weekly Schedule Tabs -->
        <div class="col-xl-6 mb-4">
            <div class="card shadow h-100" id="weekly-schedule-container">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calendar-week me-2"></i> Weekly Teaching Schedule
                    </h5>
                    <div>
                        <a href="teacher/schedules/calendar" class="btn btn-sm btn-light">
                            <i class="fas fa-calendar-alt me-1"></i> Calendar View
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <!-- Day Tabs -->
                    <ul class="nav nav-tabs nav-fill scrollable-tabs" id="scheduleTabs" role="tablist">
                        <!-- Tabs will be generated dynamically via JavaScript -->
                    </ul>

                    <!-- Tab Contents -->
                    <div class="tab-content" id="scheduleTabContent">
                        <!-- Content will be generated dynamically via JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Assigned Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="stat-total-courses">-</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Schedules (Today)</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="stat-active-schedules">-</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Attendance Records</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="stat-total-attendances">-</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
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



    .border-left-primary {
        border-left: 0.25rem solid #4e73df !important;
    }

    .border-left-success {
        border-left: 0.25rem solid #1cc88a !important;
    }

    .border-left-info {
        border-left: 0.25rem solid #36b9cc !important;
    }

    /* CSS for schedule tabs */




    /* Waiting icon animation */
    @keyframes pulse {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.1);
        }

        100% {
            transform: scale(1);
        }
    }

    .waiting-icon i {
        animation: pulse 2s infinite;
    }

    /* Add this CSS to your style section */
    .tab-content {
        background-color: #fff;
        min-height: 300px;
        /* Ensures minimum height */
    }

    .tab-pane {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        height: 100%;
        min-height: 300px;
        /* Matches parent min-height */
    }

    /* Style for the "No Classes Scheduled" message */
    .no-classes-message {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        width: 100%;
        height: 100%;
        padding: 40px 20px;
        /* Add padding */
    }

    .no-classes-message i {
        margin-bottom: 1rem;
        color: #6c757d;
        /* Gray color for icon */
    }

    /* Make sure the content fills the height */
    #scheduleTabContent {
        height: calc(100% - 50px);
        /* Full height minus tabs height */
    }

    /* Ensure equal height regardless of content */
    .card.h-100 .card-body {
        display: flex;
        flex-direction: column;
    }

    /* Custom breakpoint for larger screens */
    @media (max-width: 1510px) {

        /* This is just below your target width of 2156px */
        .welcome-content {
            width: 100%;
            margin-top: 15px;
        }

        .col-xl-6 {
            width: 100%;
        }

        .col-xl-4 {
            width: 100%;
        }

        /* Ensure proper spacing in mobile view */
        .welcome-card .card-body {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .welcome-card .ms-auto {
            margin-left: 0 !important;
            margin-top: 15px;
            width: 100%;
            display: flex;
            justify-content: center;
        }

        /* Add spacing between cards in mobile view */
        .col-xl-6.mb-4 {
            margin-bottom: 2rem !important;
            /* Increased gap between schedule cards */
        }

        /* Ensure the tabs are scrollable on mobile */
        .nav-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Style for scrollable tabs */
        .scrollable-tabs {
            display: flex;
            flex-wrap: nowrap;
            overflow-x: auto;
            scrollbar-width: thin;
            padding-bottom: 5px;
        }

        .scrollable-tabs::-webkit-scrollbar {
            height: 5px;
        }

        .scrollable-tabs::-webkit-scrollbar-thumb {
            background-color: rgba(78, 115, 223, 0.5);
            border-radius: 10px;
        }

        .scrollable-tabs::-webkit-scrollbar-track {
            background-color: #f8f9fc;
        }

        .scrollable-tabs .nav-item {
            flex: 0 0 auto;
            white-space: nowrap;
        }
    }

    .custom-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        width: 350px;
        background: #fff;
        color: #333;
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
        font-family: 'Segoe UI', sans-serif;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .notif-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        border-bottom: 1px solid #eee;
        background-color: #f5f5f5;
    }

    .notif-icon {
        font-size: 18px;
        margin-right: 8px;
    }

    .notif-close {
        background: none;
        border: none;
        font-size: 18px;
        cursor: pointer;
        color: #888;
    }

    .notif-body {
        padding: 14px 16px;
        font-size: 14px;
    }

    .notif-footer {
        padding: 12px 16px;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        background-color: #fafafa;
        border-top: 1px solid #eee;
    }

    .notif-btn {
        border: none;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 13px;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.2s ease;
    }

    .notif-primary {
        background-color: #007bff;
        color: #fff;
    }

    .notif-primary:hover {
        background-color: #0069d9;
    }

    .notif-secondary {
        background-color: #e2e6ea;
        color: #333;
    }

    .notif-secondary:hover {
        background-color: #d6d8db;
    }

    .notif-timer-bar {
        height: 3px;
        background-color: #28a745;
        width: 100%;
        transition: width 10000ms linear;
    }
</style>

<script>
    // Define BASE_URL for use in external JavaScript
    var BASE_URL = "<?php echo base_url(); ?>";
    var TEACHER_ID = "<?php echo $this->session->userdata('teacher_id') ?: ''; ?>";
</script>

<!-- Include Socket.IO library -->
<script src="https://cdn.socket.io/4.5.0/socket.io.min.js"></script>

<!-- Include Socket Singleton helper -->
<script src="<?php echo base_url('assets/js/teacher/socket-singleton.js'); ?>"></script>

<!-- Include custom socket managers -->
<script src="<?php echo base_url('assets/js/SocketManager.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/AttendanceEventManager.js'); ?>"></script>

<!-- Include Animate.css for animations -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

<script src="<?php echo base_url('assets/js/teacher/config.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/teacher/state.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/teacher/utils.js'); ?>"></script>

<!-- Services -->
<script src="<?php echo base_url('assets/js/teacher/api-service.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/teacher/notification-service.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/teacher/ui-manager.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/teacher/websocket-service.js'); ?>"></script>

<!-- Controller and Initialization -->
<script src="<?php echo base_url('assets/js/teacher/controller.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/teacher/teacher-dashboard.js'); ?>"></script>

<!-- Optional Testing Tools -->
<script src="<?php echo base_url('assets/js/teacher/test-helpers.js'); ?>"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        console.log("ASDASDASDADA", TEACHER_ID);
        document.addEventListener('click', () => {
            document.documentElement.setAttribute('data-user-interacted', 'true');
        }, {
            once: true
        });
    });
</script>