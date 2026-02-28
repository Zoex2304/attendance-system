/**
 * Enhanced AttendanceEventManager - Centralized event handling for the attendance system
 * Manages communication between teacher and student interfaces for real-time updates
 * Updated to work with course_schedules instead of attendance_sessions
 */
class AttendanceEventManager {
    /**
     * Initialize the attendance event manager
     * @param {Object} options - Configuration options
     */
    constructor(options = {}) {
        // Default configuration
        this.config = {
            debug: true,
            role: 'unknown', // 'teacher' or 'student'
            scheduleId: null, // Changed from sessionId
            socketManager: window.socketManager, // Reference to global SocketManager
            ...options
        };

        // State
        this.state = {
            initialized: false,
            scheduleActive: true, // Changed from sessionActive
            studentData: null,
            teacherData: null,
            scheduleEndTime: null, // Changed from sessionEndTime
            lastError: null,
            connectionStatus: 'disconnected'
        };

        // Callbacks registry
        this.callbacks = {
            onAttendanceRecorded: [],
            onNewAttendance: [],
            onScheduleEnded: [], // Changed from onSessionEnded
            onScheduleStatusChanged: [], // Changed from onSessionStatusChanged
            onScheduleStateChanged: [], // Changed from onSessionStateChanged
            onConnectionStatusChanged: [],
            onError: []
        };

        // Initialize if socketManager is available
        if (this.config.socketManager) {
            this.initialize();
        } else {
            console.error('[AttendanceEventManager] SocketManager not available. Events will not work.');
        }
    }

    /**
     * Initialize the attendance event manager
     */
    initialize() {
        if (this.state.initialized) return;

        this.log('Initializing Attendance Event Manager');

        // Register event handlers with SocketManager
        const socketManager = this.config.socketManager;

        // Connect to socket if not already connected
        if (!socketManager.isConnected()) {
            socketManager.initialize();
        }

        // Set up event listeners
        this._setupEventListeners();

        // Join schedule if schedule ID is provided
        if (this.config.scheduleId) {
            this.joinSchedule(this.config.scheduleId);
        }

        this.state.initialized = true;

        // Periodically check if schedule has ended based on end time
        this._startScheduleTimeCheck();
    }

    /**
     * Start the schedule time check interval
     * @private
     */
    _startScheduleTimeCheck() {
        // Check every 30 seconds if schedule has ended based on end time
        this._scheduleCheckInterval = setInterval(() => {
            if (this.state.scheduleEndTime && this.state.scheduleActive) {
                const now = new Date();
                if (now >= this.state.scheduleEndTime) {
                    this.log('Schedule has ended based on end time');
                    this.state.scheduleActive = false;
                    this._executeCallbacks('onScheduleEnded', {
                        schedule_id: this.config.scheduleId,
                        reason: 'Schedule time has expired',
                        timestamp: now.toISOString()
                    });
                    this._executeCallbacks('onScheduleStateChanged', {
                        active: false,
                        reason: 'time_expired'
                    });
                    clearInterval(this._scheduleCheckInterval);
                }
            }
        }, 30000);
    }

    /**
     * Stop the schedule time check interval
     * @private
     */
    _stopScheduleTimeCheck() {
        if (this._scheduleCheckInterval) {
            clearInterval(this._scheduleCheckInterval);
            this._scheduleCheckInterval = null;
        }
    }

    /**
     * Setup event listeners with SocketManager
     * @private
     */
    _setupEventListeners() {
        const socketManager = this.config.socketManager;

        // Socket connection events
        socketManager.on('connect', () => {
            this.log('Socket connected, schedule ID: ' + this.config.scheduleId);
            this.state.connectionStatus = 'connected';
            this._executeCallbacks('onConnectionStatusChanged', { status: 'connected' });

            // Rejoin schedule if we have a schedule ID
            if (this.config.scheduleId) {
                this.joinSchedule(this.config.scheduleId);
            }
        });

        socketManager.on('disconnect', () => {
            this.log('Socket disconnected');
            this.state.connectionStatus = 'disconnected';
            this._executeCallbacks('onConnectionStatusChanged', { status: 'disconnected' });
        });

        socketManager.on('connect_error', (error) => {
            this.log('Socket connection error: ' + error.error, 'error');
            this.state.connectionStatus = 'error';
            this._executeCallbacks('onConnectionStatusChanged', {
                status: 'error',
                message: error.error
            });
        });

        // Attendance events
        socketManager.on('attendance-recorded', (data) => {
            this.log('Attendance recorded event received', data);
            this._handleAttendanceRecorded(data);
        });

        socketManager.on('new-attendance', (data) => {
            this.log('New attendance event received', data);
            this._handleNewAttendance(data);
        });

        // Schedule events (renamed from session events)
        socketManager.on('schedule-ended', (data) => {
            this.log('Schedule ended event received', data);
            this._handleScheduleEnded(data);
        });

        socketManager.on('schedule-status-changed', (data) => {
            this.log('Schedule status changed event received', data);
            this._handleScheduleStatusChanged(data);
        });

        // Error events
        socketManager.on('error', (data) => {
            this.log('Socket error received', data);
            this.state.lastError = data;
            this._executeCallbacks('onError', data);
        });
    }

