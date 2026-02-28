/**
 * Test helpers for the Teacher Dashboard
 * These functions are used for testing and debugging specific scenarios
 */
const TeacherDashboardTest = (function() {
    // Cache references
    const utils = window.TeacherDashboardUtils;
    const state = window.TeacherDashboardState;
    const ui = window.TeacherDashboardUI;
    const notification = window.TeacherDashboardNotification;
    
    return {
        /**
         * Simulate a specific time for testing
         * @param {string} timeStr - Time string in HH:MM format
         */
        simulateTime: function(timeStr) {
            if (!timeStr) return;
            
            try {
                utils.log(`Simulating time: ${timeStr}`, 'warn');
                
                // Parse time
                const [hours, minutes] = timeStr.split(':').map(part => parseInt(part, 10));
                
                // Create date with specified time
                const simulatedTime = new Date();
                simulatedTime.setHours(hours, minutes, 0, 0);
                
                // Override Date constructor for testing
                const nativeDate = window.Date;
                window.Date = function(...args) {
                    if (args.length === 0) {
                        // When called with no args, return our simulated time
                        return new nativeDate(simulatedTime);
                    }
                    // Otherwise use original Date
                    return new nativeDate(...args);
                };
                
                // Copy static methods
                Object.setPrototypeOf(window.Date, nativeDate);
                window.Date.now = () => simulatedTime.getTime();
                
                // Restore after 5 minutes to prevent lingering issues
                setTimeout(() => {
                    window.Date = nativeDate;
                    utils.log('Restored original Date constructor', 'warn');
                }, 300000);
                
                // Refresh UI
                ui.updateUI();
                
                return simulatedTime;
            } catch (error) {
                utils.log('Error simulating time:', 'error', error);
            }
        },
        
        /**
         * Simulate a schedule transition
         * (starting an upcoming class at the exact scheduled time)
         */
        simulateScheduleTransition: function() {
            try {
                utils.log('Simulating schedule transition', 'warn');
                
                const nextSchedule = state.get('nextSchedule');
                
                if (!nextSchedule) {
                    utils.log('No upcoming schedule found for transition simulation', 'error');
                    notification.showNotification('No upcoming schedule found for transition simulation', 'error');
                    return;
                }
                
                // Simulate the transition time
                if (nextSchedule.start_time) {
                    const startDateTime = state.convertToDateTime(nextSchedule.start_time);
                    this.simulateTime(nextSchedule.start_time);
                    
                    // Force UI update with transition
                    ui.updateUI(true);
                    
                    // Refresh data after transition
                    setTimeout(() => {
                        window.TeacherDashboardController.fetchScheduleData(true);
                    }, 500);
                    
                    notification.showNotification(`Simulated transition for "${nextSchedule.course_name}"`, 'info');
                }
            } catch (error) {
                utils.log('Error simulating schedule transition:', 'error', error);
            }
        },
        
        /**
         * Test the schedule activation notification
         */
        testActivationNotification: function() {
            try {
                utils.log('Testing activation notification', 'warn');
                
                const activeSchedule = state.get('activeSchedule');
                
                if (activeSchedule) {
                    notification.showScheduleActivatedNotification(activeSchedule);
                } else {
                    const nextSchedule = state.get('nextSchedule');
                    
                    if (nextSchedule) {
                        notification.showScheduleActivatedNotification(nextSchedule);
                    } else {
                        utils.log('No schedule found for notification test', 'error');
                        notification.showNotification('No schedule found for notification test', 'error');
                    }
                }
            } catch (error) {
                utils.log('Error testing activation notification:', 'error', error);
            }
        },
        
        /**
         * Test the transition notification
         */
        testTransitionNotification: function() {
            try {
                utils.log('Testing transition notification', 'warn');
                
                const nextSchedule = state.get('nextSchedule');
                
                if (nextSchedule) {
                    notification.showScheduleTransitionNotification(nextSchedule);
                } else {
                    const activeSchedule = state.get('activeSchedule');
                    
                    if (activeSchedule) {
                        notification.showScheduleTransitionNotification(activeSchedule);
                    } else {
                        utils.log('No schedule found for transition notification test', 'error');
                        notification.showNotification('No schedule found for transition notification test', 'error');
                    }
                }
            } catch (error) {
                utils.log('Error testing transition notification:', 'error', error);
            }
        },
        
        /**
         * Restore original date constructor
         */
        restoreDate: function() {
            if (window._originalDate) {
                window.Date = window._originalDate;
                delete window._originalDate;
                utils.log('Restored original Date constructor', 'warn');
                notification.showNotification('Restored original Date constructor', 'info');
            }
        }
    };
})();

// Export for testing
window.TeacherDashboardTest = TeacherDashboardTest;