document.addEventListener('DOMContentLoaded', function () {
    const setUserInteraction = () => {
        document.documentElement.setAttribute('data-user-interacted', 'true');
        document.removeEventListener('click', setUserInteraction);
        document.removeEventListener('keydown', setUserInteraction);
    };

    document.addEventListener('click', setUserInteraction);
    document.addEventListener('keydown', setUserInteraction);
    // Configuration
    const config = {
        apiEndpoints: {
            checkSchedule: BASE_URL + 'api/api_attendance/check_teacher_schedule',
            activateSchedule: BASE_URL + 'api/api_attendance/activate_schedule',
            getWeeklySchedule: BASE_URL + 'api/api_attendance/get_weekly_schedule'
        },
        refreshInterval: 30000, // Refresh every 30 seconds
        countdownInterval: 1000, // Update countdown every second
        waitingThreshold: 60, // Show waiting state 60 seconds before schedule start
        debug: true
    };

    // State
    const state = {
        teacher: {
            id: null,
            name: 'Teacher',
            nig: '',
            specialization: ''
        },
        activeSchedule: null,    // Current active schedule
        nextSchedule: null,      // Next upcoming schedule
        schedules: [],           // All schedules for today
        weeklySchedules: {},     // Weekly schedules by day
        currentDay: '',
        currentTime: new Date(),
        lastRefresh: null,
        pageJustLoaded: true,
        timers: {
            refresh: null,
            countdown: null,
            clock: null
        }
    };

    // Elements
    const elements = {
        currentTime: document.getElementById('current-time'),
        teacherName: document.getElementById('teacher-name'),
        teacherNig: document.getElementById('teacher-nig'),
        teacherSpecialization: document.getElementById('teacher-specialization'),
        qrButtonContainer: document.getElementById('qr-button-container'),
        activeScheduleContainer: document.getElementById('active-schedule-container'),
        activeScheduleContent: document.getElementById('active-schedule-content'),
        waitingForSchedule: document.getElementById('waiting-for-schedule'),
        noSchedule: document.getElementById('no-schedule'),
        loadingState: document.getElementById('loadingState'),
        scheduleTabs: document.getElementById('scheduleTabs'),
        scheduleTabContent: document.getElementById('scheduleTabContent'),
        statTotalCourses: document.getElementById('stat-total-courses'),
        statActiveSchedules: document.getElementById('stat-active-schedules'),
        statTotalAttendances: document.getElementById('stat-total-attendances')
    };

    initDashboard();

    /**
     * Initialize the dashboard
     */
    function initDashboard() {
        log('Initializing dashboard...');
        // Set current day
        state.currentDay = getCurrentDay();

        // Initial data fetch
        fetchScheduleData()
            .then(() => {
                updateUI();
                return initializeWeeklyScheduleTabs();
            })
            .catch(error => {
                log('Error during initialization:', 'error', error);
                showErrorMessage('Failed to initialize dashboard. Please refresh the page.');
            })
            .finally(() => {
                // Set page loaded flag to false after initial setup
                setTimeout(() => {
                    state.pageJustLoaded = false;
                }, 2000);
            });

        // Setup timers
        setupTimers();

        // Setup WebSocket for real-time updates
        setupWebSocket();
    }

    /**
     * Setup dashboard timers
     */
    function setupTimers() {
        // Clear any existing timers
        clearTimers();

        // Regular data refresh
        state.timers.refresh = setInterval(fetchScheduleData, config.refreshInterval);

        // Countdown timer - reduce to 100ms for more accurate transitions
        state.timers.countdown = setInterval(updateCountdowns, 100); // Changed from 1000ms

        // Clock - keep at 1 second
        state.timers.clock = setInterval(updateClock, 1000);

        // Initial clock update
        updateClock();
    }

    /**
     * Clear all timers
     */
    function clearTimers() {
        Object.values(state.timers).forEach(timer => {
            if (timer) clearInterval(timer);
        });
    }

    /**
     * Fetch teacher schedule data from API
     */
    async function fetchScheduleData() {
        try {
            log('Fetching schedule data...');

            const response = await fetch(config.apiEndpoints.checkSchedule, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }

            const data = await response.json();
            handleScheduleData(data);
            state.lastRefresh = new Date();
            log('Schedule data processed successfully');
            return data;
        } catch (error) {
            log('Error fetching schedule data:', 'error', error);
            showErrorMessage('Failed to fetch schedule data. Please refresh the page.');
            return null;
        }
    }

    /**
     * Handle schedule data from API
     */
    function handleScheduleData(data) {
        if (!data || !data.success) {
            log('Invalid schedule data received', 'error', data);
            return;
        }

        log('Schedule data received:', 'log', data);

        // Update teacher info
        if (data.teacher) {
            state.teacher = {
                id: data.teacher.id,
                name: data.teacher.name,
                nig: data.teacher.nig,
                specialization: data.teacher.specialization || ''
            };

            // Set global TEACHER_ID for other scripts
            TEACHER_ID = state.teacher.id;
        }

        // Update schedules
        state.schedules = data.schedules || [];

        // Update active schedule (from active_schedules)
        if (data.active_schedules && data.active_schedules.length > 0) {
            state.activeSchedule = data.active_schedules[0];

            // Set end time for countdown calculations
            if (state.activeSchedule.end_time) {
                state.activeSchedule.endDateTime = convertToDateTime(state.activeSchedule.end_time);
            }
        } else {
            state.activeSchedule = null;
        }

        // Update next schedule
        if (data.upcoming_schedules && data.upcoming_schedules.length > 0) {
            state.nextSchedule = data.upcoming_schedules[0];

            // Set start time for countdown calculations
            if (state.nextSchedule.start_time) {
                state.nextSchedule.startDateTime = convertToDateTime(state.nextSchedule.start_time);
            }
        } else {
            state.nextSchedule = null;
        }

        // Update UI
        updateUI();
    }

    /**
     * Update UI based on current state
     */
    function updateUI() {
        // Remove loading state
        hideLoading();

        // Update schedule display
        updateScheduleDisplay();

        // Update QR button
        updateQrButtonUI();

        // Update teacher info
        updateTeacherInfo();

        // Update weekly schedule tabs for current day
        updateDayScheduleTable(state.currentDay);

        // Update stats
        updateStatsCards();
    }

    /**
     * Update schedule display based on current state
     */
    function updateScheduleDisplay() {
        // Hide all containers first
        if (elements.loadingState) elements.loadingState.style.display = 'none';
        if (elements.activeScheduleContent) elements.activeScheduleContent.style.display = 'none';
        if (elements.waitingForSchedule) elements.waitingForSchedule.style.display = 'none';
        if (elements.noSchedule) elements.noSchedule.style.display = 'none';

        // If we have an active schedule, show it
        if (state.activeSchedule) {
            if (elements.activeScheduleContent) {
                elements.activeScheduleContent.style.display = 'block';
                elements.activeScheduleContent.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1">${state.activeSchedule.course_name} (${state.activeSchedule.course_code})</h5>
                            <p class="text-muted mb-0">${new Date().toLocaleDateString()}</p>
                        </div>
                        <span class="badge bg-success px-3 py-2">Active</span>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body py-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-clock text-primary me-2"></i>
                                        <div>
                                            <small class="text-muted d-block">Time</small>
                                            <strong>${formatTime(state.activeSchedule.start_time)} - ${formatTime(state.activeSchedule.end_time)}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body py-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-hourglass-half text-primary me-2"></i>
                                        <div>
                                            <small class="text-muted d-block">Remaining Time</small>
                                            <strong id="schedule-countdown">${calculateRemainingTime(state.activeSchedule.end_time)}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body py-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                        <div>
                                            <small class="text-muted d-block">Location</small>
                                            <strong>${state.activeSchedule.room || 'Not specified'}, ${state.activeSchedule.building || ''}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                   <div class="mt-3 d-flex flex-wrap gap-2">
    <a href="${BASE_URL}teacher/attendance/generate_qr_code?schedule_id=${state.activeSchedule.id}" class="btn btn-primary">
        <i class="fas fa-qrcode me-1"></i> Generate QR Code
    </a>
    <a href="${BASE_URL}teacher/attendance/session_details/${state.activeSchedule.id}" class="btn btn-info">
        <i class="fas fa-users me-1"></i> View Attendance
    </a>
</div>

                `;
            }
        }
        // If no active schedule but we have upcoming schedule
        else if (state.nextSchedule) {
            if (elements.waitingForSchedule) {
                elements.waitingForSchedule.style.display = 'block';

                // Calculate time until next schedule
                const secondsUntilStart = calculateSecondsUntil(state.nextSchedule.start_time);
                const timeUntilStart = formatCountdown(secondsUntilStart * 1000);

                // Different display based on how soon the class will start
                let statusText, statusIcon, statusColor, showStartButton, animateIcon;

                if (secondsUntilStart <= config.waitingThreshold) {
                    // Within waiting threshold (60 seconds), show Starting Soon
                    statusText = 'Class Starting Soon';
                    statusIcon = 'clock';
                    statusColor = 'warning';
                    showStartButton = true;
                    animateIcon = true; // Add animation for the clock
                } else if (secondsUntilStart <= 300) {
                    // Within 5 minutes, show Approaching
                    statusText = 'Class Approaching';
                    statusIcon = 'clock';
                    statusColor = 'info';
                    showStartButton = false;
                    animateIcon = false;
                } else {
                    // Over 5 minutes away, show Upcoming
                    statusText = 'Upcoming Class';
                    statusIcon = 'calendar-day';
                    statusColor = 'primary';
                    showStartButton = false;
                    animateIcon = false;
                }

                elements.waitingForSchedule.innerHTML = `
                    <div class="text-center">
                        <div class="waiting-icon mb-3">
                            <i class="fas fa-${statusIcon} fa-3x text-${statusColor} ${animateIcon ? 'waiting-icon' : ''}"></i>
                        </div>
                        <h5>${statusText}</h5>
                        <p>Your next class will begin at <strong>${formatTime(state.nextSchedule.start_time)}</strong></p>
                        <div class="mb-3">
                            <span class="badge bg-${statusColor} p-2">
                                <i class="fas fa-hourglass-start me-1"></i> 
                                ${secondsUntilStart <= 300 ? 'Starting in' : 'In'} <span id="next-class-countdown">${timeUntilStart}</span>
                            </span>
                        </div>
                        <p class="text-muted mb-3">${state.nextSchedule.course_name} (${state.nextSchedule.course_code})</p>
                        ${showStartButton ? `
                            <a href="javascript:void(0);" class="btn btn-success start-early-btn" data-schedule-id="${state.nextSchedule.id}">
                                <i class="fas fa-play-circle me-1"></i> Start Class Now
                            </a>
                        ` : ''}
                    </div>
                `;

                // Add event listener for start early button
                if (showStartButton) {
                    const startEarlyBtn = elements.waitingForSchedule.querySelector('.start-early-btn');
                    if (startEarlyBtn) {
                        startEarlyBtn.addEventListener('click', function () {
                            const scheduleId = this.getAttribute('data-schedule-id');
                            if (scheduleId) {
                                activateSchedule(scheduleId);
                            }
                        });
                    }
                }
            }
        }
        // No active or upcoming schedule
        else {
            // Show no schedule message
            if (elements.noSchedule) {
                elements.noSchedule.style.display = 'block';

                // Check if all schedules for today are completed
                const hasCompletedSchedules = state.schedules.length > 0 &&
                    state.activeSchedule === null &&
                    state.nextSchedule === null;

                elements.noSchedule.innerHTML = `
                    <i class="fas fa-${hasCompletedSchedules ? 'check-circle text-success' : 'calendar-times text-muted'} fa-3x mb-3"></i>
                    <h5>${hasCompletedSchedules ? 'All Classes Completed' : 'No Classes Scheduled'}</h5>
                    <p class="text-muted">${hasCompletedSchedules ?
                        'You have completed all your classes for today.' :
                        'You don\'t have any scheduled classes at this time.'}</p>
                    <a href="${BASE_URL}teacher/schedules" class="btn btn-primary">
                        <i class="fas fa-calendar-alt me-1"></i> View All Schedules
                    </a>
                `;
            }
        }
    }

    /**
     * Update QR button in the welcome card
     */
    function updateQrButtonUI() {
        if (!elements.qrButtonContainer) return;

        if (state.activeSchedule) {
            elements.qrButtonContainer.innerHTML = `
                <a href="${BASE_URL}teacher/attendance/generate_qr_code?schedule_id=${state.activeSchedule.id}" class="btn btn-primary me-2">
                    <i class="fas fa-qrcode me-1"></i> Generate QR Code
                </a>
            `;
        } else {
            elements.qrButtonContainer.innerHTML = '';
        }
    }

    /**
     * Activate a schedule through API
     */
    async function activateSchedule(scheduleId) {
        try {
            log('Activating schedule: ' + scheduleId);

            const response = await fetch(config.apiEndpoints.activateSchedule, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'schedule_id=' + scheduleId
            });

            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }

            const data = await response.json();

            if (data.success) {
                // Refresh data after successful activation
                await fetchScheduleData();
                showNotification('Schedule activated successfully', 'success');
            } else {
                throw new Error(data.message || 'Failed to activate schedule');
            }

            return data;
        } catch (error) {
            log('Error activating schedule:', 'error', error);
            showErrorMessage('Failed to activate schedule: ' + error.message);
            return null;
        }
    }

    /**
     * Update teacher information in welcome card
     */
    function updateTeacherInfo() {
        if (elements.teacherName) {
            elements.teacherName.textContent = state.teacher.name || 'Teacher';
        }

        if (elements.teacherNig) {
            elements.teacherNig.textContent = state.teacher.nig || 'Teacher';
        }

        if (elements.teacherSpecialization) {
            elements.teacherSpecialization.textContent = state.teacher.specialization || '';
        }
    }

    /**
     * Update clock and countdowns
     */
    function updateClock() {
        state.currentTime = new Date();

        // Update current time display
        if (elements.currentTime) {
            elements.currentTime.textContent = formatTime(state.currentTime, true);
        }

        // Update countdowns
        updateCountdowns();

        // Check if we need to refresh data (when reaching certain time thresholds)
        checkTimeThresholds();
    }

    /**
     * Check if we need to refresh data based on time thresholds
     */
    function checkTimeThresholds() {
        // Don't check if we've recently refreshed (reduce this value)
        if (state.lastRefresh && (new Date() - state.lastRefresh) < 1000) { // Change from 5000 to 1000ms
            return;
        }

        const now = new Date();

        // If we have a next schedule, check if we're approaching key thresholds
        if (state.nextSchedule) {
            const secondsUntilStart = calculateSecondsUntil(state.nextSchedule.start_time);

            // Add more frequent checks as we approach schedule time
            // Add a check exactly at time transition
            if (secondsUntilStart === 0 || secondsUntilStart === 1 || secondsUntilStart === 2) {
                log(`Near schedule transition (${secondsUntilStart}s until start), refreshing data...`);
                fetchScheduleData();
            }
            // Keep the other threshold checks too
            else if (secondsUntilStart === 300 || secondsUntilStart === 60) {
                log(`Threshold reached (${secondsUntilStart}s until start), refreshing data...`);
                fetchScheduleData();
            }
        }

        // Also improve the active schedule ending detection
        if (state.activeSchedule) {
            const secondsUntilEnd = Math.floor((state.activeSchedule.endDateTime - new Date()) / 1000);

            // Check more aggressively near the end time
            if (secondsUntilEnd <= 2) {
                log('Active schedule ending soon or just ended, refreshing data...');
                fetchScheduleData();
            }
        }
    }

    // Also consider updating the frequency of the countdown check:
    /**
     * Update countdowns for active schedule and next schedule
     */
    function updateCountdowns() {
        // Active schedule countdown
        const scheduleCountdown = document.getElementById('schedule-countdown');
        if (scheduleCountdown && state.activeSchedule) {
            scheduleCountdown.textContent = calculateRemainingTime(state.activeSchedule.end_time);
        }

        // Next class countdown
        const nextClassCountdown = document.getElementById('next-class-countdown');
        if (nextClassCountdown && state.nextSchedule) {
            const secondsUntilStart = calculateSecondsUntil(state.nextSchedule.start_time);
            nextClassCountdown.textContent = formatCountdown(secondsUntilStart * 1000);

            // If the time threshold changes, update the UI
            if (secondsUntilStart === 60) {
                log('Countdown reached 60 seconds, updating UI', 'warn');
                updateScheduleDisplay();
            }
        }
    }

    /**
     * Calculate seconds until a time
     */
    function calculateSecondsUntil(timeStr) {
        try {
            const now = new Date();
            const targetTime = convertToDateTime(timeStr);

            // Calculate difference in seconds
            const diff = Math.floor((targetTime - now) / 1000);

            // If already passed, return 0
            return Math.max(0, diff);
        } catch (e) {
            log('Error calculating seconds until:', 'error', e);
            return 0;
        }
    }

    /**
     * Format time to readable string
     * @param {string|Date} time - Time to format
     * @param {boolean} includeSeconds - Include seconds in formatted time
     * @returns {string} Formatted time
     */
    function formatTime(time, includeSeconds = false) {
        if (!time) return '--:--';

        let hours, minutes, seconds;

        if (time instanceof Date) {
            hours = time.getHours();
            minutes = time.getMinutes();
            seconds = time.getSeconds();
        } else if (typeof time === 'string') {
            const parts = time.split(':');
            hours = parseInt(parts[0], 10);
            minutes = parseInt(parts[1], 10);
            seconds = parts.length > 2 ? parseInt(parts[2], 10) : 0;
        } else {
            return String(time);
        }

        const paddedHours = String(hours).padStart(2, '0');
        const paddedMinutes = String(minutes).padStart(2, '0');

        if (includeSeconds) {
            const paddedSeconds = String(seconds).padStart(2, '0');
            return `${paddedHours}:${paddedMinutes}:${paddedSeconds}`;
        }

        return `${paddedHours}:${paddedMinutes}`;
    }

    /**
     * Calculate remaining time for active schedule
     * @param {string} endTimeStr - End time string (HH:MM:SS)
     * @returns {string} Formatted remaining time
     */
    function calculateRemainingTime(endTimeStr) {
        try {
            const now = new Date();
            const endTime = convertToDateTime(endTimeStr);

            // Calculate difference in milliseconds
            const diff = endTime - now;

            // If already ended, return 00:00:00
            if (diff <= 0) {
                return '00:00:00';
            }

            return formatCountdown(diff);
        } catch (e) {
            log('Error calculating remaining time:', 'error', e);
            return '00:00:00';
        }
    }

    /**
     * Format countdown from milliseconds
     * @param {number} milliseconds - Time in milliseconds
     * @returns {string} Formatted countdown (HH:MM:SS)
     */
    function formatCountdown(milliseconds) {
        if (milliseconds <= 0) {
            return '00:00:00';
        }

        const totalSeconds = Math.floor(milliseconds / 1000);
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
    }

    /**
     * Convert time string to Date object
     * @param {string} timeStr - Time string (HH:MM:SS)
     * @returns {Date} Date object
     */
    function convertToDateTime(timeStr) {
        if (!timeStr) return new Date();

        try {
            const now = new Date();
            const [hours, minutes, seconds = '0'] = timeStr.split(':');

            now.setHours(parseInt(hours, 10));
            now.setMinutes(parseInt(minutes, 10));
            now.setSeconds(parseInt(seconds, 10));
            now.setMilliseconds(0); // Reset milliseconds for exact comparison

            return now;
        } catch (e) {
            log('Error converting to date time:', 'error', e);
            return new Date();
        }
    }

    /**
     * Get current day of week
     * @returns {string} Day of week in lowercase
     */
    function getCurrentDay() {
        const days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        const dayIndex = new Date().getDay();
        return days[dayIndex];
    }

    /**
     * Capitalize first letter of string
     * @param {string} string - String to capitalize
     * @returns {string} Capitalized string
     */
    function capitalizeFirstLetter(string) {
        if (!string) return '';
        return string.charAt(0).toUpperCase() + string.slice(1);
    }

    /**
     * Hide loading state
     */
    function hideLoading() {
        if (elements.loadingState) {
            elements.loadingState.style.display = 'none';
        }
    }

    /**
     * Show error message
     */
    function showErrorMessage(message) {
        // Create alert element
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-danger alert-dismissible fade show';
        alertDiv.innerHTML = `
            <i class="fas fa-exclamation-triangle me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;

        // Add to container
        if (elements.activeScheduleContainer) {
            elements.activeScheduleContainer.insertBefore(alertDiv, elements.activeScheduleContainer.firstChild);
        }

        // Auto-dismiss after 10 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.parentNode.removeChild(alertDiv);
            }
        }, 10000);
    }

    /**
     * Show notification
     */
    function showNotification(message, type = 'success') {
        // Check if SweetAlert2 is available
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: message,
                icon: type,
                toast: true,
                position: 'top-right',
                showConfirmButton: false,
                timer: 5000, // 5 seconds display time
                timerProgressBar: true,
                showClass: {
                    popup: 'animate__animated animate__fadeInRight'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutRight'
                },
                didOpen: (toast) => {
                    // Play notification sound
                    playNotificationSound();

                    // Pause timer on mouse enter
                    toast.addEventListener('mouseenter', Swal.stopTimer);

                    // Resume timer on mouse leave
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });
        } else {
            // Create notification element
            const notificationDiv = document.createElement('div');
            notificationDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed animate__animated animate__fadeInRight`;
            notificationDiv.style.top = '20px';
            notificationDiv.style.right = '20px';
            notificationDiv.style.zIndex = '9999';

            // Add timer bar
            const timerBar = document.createElement('div');
            timerBar.className = 'timer-bar';
            timerBar.style.width = '100%';
            timerBar.style.height = '3px';
            timerBar.style.backgroundColor = type === 'success' ? '#28a745' :
                type === 'danger' ? '#dc3545' :
                    type === 'warning' ? '#ffc107' : '#17a2b8';
            timerBar.style.position = 'absolute';
            timerBar.style.bottom = '0';
            timerBar.style.left = '0';
            timerBar.style.transition = 'width 5000ms linear';

            notificationDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;

            notificationDiv.appendChild(timerBar);

            // Add to body
            document.body.appendChild(notificationDiv);

            // Play notification sound
            playNotificationSound();

            // Start animation for timer bar
            setTimeout(() => {
                timerBar.style.width = '0%';
            }, 100);

            // Pause timer on mouse enter
            let timeoutId;
            notificationDiv.addEventListener('mouseenter', () => {
                timerBar.style.transition = 'none';
                clearTimeout(timeoutId);
            });

            // Resume timer on mouse leave
            notificationDiv.addEventListener('mouseleave', () => {
                const remainingWidth = parseInt(timerBar.style.width);
                const remainingTime = (remainingWidth / 100) * 5000;

                timerBar.style.transition = `width ${remainingTime}ms linear`;
                timerBar.style.width = '0%';

                timeoutId = setTimeout(() => {
                    if (notificationDiv.parentNode) {
                        notificationDiv.classList.remove('animate__fadeInRight');
                        notificationDiv.classList.add('animate__fadeOutRight');

                        setTimeout(() => {
                            if (notificationDiv.parentNode) {
                                notificationDiv.parentNode.removeChild(notificationDiv);
                            }
                        }, 500);
                    }
                }, remainingTime);
            });

            // Auto-dismiss after 5 seconds
            timeoutId = setTimeout(() => {
                if (notificationDiv.parentNode) {
                    notificationDiv.classList.remove('animate__fadeInRight');
                    notificationDiv.classList.add('animate__fadeOutRight');

                    setTimeout(() => {
                        if (notificationDiv.parentNode) {
                            notificationDiv.parentNode.removeChild(notificationDiv);
                        }
                    }, 500);
                }
            }, 5000);
        }
    }

    /**
     * Show notification for activated schedule
     */
    function showScheduleActivatedNotification(schedule) {
        if (state.pageJustLoaded) return;

        const courseName = schedule.course_name || "your course";
        const qrUrl = `${BASE_URL}teacher/attendance/generate_qr_code?schedule_id=${schedule.id}`;

        // Main container
        const notification = document.createElement('div');
        notification.className = 'custom-notification animate__animated animate__fadeInRight';
        notification.innerHTML = `
            <div class="notif-header">
                <span class="notif-icon">📢</span>
                <strong>Class Started</strong>
                <button class="notif-close" title="Close">&times;</button>
            </div>
            <div class="notif-body">
                <p>Your class for <strong>${courseName}</strong> is now active.</p>
                <p>You can now generate QR codes for attendance.</p>
            </div>
            <div class="notif-footer">
                <a href="${qrUrl}" class="notif-btn notif-primary">Generate QR Code</a>
                <button class="notif-btn notif-secondary">Later</button>
            </div>
            <div class="notif-timer-bar"></div>
        `;

        document.body.appendChild(notification);
        playNotificationSound();

        // Timer animation
        const timerBar = notification.querySelector('.notif-timer-bar');
        setTimeout(() => {
            timerBar.style.width = '0%';
        }, 100);

        // Close logic
        const closeNotification = () => {
            notification.classList.replace('animate__fadeInRight', 'animate__fadeOutRight');
            setTimeout(() => notification.remove(), 500);
        };

        // Events
        notification.querySelector('.notif-close').onclick = closeNotification;
        notification.querySelector('.notif-secondary').onclick = closeNotification;

        let timeoutId = setTimeout(closeNotification, 10000);

        notification.addEventListener('mouseenter', () => {
            timerBar.style.transition = 'none';
            clearTimeout(timeoutId);
        });

        notification.addEventListener('mouseleave', () => {
            const width = parseFloat(getComputedStyle(timerBar).width) / parseFloat(getComputedStyle(notification).width) * 100;
            const remainingTime = (width / 100) * 10000;
            timerBar.style.transition = `width ${remainingTime}ms linear`;
            timerBar.style.width = '0%';
            timeoutId = setTimeout(closeNotification, remainingTime);
        });
    }


    /**
     * Setup WebSocket for real-time updates
     */
    function setupWebSocket() {
        // Check if SocketManager is available (external dependency)
        if (typeof window.socketManager !== 'undefined') {
            log('Setting up SocketManager for real-time updates');

            // Set up event listeners
            window.socketManager.on('connect', () => {
                log('Socket connected');
            });

            window.socketManager.on('disconnect', () => {
                log('Socket disconnected');
            });

            window.socketManager.on('schedule-status-changed', (data) => {
                log('Schedule status changed event received:', 'log', data);

                // Refresh data
                fetchScheduleData();

                // Show notification
                showNotification('Schedule status updated', 'info');
            });

            window.socketManager.on('schedule-activated', (data) => {
                log('Schedule activated event received:', 'log', data);

                // Refresh data
                fetchScheduleData();
            });
        }

        // Check if AttendanceEventManager is available (external dependency)
        if (typeof window.attendanceEventManager !== 'undefined') {
            log('Setting up AttendanceEventManager for real-time updates');

            // Set role
            window.attendanceEventManager.setRole('teacher');

            // Join schedule room if active schedule
            if (state.activeSchedule) {
                window.attendanceEventManager.joinSchedule(state.activeSchedule.id);

                // Set schedule end time for internal timing
                if (state.activeSchedule.end_time) {
                    window.attendanceEventManager.setScheduleEndTime(state.activeSchedule.endDateTime);
                }
            }

            // Add event listeners
            window.attendanceEventManager.onScheduleStateChanged((data) => {
                log('Schedule state changed event received:', 'log', data);

                if (data.active === false) {
                    // Schedule is no longer active
                    fetchScheduleData();
                }
            });

            window.attendanceEventManager.onNewAttendance((data) => {
                log('New attendance event received:', 'log', data);

                // Play notification sound
                playNotificationSound();

                // Show notification
                showNotification(`New attendance: ${data.full_name || 'Student'}`, 'success');
            });
        }
    }

    /**
     * Play notification sound with user interaction check
     */
    function playNotificationSound() {
        try {
            // Check if we can play audio (requires user interaction)
            const canAutoPlay = document.documentElement.hasAttribute('data-user-interacted');

            // If no user interaction yet, don't try to play sound
            if (!canAutoPlay) {
                log('Cannot play notification sound - no user interaction yet', 'warn');
                return;
            }

            let audioElement = document.getElementById('notification-sound');

            // Create audio element if it doesn't exist
            if (!audioElement) {
                audioElement = document.createElement('audio');
                audioElement.id = 'notification-sound';
                audioElement.src = BASE_URL + 'assets/sounds/notification.mp3';
                audioElement.preload = 'auto';
                document.body.appendChild(audioElement);
            }

            // Reset and play
            audioElement.currentTime = 0;
            audioElement.play().catch(e => {
                log('Could not play notification sound:', 'warn', e);
            });
        } catch (e) {
            log('Error playing sound:', 'error', e);
        }
    }

    // Add user interaction tracker to document
    document.addEventListener('click', function () {
        // Mark that user has interacted with the page
        document.documentElement.setAttribute('data-user-interacted', 'true');
    });

    document.addEventListener('keydown', function () {
        // Mark that user has interacted with the page
        document.documentElement.setAttribute('data-user-interacted', 'true');
    });

    /**
     * Initialize weekly schedule tabs
     */
    function initializeWeeklyScheduleTabs() {
        // Get the days of the week
        const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        const currentDay = getCurrentDay();

        // Clear existing tabs
        if (elements.scheduleTabs) {
            elements.scheduleTabs.innerHTML = '';
        }

        // Clear existing tab content
        if (elements.scheduleTabContent) {
            elements.scheduleTabContent.innerHTML = '';
        }

        // Create tabs for each day
        days.forEach((day, index) => {
            const isCurrentDay = day === currentDay;
            const isActive = isCurrentDay; // Set current day tab as active

            // Create tab
            const tabHtml = `
                <li class="nav-item" role="presentation">
                    <button class="nav-link ${isActive ? 'active' : ''}"
                        id="${day}-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#${day}-content"
                        type="button"
                        role="tab"
                        aria-controls="${day}-content"
                        aria-selected="${isActive ? 'true' : 'false'}">
                        ${capitalizeFirstLetter(day)}
                        ${isCurrentDay ? '<span class="badge bg-success ms-2">Today</span>' : ''}
                    </button>
                </li>
            `;

            if (elements.scheduleTabs) {
                elements.scheduleTabs.innerHTML += tabHtml;
            }

            // Create tab content
            const tabContentHtml = `
                <div class="tab-pane fade ${isActive ? 'show active' : ''}" 
                    id="${day}-content" 
                    role="tabpanel" 
                    aria-labelledby="${day}-tab">
                    <div id="loading-${day}" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 mb-0">Loading ${capitalizeFirstLetter(day)} schedules...</p>
                    </div>
                    <div id="content-${day}" style="display:none;"></div>
                </div>
            `;

            if (elements.scheduleTabContent) {
                elements.scheduleTabContent.innerHTML += tabContentHtml;
            }
        });

        // Add event listeners to tabs
        days.forEach(day => {
            const tabElement = document.getElementById(`${day}-tab`);
            if (tabElement) {
                tabElement.addEventListener('click', () => {
                    updateDayScheduleTable(day);
                });
            }
        });

        // Update current day tab content
        updateDayScheduleTable(currentDay);
    }

    /**
     * Update day's schedule table
     */
    function updateDayScheduleTable(day) {
        const loadingElement = document.getElementById(`loading-${day}`);
        const contentElement = document.getElementById(`content-${day}`);

        if (!loadingElement || !contentElement) return;

        // Show loading first
        loadingElement.style.display = 'block';
        contentElement.style.display = 'none';

        // Fetch data for the specific day if clicked
        if (day !== state.currentDay) {
            // Fetch weekly schedule data for this day
            fetchWeeklyScheduleData(day)
                .then(() => {
                    // After fetching, update the table
                    updateDayScheduleTableContent(day, loadingElement, contentElement);
                })
                .catch(error => {
                    log('Error fetching weekly schedule for ' + day, 'error', error);
                    contentElement.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i> Failed to load schedule for ${capitalizeFirstLetter(day)}
                        </div>
                    `;
                    loadingElement.style.display = 'none';
                    contentElement.style.display = 'block';
                });
        } else {
            // Use existing data for current day
            updateDayScheduleTableContent(day, loadingElement, contentElement);
        }
    }

    /**
     * Fetch weekly schedule data for a specific day
     */
    async function fetchWeeklyScheduleData(day) {
        try {
            log('Fetching weekly schedule for ' + day);

            const response = await fetch(config.apiEndpoints.getWeeklySchedule, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `day=${day}`
            });

            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }

            const data = await response.json();

            if (data.success) {
                // Update weekly schedules for this day
                if (data.weekly_schedules && data.weekly_schedules[day]) {
                    state.weeklySchedules[day] = data.weekly_schedules[day];
                }
            }

            return data;
        } catch (error) {
            log('Error fetching weekly schedule:', 'error', error);
            throw error;
        }
    }

    /**
    * Update the content of a day's schedule table
    */
    function updateDayScheduleTableContent(day, loadingElement, contentElement) {
        // Get schedules for this day
        const daySchedules = getDaySchedules(day);
        const current_day = getCurrentDay(); // Get the current day

        // If no schedules for this day
        if (daySchedules.length === 0) {
            contentElement.innerHTML = `
          <div class="no-classes-message">
            <i class="fas fa-calendar-day fa-3x"></i>
            <h5>No Classes Scheduled</h5>
            <p class="text-muted">You don't have any classes scheduled for ${capitalizeFirstLetter(day)}.</p>
        </div>
        `;
        } else {
            // Check if all schedules for this day are future/upcoming
            const isFutureDay = day !== current_day;
            const allSchedulesAreUpcoming = isFutureDay || daySchedules.every(schedule => {
                const startTime = convertToDateTime(schedule.start_time);
                const now = new Date();
                return startTime > now;
            });

            // Create table for schedules - conditionally include Actions column
            let tableHTML = `
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Course</th>
                            <th>Location</th>
                            <th>Status</th>
                            ${allSchedulesAreUpcoming ? '' : '<th>Actions</th>'}
                        </tr>
                    </thead>
                    <tbody>
        `;

            // Add each schedule to table
            daySchedules.forEach(schedule => {
                // Get the current time to compare
                const now = new Date();

                // Get schedule start and end times
                const startTime = convertToDateTime(schedule.start_time);
                const endTime = convertToDateTime(schedule.end_time);

                // Determine schedule status based on time
                let status = '';
                let statusBadge = '';
                let rowClass = '';

                // Calculate time differences
                const secondsUntilStart = Math.floor((startTime - now) / 1000);
                const secondsSinceEnd = Math.floor((now - endTime) / 1000);

                // Is this the active schedule?
                const isActive = state.activeSchedule && state.activeSchedule.id === schedule.id;

                // Is this the next schedule and within waiting threshold?
                const isNext = state.nextSchedule && state.nextSchedule.id === schedule.id;
                const isWaiting = isNext && secondsUntilStart <= config.waitingThreshold;

                if (isActive) {
                    status = 'Currently Active';
                    statusBadge = '<span class="badge bg-success">Currently Active</span>';
                    rowClass = 'table-primary';
                } else if (isFutureDay) {
                    // Future day schedule should always show as "Upcoming" regardless of time
                    status = 'Upcoming';
                    statusBadge = '<span class="badge bg-primary">Upcoming</span>';
                    rowClass = '';
                } else if (isWaiting) {
                    status = 'Starting Soon';
                    statusBadge = '<span class="badge bg-warning">Starting Soon</span>';
                    rowClass = 'table-warning';
                } else if (secondsUntilStart > 0 && secondsUntilStart <= 300) { // Within 5 minutes
                    status = 'Coming Up';
                    statusBadge = '<span class="badge bg-info">Coming Up</span>';
                    rowClass = '';
                } else if (secondsUntilStart > 0) { // Future class
                    status = 'Upcoming';
                    statusBadge = '<span class="badge bg-primary">Upcoming</span>';
                    rowClass = '';
                } else if (secondsSinceEnd > 0 && day === current_day) { // Past class on current day
                    status = 'Completed';
                    statusBadge = '<span class="badge bg-secondary">Completed</span>';
                    rowClass = 'table-light';
                } else {
                    // Should be active but isn't
                    status = 'Scheduled';
                    statusBadge = '<span class="badge bg-primary">Scheduled</span>';
                    rowClass = '';
                }

                // Action buttons based on status and day (only if we're showing actions)
                let actionButtons = '';

                if (!allSchedulesAreUpcoming) {
                    if (isActive) {
                        actionButtons = `
                        <a href="${BASE_URL}teacher/attendance/generate_qr_code?schedule_id=${schedule.id}" class="btn btn-primary btn-sm me-1">
                            <i class="fas fa-qrcode"></i> QR Code
                        </a>
                        <a href="${BASE_URL}teacher/attendance/session_details/${schedule.id}" class="btn btn-info btn-sm">
                            <i class="fas fa-users"></i>
                        </a>
                    `;
                    } else if (isWaiting) {
                        actionButtons = `
                        <a href="javascript:void(0);" class="btn btn-success btn-sm start-early-btn" data-schedule-id="${schedule.id}">
                            <i class="fas fa-play-circle"></i> Start Now
                        </a>
                    `;
                    } else if (secondsUntilStart > 0 && secondsUntilStart <= 300 && day === current_day) {
                        // Only show countdown for today's "Coming Up" schedules (within 5 minutes)
                        actionButtons = `
                        <button class="btn btn-secondary btn-sm" disabled>
                            <i class="fas fa-clock"></i> ${formatCountdown(startTime - now).substr(0, 5)}
                        </button>
                    `;
                    } else if (secondsSinceEnd > 0 && day === current_day) {
                        // Only show attendance for completed schedules on the current day
                        actionButtons = `
                        <a href="${BASE_URL}teacher/attendance/session_details/${schedule.id}" class="btn btn-info btn-sm">
                            <i class="fas fa-clipboard-list"></i> ${schedule.attendance_count || '0'}
                        </a>
                    `;
                    } else {
                        // Default action as fallback - empty for consistency
                        actionButtons = ``;
                    }
                }

                // Add row to table - conditionally include Actions column
                tableHTML += `
                <tr class="${rowClass}">
                    <td>${formatTime(schedule.start_time)} - ${formatTime(schedule.end_time)}</td>
                    <td>
                        <strong>${schedule.course_name}</strong><br>
                        <small class="text-muted">${schedule.course_code}</small>
                    </td>
                    <td>${schedule.room || 'Not specified'}, ${schedule.building || ''}</td>
                    <td>${statusBadge}</td>
                    ${allSchedulesAreUpcoming ? '' : `<td>${actionButtons}</td>`}
                </tr>
            `;
            });

            // Close table
            tableHTML += `
                    </tbody>
                </table>
            </div>
        `;

            // Set content
            contentElement.innerHTML = tableHTML;

            // Add event listeners to start early buttons (only if actions are shown)
            if (!allSchedulesAreUpcoming) {
                const startEarlyButtons = contentElement.querySelectorAll('.start-early-btn');
                startEarlyButtons.forEach(button => {
                    button.addEventListener('click', function () {
                        const scheduleId = this.getAttribute('data-schedule-id');
                        if (scheduleId) {
                            activateSchedule(scheduleId);
                        }
                    });
                });
            }
        }

        // Hide loading and show content
        loadingElement.style.display = 'none';
        contentElement.style.display = 'block';
    }

    /**
     * Get schedules for a specific day
     */
    function getDaySchedules(day) {
        // First check if we have data in the weekly schedules
        if (state.weeklySchedules[day] && state.weeklySchedules[day].length > 0) {
            // Apply future-day status correction
            if (day !== state.currentDay) {
                state.weeklySchedules[day].forEach(schedule => {
                    // If this is a future day, don't mark as completed regardless of time
                    schedule.future_day = true;
                });
            }
            return state.weeklySchedules[day];
        }

        // Fall back to filtering today's schedules
        return state.schedules.filter(schedule =>
            schedule.day_of_week.toLowerCase() === day.toLowerCase()
        ).sort((a, b) => {
            // Sort by start time
            return new Date('1970/01/01 ' + a.start_time) - new Date('1970/01/01 ' + b.start_time);
        });
    }

    /**
     * Update statistics cards
     */
    function updateStatsCards() {
        // Count of assigned courses (unique courses from all schedules)
        const uniqueCourses = new Set();
        state.schedules.forEach(schedule => {
            if (schedule.course_id) {
                uniqueCourses.add(schedule.course_id);
            }
        });

        if (elements.statTotalCourses) {
            elements.statTotalCourses.textContent = uniqueCourses.size;
        }

        // Count of active schedules for today
        if (elements.statActiveSchedules) {
            elements.statActiveSchedules.textContent = state.activeSchedule ? 1 : 0;
        }

        // Total attendance records - we need to calculate this differently now
        let totalAttendance = 0;
        state.schedules.forEach(schedule => {
            // Only count completed schedules (those where current time is after end time)
            const endTime = convertToDateTime(schedule.end_time);
            if (new Date() > endTime) {
                totalAttendance += parseInt(schedule.attendance_count || 0);
            }
        });

        if (elements.statTotalAttendances) {
            elements.statTotalAttendances.textContent = totalAttendance;
        }
    }

    /**
     * Console log helper with appropriate label
     * @param {string} message - Message to log
     * @param {string} level - Log level ('log', 'warn', 'error')
     * @param {*} data - Optional data to log
     */
    function log(message, level = 'log', data) {
        if (!config.debug) return;

        const prefix = '[Dashboard]';

        switch (level) {
            case 'warn':
                data ? console.warn(prefix, message, data) : console.warn(prefix, message);
                break;
            case 'error':
                data ? console.error(prefix, message, data) : console.error(prefix, message);
                break;
            default:
                data ? console.log(prefix, message, data) : console.log(prefix, message);
        }
    }
});