/**
 * WebSocket Service for teacher dashboard
 * Handles real-time events and communication
 */
const TeacherDashboardSocket = (function() {
    // Cache references
    const utils = window.TeacherDashboardUtils;
    const notification = window.TeacherDashboardNotification;
    const state = window.TeacherDashboardState;
    
    // Track current active schedule
    let currentActiveScheduleId = null;
    
    return {
        /**
         * Initialize WebSocket connections
         */
        initialize: function() {
            this.setupSocketManager();
            this.setupAttendanceEventManager();
        },
        
        /**
         * Setup SocketManager for general real-time updates
         */
        setupSocketManager: function() {
            // Check if SocketManager is available (external dependency)
            if (typeof window.socketManager !== 'undefined') {
                utils.log('Setting up SocketManager for real-time updates');
                
                // Set up event listeners
                window.socketManager.on('connect', () => {
                    utils.log('Socket connected');
                });
                
                window.socketManager.on('disconnect', () => {
                    utils.log('Socket disconnected');
                });
                
                window.socketManager.on('schedule-status-changed', (data) => {
                    utils.log('Schedule status changed event received:', 'log', data);
                    
                    // Refresh data
                    window.TeacherDashboardController.fetchScheduleData();
                    
                    // Show notification
                    notification.showNotification('Schedule status updated', 'info');
                });
                
                window.socketManager.on('schedule-activated', (data) => {
                    utils.log('Schedule activated event received:', 'log', data);
                    
                    // Refresh data
                    window.TeacherDashboardController.fetchScheduleData();
                });
            } else {
                utils.log('SocketManager not available', 'warn');
            }
        },
        
        /**
         * Setup AttendanceEventManager for attendance-specific real-time updates
         */
        setupAttendanceEventManager: function() {
            // Check if AttendanceEventManager is available (external dependency)
            if (typeof window.attendanceEventManager !== 'undefined') {
                utils.log('Setting up AttendanceEventManager for real-time updates');
                
                // Set role
                window.attendanceEventManager.setRole('teacher');
                
                // Add event listeners
                window.attendanceEventManager.onScheduleStateChanged((data) => {
                    utils.log('Schedule state changed event received:', 'log', data);
                    
                    if (data.active === false) {
                        // Schedule is no longer active
                        window.TeacherDashboardController.fetchScheduleData();
                    }
                });
                
                window.attendanceEventManager.onNewAttendance((data) => {
                    utils.log('New attendance event received:', 'log', data);
                    
                    // Play notification sound
                    utils.playNotificationSound();
                    
                    // Show notification
                    notification.showNotification(`New attendance: ${data.full_name || 'Student'}`, 'success');
                });
            } else {
                utils.log('AttendanceEventManager not available', 'warn');
            }
        },
        
        /**
         * Update the active schedule in WebSocket managers
         */
        updateActiveSchedule: function(scheduleId, endDateTime) {
            if (typeof window.attendanceEventManager === 'undefined') return;
            
            // Jika schedule ID sama dengan yang sudah aktif, jangan lakukan apapun
            if (scheduleId === currentActiveScheduleId) {
                utils.log('Already connected to schedule: ' + scheduleId);
                return;
            }
            
            // Jika ada schedule aktif sebelumnya dan berbeda, tinggalkan dulu
            if (currentActiveScheduleId && currentActiveScheduleId !== scheduleId) {
                try {
                    utils.log('Leaving previous schedule: ' + currentActiveScheduleId);
                    window.attendanceEventManager.leaveSchedule(currentActiveScheduleId);
                } catch (error) {
                    utils.log('Error leaving schedule: ' + error, 'error');
                }
            }
            
            // Update dengan schedule baru jika ada
            if (scheduleId) {
                utils.log('Joining new schedule: ' + scheduleId);
                window.attendanceEventManager.joinSchedule(scheduleId);
                
                if (endDateTime) {
                    window.attendanceEventManager.setScheduleEndTime(endDateTime);
                }
                
                // Simpan schedule ID sekarang
                currentActiveScheduleId = scheduleId;
            } else {
                // Reset schedule ID aktif
                currentActiveScheduleId = null;
            }
        }
    };
})();

// Export for module pattern
window.TeacherDashboardSocket = TeacherDashboardSocket;