    /**
     * Join an attendance schedule
     * @param {string|number} scheduleId - Schedule ID
     * @returns {boolean} Success status
     */
    joinSchedule(scheduleId) {
        if (!scheduleId) {
            this.log('Cannot join schedule: No schedule ID provided', 'error');
            return false;
        }

        this.config.scheduleId = scheduleId;
        this.state.scheduleActive = true;

        this.log('Joining schedule: ' + scheduleId);

        // Notify about state change
        this._executeCallbacks('onScheduleStateChanged', {
            active: true,
            scheduleId: scheduleId,
            reason: 'joined'
        });

        // Use the roomPrefix 'schedule-' instead of 'session-'
        return this.config.socketManager.joinRoom('schedule-' + scheduleId);
    }

    /**
     * Leave an attendance schedule
     * @param {string|number} scheduleId - Schedule ID
     * @returns {boolean} Success status
     */
    leaveSchedule(scheduleId = null) {
        const id = scheduleId || this.config.scheduleId;

        if (!id) {
            this.log('Cannot leave schedule: No schedule ID provided', 'error');
            return false;
        }

        this.state.scheduleActive = false;

        // Notify about state change
        this._executeCallbacks('onScheduleStateChanged', {
            active: false,
            scheduleId: id,
            reason: 'left'
        });

        // Use the roomPrefix 'schedule-' instead of 'session-'
        return this.config.socketManager.leaveRoom('schedule-' + id);
    }

    /**
     * Record new attendance (student or teacher role)
     * @param {Object} data - Attendance data
     * @returns {boolean} Success status
     */
    recordAttendance(data) {
        this.log('recordAttendance payload:', data);

        if (!data || !data.schedule_id) {
            this.log('Invalid attendance data', 'error');
            return false;
        }

        // Store student data
        this.state.studentData = data;

        // Check if schedule is active
        if (!this.state.scheduleActive && this.config.scheduleId === data.schedule_id) {
            this.log('Cannot record attendance: Schedule is no longer active', 'warn');
            return false;
        }

        // Format data for socket event
        const attendanceData = {
            schedule_id: data.schedule_id,
            student_id: data.student_id,
            nim: data.nim || data.student_nim,
            full_name: data.full_name || data.student_name,
            attendance_time: data.attendance_time || new Date().toISOString(),
            attendance_method: data.attendance_method || 'unknown'
        };
        
        this.log('Emitting attendance-recorded event', attendanceData);
        
        // For teacher role (manual entry case), trigger callbacks locally first for immediate UI update
        if (this.config.role === 'teacher') {
            this.log('Teacher role: Triggering local callbacks for immediate UI update');
            // Trigger both types of callbacks to ensure UI consistency
            this._executeCallbacks('onAttendanceRecorded', attendanceData);
            this._executeCallbacks('onNewAttendance', attendanceData);
        }
        
        // Send to server
        try {
            return this.config.socketManager.emit('attendance-recorded', attendanceData);
        } catch (error) {
            this.log('Error emitting attendance event: ' + error.message, 'error');
            return false;
        }
    }

