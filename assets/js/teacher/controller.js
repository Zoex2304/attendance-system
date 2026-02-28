/**
 * Main controller for teacher dashboard
 * Coordinates interactions between components
 */
const TeacherDashboardController = (function () {
    // Cache references
    const config = window.TeacherDashboardConfig;
    const state = window.TeacherDashboardState;
    const ui = window.TeacherDashboardUI;
    const api = window.TeacherDashboardAPI;
    const utils = window.TeacherDashboardUtils;
    const notification = window.TeacherDashboardNotification;
    const socket = window.TeacherDashboardSocket;

    // Track API request state
    let fetchInProgress = false;

    // Track transition state
    let transitionRefreshCount = 0;
    let lastTransitionCheckTime = null;
    const transitionCheckThreshold = 2000; // 2 seconds between transition checks

    return {
        /**
         * Initialize the dashboard
         */
        initialize: function () {
            utils.log('Initializing dashboard...');

            // Initialize UI elements
            ui.initElements();

            // Set current day
            state.setCurrentDay(state.getCurrentDay());

            // Add user interaction tracker for audio playback
            this.setupUserInteractionTracking();

            // Initial data fetch
            this.fetchScheduleData()
                .then(() => {
                    // Initial UI render
                    ui.renderApplicationState();
                    return ui.initializeWeeklyScheduleTabs();
                })
                .catch(error => {
                    utils.log('Error during initialization:', 'error', error);
                    notification.showErrorMessage('Failed to initialize dashboard. Please refresh the page.');
                })
                .finally(() => {
                    // Set page loaded flag to false after initial setup
                    setTimeout(() => {
                        state.setPageLoaded();
                    }, 2000);
                });

            // Setup timers
            this.setupTimers();

            // Setup WebSocket for real-time updates
            socket.initialize();
        },

        /**
         * Setup user interaction tracking for audio playback permission
         */
        setupUserInteractionTracking: function () {
            const setUserInteraction = () => {
                document.documentElement.setAttribute('data-user-interacted', 'true');
                document.removeEventListener('click', setUserInteraction);
                document.removeEventListener('keydown', setUserInteraction);
            };

            document.addEventListener('click', setUserInteraction);
            document.addEventListener('keydown', setUserInteraction);
        },

        /**
         * Setup dashboard timers
         */
        setupTimers: function () {
            // Clear any existing timers
            state.clearTimers();

            // Regular data refresh - throttled to prevent excessive calls
            const throttledFetchData = utils.throttle(this.fetchScheduleData.bind(this), 5000);
            state.setTimer('refresh', setInterval(throttledFetchData, config.refreshInterval));

            // Countdown timer - update UI display
            state.setTimer('countdown', setInterval(this.updateCountdowns.bind(this), config.countdownInterval));

            // Clock - keep at 1 second
            state.setTimer('clock', setInterval(this.updateClock.bind(this), 1000));

            // State verification timer - check every minute
            state.setTimer('stateVerification', setInterval(this.verifyStateConsistency.bind(this), 60000));

            // Initial clock update
            this.updateClock();
        },

        /**
         * Verify state consistency
         * Checks for inconsistencies and corrects them
         */
        /**
 * Verify state consistency
 * Checks for inconsistencies and corrects them
 */
        verifyStateConsistency: function () {
            // Check for any inconsistencies in state
            const activeSchedule = state.get('activeSchedule');
            const now = new Date();

            // Check if active schedule has actually ended based on client time
            if (activeSchedule && activeSchedule.endDateTime && now > activeSchedule.endDateTime) {
                utils.log('State inconsistency detected: Active schedule should have ended', 'warn');
                // Force data refresh
                this.fetchScheduleData(true);
            }

            // PERBAIKAN: Verifikasi lebih mendalam untuk status "All Classes Completed"
            if (!activeSchedule && !state.get('nextSchedule')) {
                // Tidak ada jadwal aktif atau upcoming - periksa apakah seharusnya "completed"

                // Periksa localStorage
                let completedFlagInStorage = false;
                let hasLastCompletedSchedule = false;
                let hasSchedulesInState = state.get('schedules') && state.get('schedules').length > 0;

                try {
                    const storedCompletionDay = localStorage.getItem('completedSchedulesToday');
                    const today = new Date().toDateString();
                    completedFlagInStorage = (storedCompletionDay === today);
                    hasLastCompletedSchedule = !!localStorage.getItem('lastCompletedScheduleId');
                } catch (e) {
                    utils.log('Error verifying completion state: ' + e, 'error');
                }

                // Jika ada indikasi bahwa jadwal sudah selesai, tetapi state belum menunjukkan demikian
                const shouldBeCompleted = completedFlagInStorage || hasLastCompletedSchedule || hasSchedulesInState;
                const isCurrentlyCompleted = state.getCompletedSchedulesToday();

                if (shouldBeCompleted !== isCurrentlyCompleted) {
                    utils.log('State inconsistency detected: completedSchedulesToday flag mismatch', 'warn');
                    utils.log(`  - shouldBeCompleted: ${shouldBeCompleted}`);
                    utils.log(`  - isCurrentlyCompleted: ${isCurrentlyCompleted}`);
                    utils.log(`  - completedFlagInStorage: ${completedFlagInStorage}`);
                    utils.log(`  - hasLastCompletedSchedule: ${hasLastCompletedSchedule}`);
                    utils.log(`  - hasSchedulesInState: ${hasSchedulesInState}`);

                    // Perbarui state
                    state.setCompletedSchedulesToday(shouldBeCompleted);

                    // Force UI update
                    ui.renderApplicationState();
                }
            }
        },

        /**
         * Update clock and related timing logic
         */
        updateClock: function () {
            // Update time in state
            state.updateTime();

            // Update UI clock display
            ui.updateClockDisplay();

            // Check if we need to refresh data (when reaching certain time thresholds)
            this.checkTimeThresholds();
        },

        /**
         * Update countdowns in UI
         */
        updateCountdowns: function () {
            ui.updateCountdowns();
        },

        /**
         * Check time thresholds for data refresh
         */
        /**
 * Check time thresholds for data refresh
 */
        checkTimeThresholds: function () {
            // Implement throttling for transition checks
            const now = new Date();
            if (lastTransitionCheckTime && (now - lastTransitionCheckTime) < transitionCheckThreshold) {
                return;
            }

            // Update transition check time
            lastTransitionCheckTime = now;

            // Check for schedule transitions
            const activeSchedule = state.get('activeSchedule');
            const nextSchedule = state.get('nextSchedule');

            // Schedule end check - ENHANCED LOGIC
            if (activeSchedule && activeSchedule.endDateTime) {
                const secondsUntilEnd = Math.floor((activeSchedule.endDateTime - now) / 1000);

                // Very close to end time (within 2 seconds) or just passed (up to 30 seconds)
                if ((secondsUntilEnd <= 2 && secondsUntilEnd >= 0) ||
                    (secondsUntilEnd < 0 && secondsUntilEnd > -30)) {

                    utils.log(`Active schedule ending/ended (${secondsUntilEnd}s until/since end), refreshing data...`, 'warn');

                    // PERBAIKAN: Pre-mark completion sebelum memanggil API
                    // Jika jadwal telah berakhir (secondsUntilEnd <= 0), segera atur status completed
                    if (secondsUntilEnd <= 0) {
                        utils.log('Schedule end transition point reached, showing notification and marking completion', 'warn');

                        // Segera tandai sebagai "completed" untuk mencegah kondisi "No Classes Scheduled"
                        state.setCompletedSchedulesToday(true);
                        try {
                            const today = new Date().toDateString();
                            localStorage.setItem('completedSchedulesToday', today);
                            localStorage.setItem('lastCompletedScheduleId', activeSchedule.id || '');
                            localStorage.setItem('lastCompletedScheduleTime', new Date().toISOString());
                        } catch (e) {
                            utils.log('Error storing completion data: ' + e, 'error');
                        }

                        // Show class ended notification
                        notification.showNotification(`Class "${activeSchedule.course_name}" has ended.`, 'info');

                        // Play notification sound for emphasis
                        utils.playNotificationSound();

                        // Force UI to update immediately
                        ui.renderApplicationState(true);
                    }

                    // Refresh data to update server state
                    this.fetchScheduleData(true);
                }
            }

            // Rest of the method remains unchanged...
            if (nextSchedule) {
                const secondsUntilStart = state.calculateSecondsUntil(nextSchedule.start_time);

                // Transition point (exact start time or 1 second before)
                if (secondsUntilStart === 0 || secondsUntilStart === 1) {
                    utils.log(`Near/at schedule transition (${secondsUntilStart}s until start), refreshing data...`, 'warn');

                    // Increment transition count
                    transitionRefreshCount++;

                    // Refresh data
                    this.fetchScheduleData(true)
                        .then(() => {
                            // If we still have the same next schedule after multiple attempts,
                            // force update UI
                            if (transitionRefreshCount >= 3 &&
                                state.get('nextSchedule') &&
                                state.get('nextSchedule').id === nextSchedule.id) {
                                utils.log('Still at transition point after multiple refreshes, forcing UI update...', 'warn');
                                ui.renderApplicationState(true); // Force transition notifications
                                transitionRefreshCount = 0;
                            }
                        });
                }
                // Check at other key thresholds (1 minute, 5 minutes)
                else if (secondsUntilStart === 300 || secondsUntilStart === 60) {
                    utils.log(`Threshold reached (${secondsUntilStart}s until start), refreshing data...`);
                    this.fetchScheduleData();
                    transitionRefreshCount = 0;
                }
                else {
                    transitionRefreshCount = 0;
                }
            }
        },

        /**
 * Fetch schedule data from API
 * @param {boolean} isTransitionPoint - Whether this is a critical transition point
 * @returns {Promise} Promise that resolves with the data or null
 */
        fetchScheduleData: async function (isTransitionPoint = false) {
            // Prevent concurrent fetch requests
            if (fetchInProgress) {
                utils.log('Fetch already in progress, skipping request');
                return null;
            }

            // Set flag to prevent concurrent requests
            fetchInProgress = true;

            try {
                utils.log('Fetching schedule data...');
                const data = await api.fetchScheduleData();

                if (!data || !data.success) {
                    throw new Error('Invalid schedule data received');
                }

                // PERBAIKAN: Analisis data dengan lebih akurat
                const hasCompletedSchedules = data.completed_schedules && data.completed_schedules.length > 0;
                const hasSchedulesForToday = data.schedules && data.schedules.length > 0;
                const isScheduleJustFinished = state.get('activeSchedule') && (!data.active_schedules || data.active_schedules.length === 0);

                // Hanya reset state jika benar-benar tidak ada jadwal dan bukan kasus
                // jadwal baru saja selesai
                if (!hasSchedulesForToday && !hasCompletedSchedules && !isScheduleJustFinished) {
                    utils.log('No schedules for today and not just finished - clearing completion data', 'warn');
                    state.setCompletedSchedulesToday(false);

                    try {
                        localStorage.removeItem('completedSchedulesToday');
                        localStorage.removeItem('lastCompletedScheduleId');
                        localStorage.removeItem('lastCompletedScheduleTime');
                    } catch (e) {
                        utils.log('Error clearing localStorage: ' + e, 'error');
                    }
                } else if (hasCompletedSchedules) {
                    // Ada jadwal yang sudah selesai, pasti "All Classes Completed"
                    utils.log('Has completed schedules - marking as completed', 'info');
                    state.setCompletedSchedulesToday(true);

                    try {
                        const today = new Date().toDateString();
                        localStorage.setItem('completedSchedulesToday', today);
                    } catch (e) {
                        utils.log('Error storing completion data: ' + e, 'error');
                    }
                } else if (isScheduleJustFinished) {
                    // Jadwal baru saja selesai, pasti "All Classes Completed"
                    utils.log('Schedule just finished - marking as completed', 'info');
                    state.setCompletedSchedulesToday(true);

                    try {
                        const today = new Date().toDateString();
                        localStorage.setItem('completedSchedulesToday', today);
                    } catch (e) {
                        utils.log('Error storing completion data: ' + e, 'error');
                    }
                }

                // Update application state based on API data
                this.updateApplicationState(data, isTransitionPoint);

                // Record refresh time
                state.recordRefresh();

                return data;
            } catch (error) {
                utils.log('Error in fetchScheduleData:', 'error', error);
                notification.showErrorMessage('Failed to fetch schedule data.');
                return null;
            } finally {
                // Always clear flag when done
                fetchInProgress = false;
            }
        },

       /**
 * Update application state based on API data
 * @param {Object} data - API response data
 * @param {boolean} isTransitionPoint - Whether this is at a critical transition point
 */
updateApplicationState: function (data, isTransitionPoint = false) {
    utils.log('Processing schedule data');

    // Track previous state for transition detection
    const prevActiveSchedule = state.get('activeSchedule');
    const prevActiveScheduleId = prevActiveSchedule ? prevActiveSchedule.id : null;

    // 1. Update basic state
    // Teacher info
    if (data.teacher) {
        state.setTeacherInfo(data.teacher);
    }

    // PERBAIKAN UTAMA: Gunakan data API lebih efektif
    const hasCompletedSchedules = data.completed_schedules && data.completed_schedules.length > 0;
    const hasSchedulesForToday = data.schedules && data.schedules.length > 0;
    const hasActiveSchedules = data.active_schedules && data.active_schedules.length > 0;
    const hasUpcomingSchedules = data.upcoming_schedules && data.upcoming_schedules.length > 0;
    
    // Update schedules
    state.setSchedules(data.schedules || []);

    // 2. Track schedule transitions
    // Update active schedule
    if (hasActiveSchedules) {
        const newActiveSchedule = data.active_schedules[0];
        state.setActiveSchedule(newActiveSchedule);

        // Check for new schedule activation
        if (prevActiveScheduleId !== newActiveSchedule.id) {
            state.setNewActivation(true);
        } else {
            state.setNewActivation(false);
        }
    } else {
        // No active schedule now
        
        // PERBAIKAN: Deteksi jadwal yang baru saja selesai
        if (prevActiveSchedule) {
            utils.log('Schedule completed: ' + prevActiveScheduleId, 'info');
            
            // Jadwal baru saja selesai, tandai sebagai completed
            utils.log('Marking schedule as completed', 'info');
            state.setCompletedSchedulesToday(true);
            
            try {
                const today = new Date().toDateString();
                localStorage.setItem('completedSchedulesToday', today);
                localStorage.setItem('lastCompletedScheduleId', prevActiveScheduleId || '');
                localStorage.setItem('lastCompletedScheduleTime', new Date().toISOString());
            } catch (e) {
                utils.log('Error storing completion data: ' + e, 'error');
            }
        }
        
        state.setActiveSchedule(null);
        state.setNewActivation(false);
    }

    // Update next schedule
    state.setNextSchedule(
        hasUpcomingSchedules ? data.upcoming_schedules[0] : null
    );

    // 3. LOGIKA YANG DIPERBARUI: Deteksi "No Classes" vs "All Classes Completed"
    
    // Tidak ada jadwal aktif dan tidak ada jadwal yang akan datang
    if (!hasActiveSchedules && !hasUpcomingSchedules) {
        // Periksa localStorage untuk status sebelumnya
        let hasCompletionInStorage = false;
        try {
            const storedCompletionDay = localStorage.getItem('completedSchedulesToday');
            const today = new Date().toDateString();
            hasCompletionInStorage = (storedCompletionDay === today);
        } catch (e) {
            utils.log('Error checking localStorage: ' + e, 'error');
        }

        // LOGIKA YANG TEPAT:
        // 1. Jika ada jadwal yang sudah selesai => "All Classes Completed"
        // 2. Jika ada flag completion di localStorage => "All Classes Completed"
        // 3. Jika prevActiveSchedule tidak null => "All Classes Completed" 
        // 4. Jika tidak memenuhi kondisi di atas => "No Classes Scheduled"
        
        const shouldShowCompleted = hasCompletedSchedules || 
                                   hasCompletionInStorage || 
                                   prevActiveSchedule !== null;
        
        if (shouldShowCompleted) {
            utils.log('All schedules for today have been completed', 'info');
            state.setCompletedSchedulesToday(true);
            
            try {
                const today = new Date().toDateString();
                localStorage.setItem('completedSchedulesToday', today);
            } catch (e) {
                utils.log('Error storing completion data: ' + e, 'error');
            }
        } else {
            utils.log('No classes scheduled for today', 'warn');
            state.setCompletedSchedulesToday(false);
            
            // Hanya hapus localStorage jika tidak ada jadwal sama sekali untuk hari ini
            if (!hasSchedulesForToday && !hasCompletedSchedules) {
                try {
                    localStorage.removeItem('completedSchedulesToday');
                    localStorage.removeItem('lastCompletedScheduleId');
                    localStorage.removeItem('lastCompletedScheduleTime');
                } catch (e) {
                    utils.log('Error clearing localStorage: ' + e, 'error');
                }
            }
        }
    }

    // 4. Update websocket subscriptions
    this.updateWebsocketSubscriptions();

    // 5. Trigger UI render
    setTimeout(() => {
        ui.renderApplicationState(isTransitionPoint);
    }, 0);
},

        /**
         * Update WebSocket subscriptions based on current state
         */
        updateWebsocketSubscriptions: function () {
            const activeSchedule = state.get('activeSchedule');

            if (activeSchedule) {
                socket.updateActiveSchedule(
                    activeSchedule.id,
                    activeSchedule.endDateTime
                );
            } else {
                socket.updateActiveSchedule(null);
            }
        },

        /**
         * Fetch weekly schedule data for a specific day
         */
        fetchWeeklyScheduleData: async function (day) {
            try {
                const data = await api.fetchWeeklyScheduleData(day);

                if (data && data.success) {
                    // Update weekly schedules for this day
                    if (data.weekly_schedules && data.weekly_schedules[day]) {
                        state.setWeeklySchedules(day, data.weekly_schedules[day]);
                    }
                }

                return data;
            } catch (error) {
                utils.log('Error in fetchWeeklyScheduleData:', 'error', error);
                throw error;
            }
        },

        /**
         * Activate a schedule through API
         */
        activateSchedule: async function (scheduleId) {
            try {
                const data = await api.activateSchedule(scheduleId);

                if (data && data.success) {
                    // Refresh data after successful activation
                    await this.fetchScheduleData(true);
                    notification.showNotification('Schedule activated successfully', 'success');
                } else {
                    throw new Error(data.message || 'Failed to activate schedule');
                }

                return data;
            } catch (error) {
                utils.log('Error in activateSchedule:', 'error', error);
                notification.showErrorMessage('Failed to activate schedule: ' + error.message);
                return null;
            }
        }
    };
})();

// Export for module pattern
window.TeacherDashboardController = TeacherDashboardController;