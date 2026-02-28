<!-- Welcome Card -->
<div class="col-12 mb-4">
    <div class="card welcome-card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="row align-items-center">
                <div class="col-auto">
                    <div class="welcome-avatar position-relative">
                        <img src="<?= base_url('assets/images/user-placeholder.jpg') ?>" alt="Student" class="rounded-circle border border-3 border-white shadow-sm" width="80" height="80">
                        <div class="position-absolute bottom-0 end-0 bg-success rounded-circle p-1">
                            <i class="fas fa-check text-white" style="font-size: 0.7rem;"></i>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="welcome-content">
                        <h4 class="welcome-title fw-bold mb-2 text-primary">Welcome back, <?= htmlspecialchars($student->full_name) ?>!</h4>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                                <i class="fas fa-id-card me-1"></i><?= htmlspecialchars($student->nim) ?>
                            </span>
                            <span class="badge bg-info-subtle text-info px-3 py-2 rounded-pill">
                                <i class="fas fa-graduation-cap me-1"></i><?= htmlspecialchars($student->program->name) ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-auto d-none d-lg-block">
                    <div class="d-flex gap-2">
                        <a href="<?= base_url('student/attendance/scan') ?>" class="btn btn-primary btn-lg rounded-pill px-4 shadow-sm">
                            <i class="fas fa-qrcode me-2"></i> Scan QR Code
                        </a>
                        <a href="<?= base_url('student/attendance/code') ?>" class="btn btn-outline-primary btn-lg rounded-pill px-4">
                            <i class="fas fa-keyboard me-2"></i> Enter Code
                        </a>
                    </div>
                </div>
            </div>
            <!-- Mobile Buttons -->
            <div class="row mt-3 d-lg-none">
                <div class="col-6">
                    <a href="<?= base_url('student/attendance/scan') ?>" class="btn btn-primary w-100 rounded-pill">
                        <i class="fas fa-qrcode me-1"></i> Scan QR
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= base_url('student/attendance/code') ?>" class="btn btn-outline-primary w-100 rounded-pill">
                        <i class="fas fa-keyboard me-1"></i> Enter Code
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Stats Cards -->
    <div class="col-lg-3 col-md-6">
        <div class="card stats-card border-0 shadow-sm h-100 overflow-hidden">
            <div class="card-body p-4 position-relative">
                <div class="d-flex align-items-center mb-3">
                    <div class="stats-icon bg-primary bg-gradient rounded-circle p-3 me-3">
                        <i class="fas fa-clipboard-check text-white"></i>
                    </div>
                    <div class="flex-fill">
                        <h5 class="stats-number fw-bold mb-1"><?= number_format($stats['attended_sessions']) ?> / <?= number_format($stats['total_sessions']) ?></h5>
                        <p class="stats-text text-muted mb-0 small">Total Attendance</p>
                    </div>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <div class="progress-bar bg-primary rounded-pill" role="progressbar"
                        style="width: <?= $stats['attendance_rate'] ?>%"
                        aria-valuenow="<?= $stats['attendance_rate'] ?>"
                        aria-valuemin="0"
                        aria-valuemax="100"></div>
                </div>
                <small class="text-muted fw-medium"><?= number_format($stats['attendance_rate'], 1) ?>% attendance rate</small>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card stats-card border-0 shadow-sm h-100 overflow-hidden">
            <div class="card-body p-4 position-relative">
                <div class="d-flex align-items-center mb-3">
                    <div class="stats-icon bg-info bg-gradient rounded-circle p-3 me-3">
                        <i class="fas fa-calendar-alt text-white"></i>
                    </div>
                    <div class="flex-fill">
                        <h5 class="stats-number fw-bold mb-1"><?= number_format($stats['month_attended']) ?> / <?= number_format($stats['month_sessions']) ?></h5>
                        <p class="stats-text text-muted mb-0 small">This Month</p>
                    </div>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <div class="progress-bar bg-info rounded-pill" role="progressbar"
                        style="width: <?= $stats['month_rate'] ?>%"
                        aria-valuenow="<?= $stats['month_rate'] ?>"
                        aria-valuemin="0"
                        aria-valuemax="100"></div>
                </div>
                <small class="text-muted fw-medium"><?= number_format($stats['month_rate'], 1) ?>% this month</small>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card stats-card border-0 shadow-sm h-100 overflow-hidden">
            <div class="card-body p-4 position-relative">
                <div class="d-flex align-items-center mb-3">
                    <div class="stats-icon bg-success bg-gradient rounded-circle p-3 me-3">
                        <i class="fas fa-qrcode text-white"></i>
                    </div>
                    <div class="flex-fill">
                        <h5 class="stats-number fw-bold mb-1"><?= number_format($stats['qr_scans']) ?></h5>
                        <p class="stats-text text-muted mb-0 small">QR Scans</p>
                    </div>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <?php $qr_percentage = $stats['attended_sessions'] > 0 ? ($stats['qr_scans'] / $stats['attended_sessions']) * 100 : 0; ?>
                    <div class="progress-bar bg-success rounded-pill" role="progressbar"
                        style="width: <?= $qr_percentage ?>%"
                        aria-valuenow="<?= $qr_percentage ?>"
                        aria-valuemin="0"
                        aria-valuemax="100"></div>
                </div>
                <small class="text-muted fw-medium"><?= number_format($qr_percentage, 1) ?>% of attendances</small>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6">
        <div class="card stats-card border-0 shadow-sm h-100 overflow-hidden">
            <div class="card-body p-4 position-relative">
                <div class="d-flex align-items-center mb-3">
                    <div class="stats-icon bg-warning bg-gradient rounded-circle p-3 me-3">
                        <i class="fas fa-keyboard text-white"></i>
                    </div>
                    <div class="flex-fill">
                        <h5 class="stats-number fw-bold mb-1"><?= number_format($stats['code_entries']) ?></h5>
                        <p class="stats-text text-muted mb-0 small">Code Entries</p>
                    </div>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <?php $code_percentage = $stats['attended_sessions'] > 0 ? ($stats['code_entries'] / $stats['attended_sessions']) * 100 : 0; ?>
                    <div class="progress-bar bg-warning rounded-pill" role="progressbar"
                        style="width: <?= $code_percentage ?>%"
                        aria-valuenow="<?= $code_percentage ?>"
                        aria-valuemin="0"
                        aria-valuemax="100"></div>
                </div>
                <small class="text-muted fw-medium"><?= number_format($code_percentage, 1) ?>% of attendances</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Active Schedule Card -->
    <div class="col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 p-4 pb-0">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-success">
                        <i class="fas fa-play-circle me-2"></i>Active Schedule
                    </h5>
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
                        <i class="fas fa-circle pulse me-1" style="font-size: 0.6rem;"></i>Live
                    </span>
                </div>
            </div>
            <div class="card-body p-4 pt-2">
                <div id="active-schedule-list">
                    <!-- Content will be rendered by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Schedule Card -->
    <div class="col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 p-4 pb-0">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold text-info">
                        <i class="fas fa-hourglass-half me-2"></i>Upcoming Schedule
                    </h5>
                    <span id="upcoming-count-badge" class="badge bg-info-subtle text-info rounded-pill px-3 py-2"></span>
                </div>
            </div>
            <div class="card-body p-4 pt-2">
                <div id="upcoming-schedule-list">
                    <!-- Content will be rendered by JavaScript -->
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Attendance Chart -->
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 p-4 pb-0">
                <h5 class="card-title mb-0 fw-bold">
                    <i class="fas fa-chart-bar text-primary me-2"></i>Attendance by Course
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="chart-container position-relative w-100">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Attendance Card -->
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 p-4 pb-0">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-bold">
                        <i class="fas fa-history text-secondary me-2"></i>Recent Attendance
                    </h5>
                    <a href="<?= base_url('student/attendance/history') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        <i class="fas fa-external-link-alt me-1"></i>View All
                    </a>
                </div>
            </div>
            <div class="card-body p-4 pt-2">
                <div class="recent-attendance">
                    <?php if (empty($recent_attendance)): ?>
                        <div class="empty-state text-center py-5">
                            <i class="fas fa-clipboard-list text-muted mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                            <p class="text-muted mb-0">No recent attendance records found.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_attendance as $record): ?>
                            <div class="recent-attendance-item d-flex align-items-center p-3 rounded-3 mb-3 bg-light bg-opacity-50 border border-light">
                                <div class="attendance-icon flex-shrink-0 me-3">
                                    <?php
                                    $icon_class = '';
                                    $bg_class = '';
                                    switch ($record->attendance_method) {
                                        case 'qr_code':
                                            $icon_class = 'fa-qrcode';
                                            $bg_class = 'bg-success';
                                            break;
                                        case 'random_code':
                                            $icon_class = 'fa-keyboard';
                                            $bg_class = 'bg-info';
                                            break;
                                        default:
                                            $icon_class = 'fa-check';
                                            $bg_class = 'bg-primary';
                                            break;
                                    }
                                    ?>
                                    <div class="rounded-circle <?= $bg_class ?> bg-gradient d-flex align-items-center justify-content-center text-white" style="width: 45px; height: 45px;">
                                        <i class="fas <?= $icon_class ?>"></i>
                                    </div>
                                </div>
                                <div class="attendance-info flex-fill">
                                    <h6 class="attendance-title fw-bold mb-1"><?= htmlspecialchars($record->course_name) ?></h6>
                                    <p class="attendance-details mb-1 small text-muted">
                                        <i class="fas fa-calendar-day me-1"></i>
                                        <?= date('d M Y', strtotime($record->attendance_time)) ?> (<?= htmlspecialchars(ucfirst($record->day_of_week)) ?>)
                                    </p>
                                    <p class="attendance-time mb-0 small text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?= date('H:i', strtotime($record->start_time)) ?> - <?= date('H:i', strtotime($record->end_time)) ?>
                                    </p>
                                </div>
                                <div class="attendance-time flex-shrink-0">
                                    <span class="badge bg-white text-dark border px-2 py-1 rounded-pill">
                                        <?= date('H:i', strtotime($record->attendance_time)) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- DATA SCHEDULE UNTUK JAVASCRIPT -->