    /**
     * End a schedule (teacher role)
     * @param {string|number} scheduleId - Schedule ID
     * @param {string} reason - Reason for ending the schedule
     * @returns {boolean} Success status
     */
    endSchedule(scheduleId = null, reason = 'Schedule ended by teacher') {
        if (this.config.role !== 'teacher') {
            this.log('EndSchedule should only be called from teacher role', 'warn');
        }

        const id = scheduleId || this.config.scheduleId;

        if (!id) {
            this.log('Cannot end schedule: No schedule ID provided', 'error');
            return false;
        }

        const scheduleData = {
            schedule_id: id,
            reason: reason,
            timestamp: new Date().toISOString()
        };

        this.state.scheduleActive = false;

        // Stop schedule time check
        this._stopScheduleTimeCheck();

        // Notify about state change
        this._executeCallbacks('onScheduleStateChanged', {
            active: false,
            scheduleId: id,
            reason: 'ended',
            message: reason
        });

        this.log('Emitting schedule-ended event', scheduleData);
        return this.config.socketManager.emit('schedule-ended', scheduleData);
    }

    /**
     * Change schedule status (teacher role)
     * @param {string|number} scheduleId - Schedule ID
     * @param {string} status - New status (deactivated, deleted, etc.)
     * @param {string} message - Status message
     * @returns {boolean} Success status
     */
    changeScheduleStatus(scheduleId = null, status = 'deactivated', message = '') {
        if (this.config.role !== 'teacher') {
            this.log('ChangeScheduleStatus should only be called from teacher role', 'warn');
        }

        const id = scheduleId || this.config.scheduleId;

        if (!id) {
            this.log('Cannot change schedule status: No schedule ID provided', 'error');
            return false;
        }

        const statusData = {
            schedule_id: id,
            status: status,
            message: message,
            timestamp: new Date().toISOString()
        };

        if (status === 'deactivated' || status === 'deleted') {
            this.state.scheduleActive = false;

            // Stop schedule time check
            this._stopScheduleTimeCheck();

            // Notify about state change
            this._executeCallbacks('onScheduleStateChanged', {
                active: false,
                scheduleId: id,
                reason: status,
                message: message
            });
        }

        this.log('Emitting schedule-status-changed event', statusData);
        return this.config.socketManager.emit('schedule-status-changed', statusData);
    }

    /**
     * Register callback for attendance recorded event (student role)
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onAttendanceRecorded(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onAttendanceRecorded.push(callback);
        }
        return this;
    }

    /**
     * Register callback for new attendance event (teacher role)
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onNewAttendance(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onNewAttendance.push(callback);
        }
        return this;
    }

    /**
     * Register callback for schedule ended event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onScheduleEnded(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onScheduleEnded.push(callback);
        }
        return this;
    }

    /**
     * Register callback for schedule status changed event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onScheduleStatusChanged(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onScheduleStatusChanged.push(callback);
        }
        return this;
    }

    /**
     * Register callback for schedule state changed event
     * This is triggered whenever the schedule state changes regardless of the source
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onScheduleStateChanged(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onScheduleStateChanged.push(callback);
        }
        return this;
    }

    /**
     * Register callback for connection status changed event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onConnectionStatusChanged(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onConnectionStatusChanged.push(callback);
        }
        return this;
    }

    /**
     * Register callback for error event
     * @param {Function} callback - Callback function
     * @returns {AttendanceEventManager} this for chaining
     */
    onError(callback) {
        if (typeof callback === 'function') {
            this.callbacks.onError.push(callback);
        }
        return this;
    }

    /**
     * Handle attendance recorded event
     * @private
     * @param {Object} data - Event data
     */
    _handleAttendanceRecorded(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Execute callbacks
        this._executeCallbacks('onAttendanceRecorded', data);
    }

    /**
     * Handle new attendance event
     * @private
     * @param {Object} data - Event data
     */
    _handleNewAttendance(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Store teacher data
        this.state.teacherData = data;

        // Execute callbacks
        this._executeCallbacks('onNewAttendance', data);
    }

    /**
     * Handle schedule ended event
     * @private
     * @param {Object} data - Event data
     */
    _handleScheduleEnded(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Update state
        this.state.scheduleActive = false;

        // Stop schedule time check
        this._stopScheduleTimeCheck();

        // Execute callbacks
        this._executeCallbacks('onScheduleEnded', data);

        // Also trigger schedule state changed
        this._executeCallbacks('onScheduleStateChanged', {
            active: false,
            scheduleId: data.schedule_id,
            reason: 'ended',
            message: data.reason || 'Schedule has ended'
        });
    }

