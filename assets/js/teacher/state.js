/**
 * Teacher dashboard state manager
 */
const TeacherDashboardState = (function() {
    // Private state object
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
        lastUIUpdate: null,      // Track last UI update time for transition control
        completedSchedulesToday: false, // Flag for completed schedules today
        newActivation: false,    // Flag for newly activated schedule
        timers: {
            refresh: null,
            countdown: null,
            clock: null
        }
    };

    // Public API
    return {
        /**
         * Get the entire state object (read-only - returns a clone)
         */
        getState: function() {
            return JSON.parse(JSON.stringify(state));
        },

        /**
         * Get a specific property from state
         */
        get: function(property) {
            return state[property];
        },

        /**
         * Update teacher information
         */
        setTeacherInfo: function(teacherData) {
            if (!teacherData) return;
            
            state.teacher = {
                id: teacherData.id,
                name: teacherData.name,
                nig: teacherData.nig,
                specialization: teacherData.specialization || ''
            };
            
            // Update global variable for other scripts
            if (typeof TEACHER_ID !== 'undefined') {
                TEACHER_ID = state.teacher.id;
            }
        },

        /**
         * Update schedules data
         */
        setSchedules: function(schedulesData) {
            state.schedules = schedulesData || [];
        },

        /**
         * Update active schedule
         */
        setActiveSchedule: function(scheduleData) {
            state.activeSchedule = scheduleData;
            
            // Set end time for countdown calculations
            if (state.activeSchedule && state.activeSchedule.end_time) {
                state.activeSchedule.endDateTime = this.convertToDateTime(state.activeSchedule.end_time);
            }
        },
        
        /**
         * Update next schedule
         */
        setNextSchedule: function(scheduleData) {
            // Store previous next schedule for transition detection
            const prevNextSchedule = state.nextSchedule ? {...state.nextSchedule} : null;
            
            // Update to new schedule
            state.nextSchedule = scheduleData;
            
            // Set start time for countdown calculations
            if (state.nextSchedule && state.nextSchedule.start_time) {
                state.nextSchedule.startDateTime = this.convertToDateTime(state.nextSchedule.start_time);
                
                // Check if we're exactly at the transition point
                const secondsUntilStart = this.calculateSecondsUntil(state.nextSchedule.start_time);
                if (secondsUntilStart === 0) {
                    // Mark that we just hit the transition point
                    state.nextSchedule.justTransitioned = true;
                }
            }
            
            return {
                previous: prevNextSchedule,
                current: state.nextSchedule
            };
        },
        
        /**
         * Update weekly schedules for a specific day
         */
        setWeeklySchedules: function(day, schedulesData) {
            state.weeklySchedules[day] = schedulesData || [];
        },
        
        /**
         * Set current day
         */
        setCurrentDay: function(day) {
            state.currentDay = day;
        },
        
        /**
         * Update current time
         */
        updateTime: function() {
            state.currentTime = new Date();
            return state.currentTime;
        },
        
        /**
         * Record that data was refreshed
         */
        recordRefresh: function() {
            state.lastRefresh = new Date();
        },
        
        /**
         * Record that UI was updated
         */
        recordUIUpdate: function() {
            state.lastUIUpdate = new Date();
        },
        
        /**
         * Mark page as loaded (not just loaded)
         */
        setPageLoaded: function() {
            state.pageJustLoaded = false;
        },
        
        /**
         * Set flag that schedule was newly activated
         */
        setNewActivation: function(value) {
            state.newActivation = !!value;
        },
        
        /**
         * Check if schedule was newly activated
         */
        isNewActivation: function() {
            return state.newActivation;
        },
        
        /**
         * Set flag that schedules for today have been completed
         */
        setCompletedSchedulesToday: function(value) {
            state.completedSchedulesToday = !!value;
        },
        
        /**
         * Get flag that schedules for today have been completed
         */
        getCompletedSchedulesToday: function() {
            return state.completedSchedulesToday;
        },
        
        /**
         * Store timer reference
         */
        setTimer: function(timerName, timerId) {
            state.timers[timerName] = timerId;
        },
        
        /**
         * Get timer reference
         */
        getTimer: function(timerName) {
            return state.timers[timerName];
        },
        
        /**
         * Clear all timers
         */
        clearTimers: function() {
            Object.keys(state.timers).forEach(key => {
                if (state.timers[key]) {
                    clearInterval(state.timers[key]);
                    state.timers[key] = null;
                }
            });
        },
        
        /**
         * Helper: Convert time string to Date object
         * @param {string} timeStr - Time string (HH:MM:SS)
         * @returns {Date} Date object
         */
        convertToDateTime: function(timeStr) {
            if (!timeStr) return new Date();
            
            try {
                const now = new Date();
                const [hours, minutes, seconds = '0'] = timeStr.split(':');
                
                const result = new Date(now);
                result.setHours(parseInt(hours, 10));
                result.setMinutes(parseInt(minutes, 10));
                result.setSeconds(parseInt(seconds, 10));
                result.setMilliseconds(0); // Reset milliseconds for exact comparison
                
                return result;
            } catch (e) {
                console.error('Error converting to date time:', e);
                return new Date();
            }
        },
        
        /**
         * Helper: Calculate seconds until a time
         */
        calculateSecondsUntil: function(timeStr) {
            try {
                const now = new Date();
                const targetTime = this.convertToDateTime(timeStr);
                
                // Calculate difference in seconds
                const diff = Math.floor((targetTime - now) / 1000);
                
                // If already passed, return 0
                return Math.max(0, diff);
            } catch (e) {
                console.error('Error calculating seconds until:', e);
                return 0;
            }
        },
        
        /**
         * Get current day of week
         */
        getCurrentDay: function() {
            const days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
            const dayIndex = new Date().getDay();
            return days[dayIndex];
        }
    };
})();

// Export for module pattern
window.TeacherDashboardState = TeacherDashboardState;