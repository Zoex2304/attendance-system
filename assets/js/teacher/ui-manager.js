/**
 * UI Manager for teacher dashboard
 */
const TeacherDashboardUI = (function () {
    // Cache references
    const config = window.TeacherDashboardConfig;
    const state = window.TeacherDashboardState;
    const utils = window.TeacherDashboardUtils;
    const notification = window.TeacherDashboardNotification;

    // Element references
    let elements = {};

    // Track rendering state
    let renderInProgress = false;

    return {
        /**
         * Initialize UI elements
         */
        initElements: function () {
            elements = {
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

            return elements;
        },

        /**
         * Get UI elements object
         */
        getElements: function () {
            return elements;
        },

        /**
         * Render full application state
         * This is the main entry point for UI updates
         * @param {boolean} forceTransition - Force transition notification
         */
        renderApplicationState: function (forceTransition = false) {
            // Prevent concurrent rendering
            if (renderInProgress) {
                utils.log('Render already in progress, deferring');
                setTimeout(() => this.renderApplicationState(forceTransition), 500);
                return;
            }

            renderInProgress = true;

            try {
                // Remove loading state
                this.hideLoading();

                // Get current state
                const currentState = state.getState();

                // Determine which view to show based on state
                this.hideAllViews();

                if (currentState.activeSchedule) {
                    this.renderActiveScheduleView(currentState, forceTransition);
                } else if (currentState.nextSchedule) {
                    this.renderWaitingScheduleView(currentState, forceTransition);
                } else {
                    this.renderNoScheduleView(currentState);
                }

                // Update peripheral UI elements
                this.updateQrButtonUI();
                this.updateTeacherInfo();
                this.updateDayScheduleTable(currentState.currentDay);
                this.updateStatsCards();

                // Record UI update
                state.recordUIUpdate();
            } finally {
                // Always clear render flag when done
                renderInProgress = false;
            }
        },

        /**
         * Hide all main view containers
         */
        hideAllViews: function () {
            if (elements.loadingState) elements.loadingState.style.display = 'none';
            if (elements.activeScheduleContent) elements.activeScheduleContent.style.display = 'none';
            if (elements.waitingForSchedule) elements.waitingForSchedule.style.display = 'none';
            if (elements.noSchedule) elements.noSchedule.style.display = 'none';
        },

        /**
         * Hide loading state
         */
        hideLoading: function () {
            if (elements.loadingState) {
                elements.loadingState.style.display = 'none';
            }
        },

        /**
         * Render active schedule view
         * @param {Object} currentState - Current application state
         * @param {boolean} forceTransition - Force transition notification
         */
        renderActiveScheduleView: function (currentState, forceTransition = false) {
            const activeSchedule = currentState.activeSchedule;
            if (!activeSchedule) return;

            // Check if current active schedule has just been activated
            const isNewlyActivated = state.isNewActivation() || forceTransition;

            // Only show notification for newly activated schedules
            if (isNewlyActivated && !currentState.pageJustLoaded) {
                notification.showScheduleTransitionNotification(activeSchedule);
            }

            // Render the actual UI
            this.renderActiveSchedule(activeSchedule);
        },

        /**
         * Render waiting schedule view
         * @param {Object} currentState - Current application state
         * @param {boolean} forceTransition - Force transition notification
         */
        renderWaitingScheduleView: function (currentState, forceTransition = false) {
            const nextSchedule = currentState.nextSchedule;
            if (!nextSchedule) return;

            // Check if exactly at transition point
            const secondsUntilStart = state.calculateSecondsUntil(nextSchedule.start_time);

            if (secondsUntilStart === 0 && forceTransition) {
                utils.log('Exact transition point detected, requesting data refresh');

                // Queue refresh with small delay 
                setTimeout(() => {
                    window.TeacherDashboardController.fetchScheduleData(true);
                }, 500);

                // Continue rendering waiting state
            }

            // Render waiting UI
            this.renderWaitingSchedule(nextSchedule);
        },

        /**
         * Render no schedule view
         * @param {Object} currentState - Current application state
         */
        renderNoScheduleView: function (currentState) {
            this.renderNoSchedule();
        },

        /**
         * Render active schedule UI
         * @param {Object} schedule - Schedule data
         */
        renderActiveSchedule: function (schedule) {
            if (!schedule) return;

            if (elements.activeScheduleContent) {
                elements.activeScheduleContent.style.display = 'block';

                // Check if schedule has actually ended based on client time
                const now = new Date();
                const endTime = state.convertToDateTime(schedule.end_time);
                const hasEnded = now > endTime;

                // Status badge that changes if schedule has ended
                const statusBadge = hasEnded ?
                    '<span class="badge bg-warning px-3 py-2">Ending...</span>' :
                    '<span class="badge bg-success px-3 py-2">Active</span>';

                elements.activeScheduleContent.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1">${schedule.course_name} (${schedule.course_code})</h5>
                            <p class="text-muted mb-0">${new Date().toLocaleDateString()}</p>
                        </div>
                        ${statusBadge}
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body py-2">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-clock text-primary me-2"></i>
                                        <div>
                                            <small class="text-muted d-block">Time</small>
                                            <strong>${utils.formatTime(schedule.start_time)} - ${utils.formatTime(schedule.end_time)}</strong>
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
                                            <strong id="schedule-countdown">${hasEnded ? '00:00:00' : utils.calculateRemainingTime(schedule.end_time)}</strong>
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
                                            <strong>${schedule.room || 'Not specified'}, ${schedule.building || ''}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    ${hasEnded ? `
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            This class has reached its end time. The interface will update shortly.
                        </div>
                    ` : ''}
                    
                   <div class="mt-3 d-flex flex-wrap gap-2">
                        <a href="${BASE_URL}teacher/attendance/generate_qr_code?schedule_id=${schedule.id}" class="btn btn-primary">
                            <i class="fas fa-qrcode me-1"></i> Generate QR Code
                        </a>
                        <a href="${BASE_URL}teacher/attendance/session_details/${schedule.id}" class="btn btn-info">
                            <i class="fas fa-users me-1"></i> View Attendance
                        </a>
                    </div>
                `;

                // If schedule has ended, add visual indication and request refresh
                if (hasEnded) {
                    elements.activeScheduleContent.classList.add('schedule-ending');

                    // Queue data refresh to update to "completed" state
                    setTimeout(() => {
                        window.TeacherDashboardController.fetchScheduleData(true);
                    }, 3000);
                } else {
                    elements.activeScheduleContent.classList.remove('schedule-ending');
                }
            }
        },

        /**
         * Render waiting schedule UI
         */
        renderWaitingSchedule: function (schedule) {
            if (!schedule) return;

            if (elements.waitingForSchedule) {
                elements.waitingForSchedule.style.display = 'block';

                // Calculate time until next schedule
                const secondsUntilStart = state.calculateSecondsUntil(schedule.start_time);
                const timeUntilStart = utils.formatCountdown(secondsUntilStart * 1000);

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
                        <p>Your next class will begin at <strong>${utils.formatTime(schedule.start_time)}</strong></p>
                        <div class="mb-3">
                            <span class="badge bg-${statusColor} p-2">
                                <i class="fas fa-hourglass-start me-1"></i> 
                                ${secondsUntilStart <= 300 ? 'Starting in' : 'In'} <span id="next-class-countdown">${timeUntilStart}</span>
                            </span>
                        </div>
                        <p class="text-muted mb-3">${schedule.course_name} (${schedule.course_code})</p>
                        ${showStartButton ? `
                            <a href="javascript:void(0);" class="btn btn-success start-early-btn" data-schedule-id="${schedule.id}">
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
                                window.TeacherDashboardController.activateSchedule(scheduleId);
                            }
                        });
                    }
                }
            }
        },

        /**
 * Render no schedule UI
 */
        /**
 * Render no schedule UI
 */
        renderNoSchedule: function () {
            // Show no schedule message
            if (elements.noSchedule) {
                elements.noSchedule.style.display = 'block';

                // Get current state
                const stateObj = state.getState();

                // PERBAIKAN: Prioritaskan state.getCompletedSchedulesToday() 
                // karena ini sudah mencakup hasCompletedSchedules dan localStorage
                const hasCompletedSchedules = state.getCompletedSchedulesToday();

                // PENTING: Periksa juga completed_schedules dari state
                const hasCompletedSchedulesData = stateObj.schedules &&
                    stateObj.schedules.some(s =>
                        new Date() > new Date(`1970-01-01T${s.end_time}`)
                    );

                // Debug lebih lengkap
                utils.log(`NoSchedule view: hasCompletedSchedules=${hasCompletedSchedules}`);
                utils.log(`  - state flag: ${state.getCompletedSchedulesToday()}`);
                utils.log(`  - hasCompletedSchedulesData: ${hasCompletedSchedulesData}`);
                utils.log(`  - schedules count: ${stateObj.schedules ? stateObj.schedules.length : 0}`);
                utils.log(`  - localStorage status: ${localStorage.getItem('completedSchedulesToday') || 'not set'}`);

                elements.noSchedule.innerHTML = `
            <i class="fas fa-${hasCompletedSchedules ? 'check-circle text-success' : 'calendar-times text-muted'} fa-3x mb-3"></i>
            <h5>${hasCompletedSchedules ? 'All Classes Completed' : 'No Classes Scheduled'}</h5>
            <p class="text-muted">${hasCompletedSchedules ?
                        'You have completed all your classes for today. See you tomorrow!' :
                        'You don\'t have any scheduled classes at this time.'}</p>
            <a href="${BASE_URL}${hasCompletedSchedules ? 'teacher/attendance/history' : 'teacher/schedules'}" class="btn btn-primary">
                <i class="fas fa-${hasCompletedSchedules ? 'history' : 'calendar-alt'} me-1"></i> 
                ${hasCompletedSchedules ? 'View Attendance History' : 'View All Schedules'}
            </a>
        `;
            }
        },

        /**
         * Update QR button in the welcome card
         */
        updateQrButtonUI: function () {
            if (!elements.qrButtonContainer) return;

            const activeSchedule = state.get('activeSchedule');

            if (activeSchedule) {
                elements.qrButtonContainer.innerHTML = `
                    <a href="${BASE_URL}teacher/attendance/generate_qr_code?schedule_id=${activeSchedule.id}" class="btn btn-primary me-2">
                        <i class="fas fa-qrcode me-1"></i> Generate QR Code
                    </a>
                `;
            } else {
                elements.qrButtonContainer.innerHTML = '';
            }
        },

        /**
         * Update teacher information in welcome card
         */
        updateTeacherInfo: function () {
            const teacherInfo = state.get('teacher');

            if (elements.teacherName) {
                elements.teacherName.textContent = teacherInfo.name || 'Teacher';
            }

            if (elements.teacherNig) {
                elements.teacherNig.textContent = teacherInfo.nig || '';
            }

            if (elements.teacherSpecialization) {
                elements.teacherSpecialization.textContent = teacherInfo.specialization || '';
            }
        },

        /**
         * Update countdowns in UI
         */
        updateCountdowns: function () {
            // Active schedule countdown
            const scheduleCountdown = document.getElementById('schedule-countdown');
            if (scheduleCountdown) {
                const activeSchedule = state.get('activeSchedule');
                if (activeSchedule && activeSchedule.end_time) {
                    const remainingTime = utils.calculateRemainingTime(activeSchedule.end_time);
                    scheduleCountdown.textContent = remainingTime;

                    // If countdown reached zero, trigger refresh
                    if (remainingTime === '00:00:00') {
                        utils.log('Countdown reached 0 seconds, updating UI', 'warn');
                        window.TeacherDashboardController.fetchScheduleData(true);
                    }
                }
            }

            // Next class countdown
            const nextClassCountdown = document.getElementById('next-class-countdown');
            if (nextClassCountdown) {
                const nextSchedule = state.get('nextSchedule');
                if (nextSchedule && nextSchedule.start_time) {
                    const secondsUntilStart = state.calculateSecondsUntil(nextSchedule.start_time);
                    nextClassCountdown.textContent = utils.formatCountdown(secondsUntilStart * 1000);

                    // If countdown threshold changes, update UI
                    if (secondsUntilStart === config.waitingThreshold || secondsUntilStart === 0) {
                        utils.log(`Countdown reached ${secondsUntilStart} seconds, updating UI`, 'warn');
                        this.renderApplicationState();
                    }
                }
            }
        },

        /**
         * Update clock display
         */
        updateClockDisplay: function () {
            const currentTime = state.updateTime();

            // Update current time display
            if (elements.currentTime) {
                elements.currentTime.textContent = utils.formatTime(currentTime, true);
            }
        },

        /**
         * Initialize weekly schedule tabs
         */
        initializeWeeklyScheduleTabs: function () {
            // Get the days of the week
            const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
            const currentDay = state.getCurrentDay();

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
                            ${utils.capitalizeFirstLetter(day)}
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
                            <p class="mt-2 mb-0">Loading ${utils.capitalizeFirstLetter(day)} schedules...</p>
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
                        this.updateDayScheduleTable(day);
                    });
                }
            });

            // Update current day tab content
            this.updateDayScheduleTable(currentDay);
        },

        /**
         * Update day's schedule table
         */
        updateDayScheduleTable: function (day) {
            const loadingElement = document.getElementById(`loading-${day}`);
            const contentElement = document.getElementById(`content-${day}`);

            if (!loadingElement || !contentElement) return;

            // Show loading first
            loadingElement.style.display = 'block';
            contentElement.style.display = 'none';

            // Fetch data for the specific day if clicked
            if (day !== state.get('currentDay')) {
                // Fetch weekly schedule data for this day
                window.TeacherDashboardController.fetchWeeklyScheduleData(day)
                    .then(() => {
                        // After fetching, update the table
                        this.updateDayScheduleTableContent(day, loadingElement, contentElement);
                    })
                    .catch(error => {
                        utils.log('Error fetching weekly schedule for ' + day, 'error', error);
                        contentElement.innerHTML = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i> Failed to load schedule for ${utils.capitalizeFirstLetter(day)}
                            </div>
                        `;
                        loadingElement.style.display = 'none';
                        contentElement.style.display = 'block';
                    });
            } else {
                // Use existing data for current day
                this.updateDayScheduleTableContent(day, loadingElement, contentElement);
            }
        },

        /**
         * Update day schedule table content
         */
        updateDayScheduleTableContent: function (day, loadingElement, contentElement) {
            // Get schedules for this day
            const daySchedules = this.getDaySchedules(day);
            const current_day = state.getCurrentDay();

            // If no schedules for this day
            if (daySchedules.length === 0) {
                contentElement.innerHTML = `
                    <div class="no-classes-message">
                        <i class="fas fa-calendar-day fa-3x"></i>
                        <h5>No Classes Scheduled</h5>
                        <p class="text-muted">You don't have any classes scheduled for ${utils.capitalizeFirstLetter(day)}.</p>
                    </div>
                `;
            } else {
                // Check if all schedules for this day are future/upcoming
                const isFutureDay = day !== current_day;
                const allSchedulesAreUpcoming = isFutureDay || daySchedules.every(schedule => {
                    const startTime = state.convertToDateTime(schedule.start_time);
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
                    const startTime = state.convertToDateTime(schedule.start_time);
                    const endTime = state.convertToDateTime(schedule.end_time);

                    // Determine schedule status based on time
                    let status = '';
                    let statusBadge = '';
                    let rowClass = '';

                    // Calculate time differences
                    const secondsUntilStart = Math.floor((startTime - now) / 1000);
                    const secondsSinceEnd = Math.floor((now - endTime) / 1000);

                    // Is this the active schedule?
                    const activeSchedule = state.get('activeSchedule');
                    const isActive = activeSchedule && activeSchedule.id === schedule.id;

                    // Is this the next schedule and within waiting threshold?
                    const nextSchedule = state.get('nextSchedule');
                    const isNext = nextSchedule && nextSchedule.id === schedule.id;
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
                                    <i class="fas fa-clock"></i> ${utils.formatCountdown(startTime - now).substr(0, 5)}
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
                            <td>${utils.formatTime(schedule.start_time)} - ${utils.formatTime(schedule.end_time)}</td>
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
                                window.TeacherDashboardController.activateSchedule(scheduleId);
                            }
                        });
                    });
                }
            }

            // Hide loading and show content
            loadingElement.style.display = 'none';
            contentElement.style.display = 'block';
        },

        /**
         * Get schedules for a specific day
         */
        getDaySchedules: function (day) {
            const stateObj = state.getState();

            // First check if we have data in the weekly schedules
            if (stateObj.weeklySchedules[day] && stateObj.weeklySchedules[day].length > 0) {
                // Apply future-day status correction
                if (day !== stateObj.currentDay) {
                    return stateObj.weeklySchedules[day].map(schedule => ({
                        ...schedule,
                        future_day: true
                    }));
                }
                return stateObj.weeklySchedules[day];
            }

            // Fall back to filtering today's schedules
            return stateObj.schedules.filter(schedule =>
                schedule.day_of_week.toLowerCase() === day.toLowerCase()
            ).sort((a, b) => {
                // Sort by start time
                return new Date('1970/01/01 ' + a.start_time) - new Date('1970/01/01 ' + b.start_time);
            });
        },

        /**
         * Update statistics cards
         */
        updateStatsCards: function () {
            const stateObj = state.getState();

            // Count of assigned courses (unique courses from all schedules)
            const uniqueCourses = new Set();
            stateObj.schedules.forEach(schedule => {
                if (schedule.course_id) {
                    uniqueCourses.add(schedule.course_id);
                }
            });

            if (elements.statTotalCourses) {
                elements.statTotalCourses.textContent = uniqueCourses.size;
            }

            // Count of active schedules for today
            if (elements.statActiveSchedules) {
                elements.statActiveSchedules.textContent = stateObj.activeSchedule ? 1 : 0;
            }

            // Total attendance records - we need to calculate this differently now
            let totalAttendance = 0;
            stateObj.schedules.forEach(schedule => {
                // Only count completed schedules (those where current time is after end time)
                const endTime = state.convertToDateTime(schedule.end_time);
                if (new Date() > endTime) {
                    totalAttendance += parseInt(schedule.attendance_count || 0);
                }
            });

            if (elements.statTotalAttendances) {
                elements.statTotalAttendances.textContent = totalAttendance;
            }
        }
    };
})();

// Export for module pattern
window.TeacherDashboardUI = TeacherDashboardUI;