    /**
     * Handle schedule status changed event
     * @private
     * @param {Object} data - Event data
     */
    _handleScheduleStatusChanged(data) {
        // Make sure the schedule ID matches
        if (this.config.scheduleId && data.schedule_id != this.config.scheduleId) {
            return;
        }

        // Update state if schedule is deactivated or deleted
        if (data.status === 'deactivated' || data.status === 'deleted') {
            this.state.scheduleActive = false;

            // Stop schedule time check
            this._stopScheduleTimeCheck();

            // Also trigger schedule state changed
            this._executeCallbacks('onScheduleStateChanged', {
                active: false,
                scheduleId: data.schedule_id,
                reason: data.status,
                message: data.message || `Schedule ${data.status}`
            });
        }

        // Execute callbacks
        this._executeCallbacks('onScheduleStatusChanged', data);
    }

    /**
     * Execute callbacks for an event
     * @private
     * @param {string} eventName - Name of the event in callbacks registry
     * @param {*} data - Data to pass to callbacks
     */
    _executeCallbacks(eventName, data) {
        if (!this.callbacks[eventName] || !this.callbacks[eventName].length) {
            return;
        }

        this.callbacks[eventName].forEach(callback => {
            try {
                callback(data);
            } catch (error) {
                this.log(`Error in ${eventName} callback: ${error.message}`, 'error');
            }
        });
    }

    /**
     * Check if schedule is active
     * @returns {boolean} Is schedule active
     */
    isScheduleActive() {
        return this.state.scheduleActive;
    }

    /**
     * Set schedule active status
     * @param {boolean} active - Active status
     */
    setScheduleActive(active) {
        const previousState = this.state.scheduleActive;
        this.state.scheduleActive = !!active;

        // Trigger state change event if state has changed
        if (previousState !== this.state.scheduleActive) {
            this._executeCallbacks('onScheduleStateChanged', {
                active: this.state.scheduleActive,
                scheduleId: this.config.scheduleId,
                reason: this.state.scheduleActive ? 'activated' : 'deactivated'
            });
        }
    }

    /**
     * Set schedule end time
     * @param {Date|string} endTime - End time as Date object or ISO string
     */
    setScheduleEndTime(endTime) {
        if (typeof endTime === 'string') {
            this.state.scheduleEndTime = new Date(endTime);
        } else if (endTime instanceof Date) {
            this.state.scheduleEndTime = endTime;
        }

        this.log('Schedule end time set: ' + this.state.scheduleEndTime);

        // Check if schedule has already ended
        if (this.state.scheduleEndTime && this.state.scheduleActive) {
            const now = new Date();
            if (now >= this.state.scheduleEndTime) {
                this.log('Schedule has already ended based on end time');
                this.state.scheduleActive = false;

                // Notify about state change
                this._executeCallbacks('onScheduleStateChanged', {
                    active: false,
                    scheduleId: this.config.scheduleId,
                    reason: 'time_expired',
                    message: 'Schedule time has expired'
                });
            } else {
                // Start schedule time check
                this._startScheduleTimeCheck();
            }
        }
    }

    /**
     * Get current schedule ID
     * @returns {string|number|null} Current schedule ID
     */
    getScheduleId() {
        return this.config.scheduleId;
    }

    /**
     * Set role (teacher or student)
     * @param {string} role - Role ('teacher' or 'student')
     */
    setRole(role) {
        if (role === 'teacher' || role === 'student') {
            this.config.role = role;
        } else {
            this.log(`Invalid role: ${role}. Must be 'teacher' or 'student'`, 'error');
        }
    }

    /**
     * Get current role
     * @returns {string} Current role
     */
    getRole() {
        return this.config.role;
    }

    /**
     * Get connection status
     * @returns {string} Connection status ('connected', 'disconnected', 'error')
     */
    getConnectionStatus() {
        return this.state.connectionStatus;
    }

    /**
     * Get last error
     * @returns {Object|null} Last error object or null
     */
    getLastError() {
        return this.state.lastError;
    }

    /**
     * Log helper with appropriate label
     * @private
     * @param {string} message - Message to log
     * @param {string} level - Log level ('log', 'warn', 'error')
     * @param {*} data - Optional data to log
     */
    log(message, level = 'log', data) {
        if (!this.config.debug) return;

        const prefix = `[Attendance Events]`;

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
}

// Create a global instance if not already created
window.attendanceEventManager = window.attendanceEventManager || new AttendanceEventManager();

// Export for module environments
if (typeof module !== 'undefined' && typeof module.exports !== 'undefined') {
    module.exports = AttendanceEventManager;
}