<div id="schedule-data-provider" class="d-none">
    <?php
    // Menggabungkan sesi aktif dan yang akan datang untuk diolah oleh JavaScript
    $all_schedules = array_merge($active_sessions, $upcoming_sessions);
    echo json_encode($all_schedules);
    ?>
</div>

<style>
    :root {
        --primary-rgb: 13, 110, 253;
        --success-rgb: 25, 135, 84;
        --info-rgb: 13, 202, 240;
        --warning-rgb: 255, 193, 7;
        --danger-rgb: 220, 53, 69;
    }

    .welcome-card {
        background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.05) 0%, rgba(var(--info-rgb), 0.05) 100%);
        border-radius: 1rem !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .welcome-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
    }

    .card {
        border-radius: 1rem !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        backdrop-filter: blur(10px);
    }

    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
    }

    .stats-card {
        position: relative;
        overflow: hidden;
    }

    .stats-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: linear-gradient(45deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
        border-radius: 50%;
        transform: translate(30px, -30px);
        pointer-events: none;
    }

    .stats-icon {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .schedule-card {
        border: none !important;
        border-radius: 0.75rem !important;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
    }

    .schedule-card.preparing {
        background: linear-gradient(135deg, rgba(var(--warning-rgb), 0.1) 0%, rgba(var(--warning-rgb), 0.05) 100%);
        border-left: 4px solid var(--bs-warning) !important;
        box-shadow: 0 4px 15px rgba(var(--warning-rgb), 0.2);
    }

    .schedule-card.active {
        background: linear-gradient(135deg, rgba(var(--success-rgb), 0.1) 0%, rgba(var(--success-rgb), 0.05) 100%);
        border-left: 4px solid var(--bs-success) !important;
        box-shadow: 0 4px 15px rgba(var(--success-rgb), 0.2);
    }

    .schedule-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .schedule-card-details p {
        font-size: 0.875rem;
        color: #6c757d;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
    }

    .schedule-card-details i {
        width: 20px;
        text-align: center;
        margin-right: 0.75rem;
        color: var(--bs-primary);
        opacity: 0.7;
    }

    .timer {
        font-weight: 600;
        font-size: 0.95rem;
        color: var(--bs-primary);
    }

    .status-badge {
        font-size: 0.75rem;
        padding: 0.4em 0.8em;
        font-weight: 600;
        letter-spacing: 0.5px;
    }

    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 200px;
        color: #6c757d;
        text-align: center;
    }

    .recent-attendance-item {
        transition: all 0.3s ease;
    }

    .recent-attendance-item:hover {
        transform: translateX(5px);
        background-color: rgba(var(--primary-rgb), 0.05) !important;
    }


    #attendanceChart {
        max-height: 100%;
        width: 100% !important;
    }

    .pulse {
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% {
            opacity: 1;
        }

        50% {
            opacity: 0.3;
        }

        100% {
            opacity: 1;
        }
    }

    .progress-bar {
        transition: width 0.6s ease;
    }

    .badge {
        font-weight: 500;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .stats-card .card-body {
            padding: 1rem !important;
        }

        .schedule-card {
            padding: 1rem;
        }

        .recent-attendance-item {
            padding: 0.75rem !important;
        }
    }

    /* Custom scrollbar */
    .card-body::-webkit-scrollbar {
        width: 6px;
    }

    .card-body::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .card-body::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 10px;
    }

    .card-body::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }
</style>

<!-- Footer Scripts -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    $(document).ready(function() {
        // --- STATE MANAGEMENT ---
        let activeSchedules = [];
        let upcomingSchedules = [];
        const PREPARING_THRESHOLD_SECONDS = 3 * 60; // 3 minutes
        const baseUrl = '<?= base_url() ?>';

        // --- HELPER FUNCTIONS ---
        function parseTime(timeString) {
            const today = new Date();
            const [hours, minutes, seconds] = timeString.split(':');
            today.setHours(hours, minutes, seconds || 0, 0);
            return today;
        }

        function formatTime(timeString) {
            const [hours, minutes] = timeString.split(':');
            return `${hours}:${minutes}`;
        }

        function formatTimeRemaining(totalSeconds) {
            if (isNaN(totalSeconds) || totalSeconds < 0) return "00:00";

            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = Math.floor(totalSeconds % 60);

            const paddedMinutes = String(minutes).padStart(2, '0');
            const paddedSeconds = String(seconds).padStart(2, '0');

            if (hours > 0) {
                return `${String(hours).padStart(2, '0')}:${paddedMinutes}:${paddedSeconds}`;
            }
            return `${paddedMinutes}:${paddedSeconds}`;
        }

        // --- RENDERING FUNCTIONS ---
        function createScheduleCardHTML(schedule, type) {
            const roomName = schedule.room_name || 'N/A';
            const roomNumber = schedule.room_number ? `(No. ${schedule.room_number})` : '';
            const roomInfo = `${roomName} ${roomNumber}`.trim();

            const actionButton = type === 'active' ? `
            <a href="${baseUrl}student/attendance/session/${schedule.id}" class="btn btn-success rounded-pill px-4 shadow-sm">
                <i class="fas fa-sign-in-alt me-2"></i> Take Attendance
            </a>` : '';

            return `
            <div class="schedule-card" id="schedule-${schedule.id}">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h6 class="mb-1 fw-bold text-dark">${schedule.course_name}</h6>
                        <span class="badge bg-secondary-subtle text-secondary">${schedule.course_code}</span>
                    </div>
                    <span class="badge rounded-pill status-badge" id="status-badge-${schedule.id}"></span>
                </div>
                
                <div class="schedule-card-details row g-3 mb-3">
                    <div class="col-md-6">
                        <p class="mb-2"><i class="fas fa-user-tie"></i> ${schedule.teacher_name}</p>
                        <p class="mb-2"><i class="fas fa-university"></i> ${schedule.academic_year} / Sem ${schedule.semester}</p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-2"><i class="fas fa-map-marker-alt"></i> ${roomInfo}</p>
                        <p class="mb-2"><i class="fas fa-clock"></i> ${formatTime(schedule.start_time)} - ${formatTime(schedule.end_time)}</p>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <div class="timer fw-bold" id="timer-${schedule.id}"></div>
                    ${actionButton}
                </div>
            </div>`;
        }

        function renderSchedules() {
            const $activeList = $('#active-schedule-list');
            const $upcomingList = $('#upcoming-schedule-list');
            const $upcomingBadge = $('#upcoming-count-badge');

            // Render Active Schedules
            if (activeSchedules.length === 0) {
                $activeList.html(`
                <div class="empty-state py-5">
                    <i class="fas fa-clipboard-list text-muted mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mb-1 fw-bold">No active schedule at the moment.</p>
                    <p class="small text-muted">Check back later for active schedules.</p>
                </div>`);
            } else {
                $activeList.html(activeSchedules.map(s => createScheduleCardHTML(s, 'active')).join(''));
            }

            // Render Upcoming Schedules
            if (upcomingSchedules.length === 0) {
                $upcomingList.html(`
                <div class="empty-state py-5">
                    <i class="fas fa-calendar-alt text-muted mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mb-1 fw-bold">No upcoming schedules found for today.</p>
                    <p class="small text-muted">Enjoy your free time!</p>
                </div>`);
            } else {
                $upcomingList.html(upcomingSchedules.map(s => createScheduleCardHTML(s, 'upcoming')).join(''));
            }

            $upcomingBadge.text(`${upcomingSchedules.length} upcoming`);
        }

        // --- CORE LOGIC ---
        function checkSchedulesState() {
            const now = new Date();
            let needsReRender = false;

            // Check if any upcoming schedules should become active
            const newlyActive = upcomingSchedules.filter(s => now >= parseTime(s.start_time));
            if (newlyActive.length > 0) {
                activeSchedules.push(...newlyActive);
                upcomingSchedules = upcomingSchedules.filter(s => !newlyActive.some(na => na.id === s.id));
                activeSchedules.sort((a, b) => parseTime(a.start_time) - parseTime(b.start_time));
                needsReRender = true;
            }

            // Check if any active schedules have ended
            const stillActive = activeSchedules.filter(s => now < parseTime(s.end_time));
            if (stillActive.length !== activeSchedules.length) {
                activeSchedules = stillActive;
                needsReRender = true;
            }

            if (needsReRender) {
                renderSchedules();
            }

            updateTimersAndStatus(now);
        }

        function updateTimersAndStatus(now) {
            // Update upcoming schedules
            upcomingSchedules.forEach(s => {
                const $card = $(`#schedule-${s.id}`);
                if ($card.length === 0) return;

                const timeDiffSeconds = (parseTime(s.start_time) - now) / 1000;
                const $timer = $card.find('.timer');
                const $status = $card.find('.status-badge');

                $timer.text(`Starts in ${formatTimeRemaining(timeDiffSeconds)}`);

                if (timeDiffSeconds <= PREPARING_THRESHOLD_SECONDS && timeDiffSeconds > 0) {
                    $card.addClass('preparing');
                    $status.text('Preparing').removeClass().addClass('badge rounded-pill status-badge bg-warning text-dark');
                } else {
                    $card.removeClass('preparing');
                    $status.text('Upcoming').removeClass().addClass('badge rounded-pill status-badge bg-info-subtle text-info');
                }
            });

            // Update active schedules
            activeSchedules.forEach(s => {
                const $card = $(`#schedule-${s.id}`);
                if ($card.length === 0) return;

                $card.addClass('active');
                const timeDiffSeconds = (parseTime(s.end_time) - now) / 1000;
                const $timer = $card.find('.timer');
                const $status = $card.find('.status-badge');

                $timer.text(`Ends in ${formatTimeRemaining(timeDiffSeconds)}`);
                $status.text('Active').removeClass().addClass('badge rounded-pill status-badge bg-success text-white');
            });
        }

        // --- INITIALIZATION ---
        function initialize() {
            const $dataProvider = $('#schedule-data-provider');
            if ($dataProvider.length === 0) {
                console.error("Schedule data provider not found!");
                return;
            }

            try {
                const allSchedules = JSON.parse($dataProvider.text());
                const now = new Date();

                allSchedules.forEach(schedule => {
                    const startTime = parseTime(schedule.start_time);
                    const endTime = parseTime(schedule.end_time);

                    if (now >= startTime && now < endTime) {
                        activeSchedules.push(schedule);
                    } else if (now < startTime) {
                        upcomingSchedules.push(schedule);
                    }
                });

                activeSchedules.sort((a, b) => parseTime(a.start_time) - parseTime(b.start_time));
                upcomingSchedules.sort((a, b) => parseTime(a.start_time) - parseTime(b.start_time));

                renderSchedules();

                // Update every second
                setInterval(checkSchedulesState, 1000);

            } catch (error) {
                console.error("Failed to parse schedule data or initialize dashboard:", error);
            }
        }

        // Initialize dashboard
        initialize();

        // --- CHART.JS INITIALIZATION ---
        try {
            const chartData = <?= json_encode($attendance_chart_data) ?>;
            const ctx = document.getElementById("attendanceChart");

            if (ctx && Array.isArray(chartData) && chartData.length > 0) {
                new Chart(ctx, {
                    type: "bar",
                    data: {
                        labels: chartData.map(item => item.course || 'Unknown'),
                        datasets: [{
                                label: "Attended",
                                data: chartData.map(item => parseInt(item.attended) || 0),
                                backgroundColor: "rgba(25, 135, 84, 0.8)",
                                borderColor: "rgba(25, 135, 84, 1)",
                                borderWidth: 2,
                                borderRadius: 8,
                                borderSkipped: false,
                            },
                            {
                                label: "Total Sessions",
                                data: chartData.map(item => parseInt(item.total) || 0),
                                backgroundColor: "rgba(220, 223, 227, 0.6)",
                                borderColor: "rgba(220, 223, 227, 1)",
                                borderWidth: 2,
                                borderRadius: 8,
                                borderSkipped: false,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false, // PENTING: Set ke false
                        layout: {
                            padding: {
                                top: 10,
                                bottom: 10,
                                left: 10,
                                right: 10
                            }
                        },
                        interaction: {
                            intersect: false,
                            mode: 'index'
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true,
                                    font: {
                                        size: 12,
                                        weight: '500'
                                    }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleColor: '#fff',
                                bodyColor: '#fff',
                                borderColor: 'rgba(255, 255, 255, 0.1)',
                                borderWidth: 1,
                                cornerRadius: 8,
                                displayColors: true,
                                callbacks: {
                                    afterLabel: function(context) {
                                        const dataIndex = context.dataIndex;
                                        const attended = chartData[dataIndex].attended || 0;
                                        const total = chartData[dataIndex].total || 0;
                                        const percentage = total > 0 ? ((attended / total) * 100).toFixed(1) : 0;
                                        return `Attendance Rate: ${percentage}%`;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0,
                                    color: '#6c757d',
                                    font: {
                                        size: 11
                                    }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.05)',
                                    drawBorder: false
                                }
                            },
                            x: {
                                ticks: {
                                    maxRotation: 45,
                                    minRotation: 0,
                                    color: '#6c757d',
                                    font: {
                                        size: 11
                                    }
                                },
                                grid: {
                                    display: false
                                }
                            }
                        },
                        elements: {
                            bar: {
                                borderWidth: 2,
                            }
                        }
                    }
                });
            } else if (ctx) {
                // Show empty state for chart
                const ctx2d = ctx.getContext('2d');
                ctx.width = ctx.offsetWidth;
                ctx.height = ctx.offsetHeight;

                ctx2d.fillStyle = "#e9ecef";
                ctx2d.fillRect(0, 0, ctx.width, ctx.height);

                ctx2d.fillStyle = "#6c757d";
                ctx2d.font = "16px system-ui, -apple-system, sans-serif";
                ctx2d.textAlign = "center";
                ctx2d.textBaseline = "middle";
                ctx2d.fillText("No attendance data available", ctx.width / 2, ctx.height / 2 - 10);
                ctx2d.fillText("Start attending classes to see your progress", ctx.width / 2, ctx.height / 2 + 15);
            }
        } catch (e) {
            console.error("Could not initialize chart:", e);
        }

        // --- SMOOTH ANIMATIONS ---
        // Add entrance animations
        $('.card').each(function(index) {
            $(this).css({
                'opacity': '0',
                'transform': 'translateY(30px)'
            });

            setTimeout(() => {
                $(this).css({
                    'transition': 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)',
                    'opacity': '1',
                    'transform': 'translateY(0)'
                });
            }, index * 100);
        });

        // Add hover effects for interactive elements
        $('.btn').hover(
            function() {
                $(this).css('transform', 'translateY(-2px)');
            },
            function() {
                $(this).css('transform', 'translateY(0)');
            }
        );

        // Progress bar animations
        $('.progress-bar').each(function() {
            const $this = $(this);
            const width = $this.css('width');
            $this.css('width', '0%');

            setTimeout(() => {
                $this.css({
                    'transition': 'width 1.5s cubic-bezier(0.4, 0, 0.2, 1)',
                    'width': width
                });
            }, 500);
        });

        // Refresh stats animation on hover
        $('.stats-card').hover(
            function() {
                $(this).find('.progress-bar').addClass('animate__animated animate__pulse');
            },
            function() {
                $(this).find('.progress-bar').removeClass('animate__animated animate__pulse');
            }
        );
    });
</script>